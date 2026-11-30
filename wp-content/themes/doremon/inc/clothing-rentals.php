<?php
/** Clothing rentals use the existing products, checkout and order metadata. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
class Doremon_Clothing_Exception extends RuntimeException {}

function doremon_clothing_days() { return array( 1, 3, 7, 14 ); }
function doremon_clothing_max_days() { return max( 14, absint( apply_filters( 'doremon_clothing_max_days', 365 ) ) ); }
function doremon_clothing_today() { return wp_date( 'Y-m-d' ); }
function doremon_clothing_date( $value ) {
	if ( ! is_string( $value ) ) { return false; }
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
	return $date && $date->format( 'Y-m-d' ) === $value ? $date : false;
}
function doremon_clothing_add_days( $date, $days ) {
	$value = doremon_clothing_date( $date );
	return $value ? $value->modify( '+' . absint( $days ) . ' days' )->format( 'Y-m-d' ) : '';
}
function doremon_clothing_prices( $id ) {
	$base = absint( get_post_meta( $id, '_doremon_rental_price', true ) );
	$multipliers = apply_filters( 'doremon_clothing_default_multipliers', array( 3 => 1.8, 7 => 3, 14 => 5 ), $id );
	$prices = array( 1 => $base ); $previous = $base;
	foreach ( array_slice( doremon_clothing_days(), 1 ) as $days ) {
		$value = get_post_meta( $id, '_doremon_clothing_price_' . $days, true );
		$prices[ $days ] = max( $previous, min( $base * $days, '' === $value ? (int) round( $base * ( $multipliers[ $days ] ?? $days ) ) : absint( $value ) ) );
		$previous = $prices[ $days ];
	}
	return $prices;
}
function doremon_clothing_price( $prices, $days ) {
	$anchors = array_keys( $prices );
	foreach ( $anchors as $index => $upper ) {
		if ( $days === $upper ) { return $prices[ $upper ]; }
		if ( $days < $upper && $index > 0 ) {
			$lower = $anchors[ $index - 1 ];
			return (int) round( $prices[ $lower ] + ( $prices[ $upper ] - $prices[ $lower ] ) * ( $days - $lower ) / ( $upper - $lower ) );
		}
	}
	$last = end( $anchors );
	return (int) round( $prices[ $last ] * $days / $last );
}
function doremon_clothing_config( $id ) {
	$post = get_post( $id );
	if ( ! $post || 'publish' !== $post->post_status || 'doremon_clothing' !== $post->post_type ) { return null; }
	$stock = get_post_meta( $id, '_doremon_clothing_stock', true );
	$stock = is_array( $stock ) ? array_map( 'absint', $stock ) : array();
	$buffer = get_post_meta( $id, '_doremon_clothing_buffer', true );
	return array( 'postId' => $id, 'name' => get_the_title( $id ), 'prices' => doremon_clothing_prices( $id ),
		'stock' => $stock, 'deposit' => absint( get_post_meta( $id, '_doremon_clothing_deposit', true ) ),
		'bufferDays' => '' === $buffer ? 1 : absint( $buffer ), 'maxDays' => doremon_clothing_max_days(), 'today' => doremon_clothing_today() );
}
function doremon_is_clothing_booking( $item ) {
	return is_array( $item ) && 'doremon_clothing' === ( $item['type'] ?? '' ) && ! empty( $item['pickup_date'] ) && empty( $item['extension_of'] );
}
function doremon_clothing_status( $item, $today = null ) {
	$today = $today ?: doremon_clothing_today();
	if ( ! empty( $item['returned_at'] ) ) { return 'returned'; }
	if ( empty( $item['pickup_date'] ) || empty( $item['return_date'] ) ) { return 'legacy'; }
	if ( $today < $item['pickup_date'] ) { return 'waiting'; }
	if ( $today > $item['return_date'] ) { return 'overdue'; }
	$near = max( 0, absint( apply_filters( 'doremon_clothing_due_days', 2 ) ) );
	return $item['return_date'] <= doremon_clothing_add_days( $today, $near ) ? 'due' : 'active';
}
function doremon_clothing_status_label( $status ) {
	return array( 'waiting' => 'Chờ nhận', 'active' => 'Đang thuê', 'due' => 'Sắp đến hạn trả', 'overdue' => 'Quá hạn trả', 'returned' => 'Đã trả', 'legacy' => 'Đơn cũ chưa có lịch thuê' )[ $status ] ?? '';
}

/** Fresh DB reads are intentional: availability must not use stale metadata caches after waiting for a lock. */
function doremon_clothing_paid_orders( $user_id = null ) {
	global $wpdb;
	$sql = "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_doremon_order_items' WHERE p.post_type='doremon_rental_order' AND p.post_status='publish' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} pay WHERE pay.post_id=p.ID AND pay.meta_key='_doremon_payment_status' AND pay.meta_value=%s)";
	$args = array( 'Đã thanh toán' );
	if ( null !== $user_id ) {
		$sql .= " AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} owner WHERE owner.post_id=p.ID AND owner.meta_key='_doremon_customer_user_id' AND owner.meta_value=%s)";
		$args[] = (string) $user_id;
	}
	$sql .= ' ORDER BY p.post_date DESC,p.ID DESC';
	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	return array_map( function( $row ) { return array( 'id' => (int) $row->ID, 'items' => maybe_unserialize( $row->meta_value ) ); }, $rows ?: array() );
}
function doremon_clothing_owned_item( $order_id, $index, $user_id ) {
	if ( ! $user_id || $user_id !== get_current_user_id() ) { return null; }
	clean_post_cache( $order_id );
	$order = get_post( $order_id );
	if ( ! $order || 'doremon_rental_order' !== $order->post_type || 'publish' !== $order->post_status
		|| (int) get_post_meta( $order_id, '_doremon_customer_user_id', true ) !== $user_id
		|| 'Đã thanh toán' !== get_post_meta( $order_id, '_doremon_payment_status', true ) ) { return null; }
	$items = get_post_meta( $order_id, '_doremon_order_items', true );
	$item = is_array( $items ) ? ( $items[ $index ] ?? null ) : null;
	return doremon_is_clothing_booking( $item ) ? $item : null;
}

/** Peak simultaneous reservations per size, including the rest of this cart. */
function doremon_clothing_remaining( $config, $size, $start, $end, $exclude = '', $pending = array() ) {
	$capacity = $config['stock'][ $size ] ?? 0;
	if ( ! $capacity ) { return 0; }
	$end = doremon_clothing_add_days( $end, $config['bufferDays'] );
	$events = array(); $today = doremon_clothing_today();
	$collect = function( $item, $key ) use ( &$events, $config, $size, $start, $end, $exclude, $today ) {
		if ( $key === $exclude || ! doremon_is_clothing_booking( $item ) || (int) $item['post_id'] !== (int) $config['postId'] || $item['size'] !== $size ) { return; }
		if ( ! empty( $item['returned_at'] ) ) {
			$until = doremon_clothing_add_days( wp_date( 'Y-m-d', $item['returned_at'] ), $config['bufferDays'] );
		} else {
			$until = $item['return_date'] < $today ? '9999-12-31' : doremon_clothing_add_days( $item['return_date'], $config['bufferDays'] );
		}
		$from = max( $start, $item['pickup_date'] ); $to = min( $end, $until );
		if ( $from < $to ) { $events[ $from ] = ( $events[ $from ] ?? 0 ) + 1; $events[ $to ] = ( $events[ $to ] ?? 0 ) - 1; }
	};
	$extensions = array();
	foreach ( $pending as $item ) {
		if ( ! empty( $item['extension_of'] ) ) { $extensions[ $item['extension_of']['order'] . ':' . $item['extension_of']['index'] ] = $item['return_date']; }
	}
	foreach ( doremon_clothing_paid_orders() as $order ) {
		foreach ( is_array( $order['items'] ) ? $order['items'] : array() as $index => $item ) {
			$key = $order['id'] . ':' . $index;
			if ( isset( $extensions[ $key ] ) ) { $item['return_date'] = $extensions[ $key ]; }
			$collect( $item, $key );
		}
	}
	foreach ( $pending as $index => $item ) { $collect( $item, 'cart:' . $index ); }
	ksort( $events ); $busy = 0; $peak = 0;
	foreach ( $events as $change ) { $busy += $change; $peak = max( $peak, $busy ); }
	return max( 0, $capacity - $peak );
}

function doremon_clothing_quote( $input, $pending = array() ) {
	if ( ! is_array( $input ) ) { return new WP_Error( 'input', 'Thông tin thuê không hợp lệ.' ); }
	$config = doremon_clothing_config( absint( $input['postId'] ?? 0 ) );
	if ( ! $config || $config['prices'][1] <= 0 ) { return new WP_Error( 'product', 'Quần áo chưa sẵn sàng cho thuê.' ); }
	$days = filter_var( $input['rentalDays'] ?? 0, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => $config['maxDays'] ) ) );
	if ( false === $days ) { return new WP_Error( 'days', 'Vui lòng chọn số ngày thuê hợp lệ.' ); }
	$renew_order = absint( $input['renewOrder'] ?? 0 );
	$renew_index = filter_var( $input['renewIndex'] ?? 0, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) );
	$exclude = ''; $source = null;
	if ( $renew_order ) {
		$source = false !== $renew_index ? doremon_clothing_owned_item( $renew_order, $renew_index, get_current_user_id() ) : null;
		if ( ! $source || (int) $source['post_id'] !== $config['postId'] || ! in_array( doremon_clothing_status( $source ), array( 'active', 'due', 'overdue' ), true ) ) {
			return new WP_Error( 'owner', 'Bạn không thể gia hạn lượt thuê này.' );
		}
		if ( ( $input['renewFrom'] ?? '' ) !== $source['return_date'] ) { return new WP_Error( 'stale', 'Ngày trả đã thay đổi. Vui lòng mở lại mục Quần áo đã thuê.' ); }
		$pickup = $source['return_date']; $size = $source['size']; $exclude = $renew_order . ':' . $renew_index;
	} else {
		$pickup = $input['pickupDate'] ?? '';
		$size = sanitize_text_field( $input['size'] ?? '' );
		if ( ! doremon_clothing_date( $pickup ) || $pickup < $config['today'] ) { return new WP_Error( 'date', 'Ngày nhận phải hợp lệ và không được ở quá khứ.' ); }
	}
	$return = doremon_clothing_add_days( $pickup, $days );
	if ( $return <= $config['today'] ) { return new WP_Error( 'date', 'Vui lòng chọn thêm ngày để ngày trả mới sau hôm nay.' ); }
	if ( empty( $config['stock'][ $size ] ) ) { return new WP_Error( 'size', 'Size đã chọn không còn được cung cấp.' ); }
	$remaining = doremon_clothing_remaining( $config, $size, $source ? $source['pickup_date'] : $pickup, $return, $exclude, $pending );
	if ( $remaining < 1 ) { return new WP_Error( 'unavailable', 'Size này không còn trống trong khoảng ngày đã chọn. Vui lòng đổi size hoặc ngày nhận.' ); }
	$price = doremon_clothing_price( $config['prices'], $days );
	$deposit = $source ? 0 : $config['deposit'];
	return array( 'name' => $config['name'], 'type' => 'doremon_clothing', 'post_id' => $config['postId'], 'quantity' => 1,
		'size' => $size, 'rental_days' => $days, 'pickup_date' => $pickup, 'return_date' => $return,
		'price' => $price, 'deposit' => $deposit, 'rental_price_total' => $price,
		'extension_of' => $renew_order ? array( 'order' => $renew_order, 'index' => $renew_index ) : null,
		'returned_at' => 0, 'deposit_refunded_at' => 0 );
}

function doremon_ajax_clothing_config() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
	$config = doremon_clothing_config( absint( $_POST['postId'] ?? 0 ) );
	if ( ! $config ) { wp_send_json_error( array( 'message' => 'Không tìm thấy quần áo.' ), 404 ); }
	wp_send_json_success( $config );
}
function doremon_ajax_clothing_quote() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
	$input = json_decode( wp_unslash( $_POST['item'] ?? '{}' ), true );
	$quote = doremon_clothing_quote( $input );
	if ( is_wp_error( $quote ) ) { wp_send_json_error( array( 'message' => $quote->get_error_message() ), 409 ); }
	wp_send_json_success( $quote );
}
function doremon_ajax_clothing_availability() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
	$input = json_decode( wp_unslash( $_POST['item'] ?? '{}' ), true );
	if ( ! is_array( $input ) ) { wp_send_json_error( array( 'message' => 'Thông tin không hợp lệ.' ), 422 ); }
	$config = doremon_clothing_config( absint( $input['postId'] ?? 0 ) );
	if ( ! $config ) { wp_send_json_error( array( 'message' => 'Không tìm thấy sản phẩm.' ), 404 ); }
	$quotes = array(); $message = '';
	foreach ( $config['stock'] as $size => $stock ) {
		$quotes[ $size ] = null;
		if ( ! $stock || ( ! empty( $input['renewOrder'] ) && (string) ( $input['size'] ?? '' ) !== (string) $size ) ) { continue; }
		$candidate = $input; $candidate['size'] = $size;
		$result = doremon_clothing_quote( $candidate );
		if ( is_wp_error( $result ) ) { $message = $result->get_error_message(); } else { $quotes[ $size ] = $result; }
	}
	wp_send_json_success( array( 'quotes' => $quotes, 'message' => $message ) );
}
function doremon_ajax_clothing_history() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
	if ( ! is_user_logged_in() ) { wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập lại.' ), 401 ); }
	nocache_headers(); ob_start(); get_template_part( 'template-parts/account-clothing' ); $html = ob_get_clean();
	wp_send_json_success( array( 'html' => $html ) );
}
foreach ( array( 'clothing_config', 'clothing_quote', 'clothing_availability', 'clothing_history' ) as $action ) {
	add_action( 'wp_ajax_doremon_' . $action, 'doremon_ajax_' . $action );
	add_action( 'wp_ajax_nopriv_doremon_' . $action, 'doremon_ajax_' . $action );
}

/** Locks survive until all order writes/extension updates commit, including fatal/exit cleanup. */
class Doremon_Clothing_Transaction {
	private $locks = array(); private $open = false; private $nested = false;
	public function __construct( $keys ) {
		global $wpdb;
		try {
			sort( $keys, SORT_STRING );
			foreach ( array_unique( $keys ) as $key ) {
				$name = 'doremon_' . md5( DB_NAME . ':' . $wpdb->prefix . ':' . $key );
				if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $name ) ) ) { throw new Doremon_Clothing_Exception( 'Có người đang cập nhật lịch thuê. Vui lòng thử lại.' ); }
				$this->locks[] = $name;
			}
			foreach ( array( $wpdb->posts, $wpdb->postmeta ) as $table ) {
				$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table ) );
				if ( 'InnoDB' !== $engine ) { throw new Doremon_Clothing_Exception( 'Bảng đơn thuê cần dùng InnoDB để đặt lịch an toàn.' ); }
			}
			$this->nested = (bool) $wpdb->get_var( 'SELECT @@in_transaction' );
			if ( false === $wpdb->query( $this->nested ? 'SAVEPOINT doremon_clothing_checkout' : 'START TRANSACTION' ) ) { throw new Doremon_Clothing_Exception( 'Không thể bắt đầu lưu đơn thuê.' ); }
			$this->open = true;
			register_shutdown_function( array( $this, 'close' ) );
		} catch ( Throwable $error ) { $this->close(); throw $error; }
	}
	public function commit() {
		global $wpdb;
		if ( false === $wpdb->query( $this->nested ? 'RELEASE SAVEPOINT doremon_clothing_checkout' : 'COMMIT' ) ) { throw new Doremon_Clothing_Exception( 'Không thể hoàn tất lưu đơn thuê.' ); }
		$this->open = false; $this->close();
	}
	public function close() {
		global $wpdb;
		if ( $this->open ) {
			$wpdb->query( $this->nested ? 'ROLLBACK TO SAVEPOINT doremon_clothing_checkout' : 'ROLLBACK' );
			$this->open = false;
		}
		foreach ( $this->locks as $name ) { $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); }
		$this->locks = array();
	}
}
function doremon_clothing_checkout_transaction( $items ) {
	$keys = array();
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || 'doremon_clothing' !== get_post_type( absint( $item['postId'] ?? 0 ) ) ) { continue; }
		$keys[] = 'stock:' . absint( $item['postId'] );
		if ( ! empty( $item['renewOrder'] ) ) { $keys[] = 'order:' . absint( $item['renewOrder'] ); }
	}
	return $keys ? new Doremon_Clothing_Transaction( $keys ) : null;
}
function doremon_clothing_save_items( $order_id, $items ) {
	update_post_meta( $order_id, '_doremon_order_items', wp_slash( $items ) );
	clean_post_cache( $order_id );
	if ( get_post_meta( $order_id, '_doremon_order_items', true ) !== $items ) { throw new Doremon_Clothing_Exception( 'Không thể lưu lịch thuê. Vui lòng thử lại.' ); }
}
function doremon_clothing_finalize_order( $order_id, $items ) {
	$rent = 0; $deposit = 0;
	foreach ( $items as $item ) {
		$rent += $item['price'] * $item['quantity']; $deposit += $item['deposit'] ?? 0;
		if ( empty( $item['extension_of'] ) ) { continue; }
		$ref = $item['extension_of'];
		clean_post_cache( $ref['order'] );
		$old_items = get_post_meta( $ref['order'], '_doremon_order_items', true );
		$old = &$old_items[ $ref['index'] ];
		$old['extensions'][] = array( 'order_id' => $order_id, 'days' => $item['rental_days'], 'price' => $item['price'], 'from' => $old['return_date'], 'to' => $item['return_date'], 'at' => time() );
		$old['return_date'] = $item['return_date'];
		$old['rental_days'] += $item['rental_days'];
		$old['rental_price_total'] = ( $old['rental_price_total'] ?? $old['price'] ) + $item['price'];
		doremon_clothing_save_items( $ref['order'], $old_items );
		unset( $old );
	}
	update_post_meta( $order_id, '_doremon_order_rental_total', $rent );
	update_post_meta( $order_id, '_doremon_order_deposit_total', $deposit );
	doremon_clothing_save_items( $order_id, $items );
	if ( (int) get_post_meta( $order_id, '_doremon_order_total', true ) !== $rent + $deposit || (int) get_post_meta( $order_id, '_doremon_order_deposit_total', true ) !== $deposit || (int) get_post_meta( $order_id, '_doremon_order_rental_total', true ) !== $rent ) {
		throw new Doremon_Clothing_Exception( 'Không thể lưu đầy đủ tổng tiền thuê và tiền cọc.' );
	}
}
function doremon_clothing_history() {
	if ( ! is_user_logged_in() ) { return array(); }
	$history = array();
	foreach ( doremon_clothing_paid_orders( get_current_user_id() ) as $order ) {
		foreach ( is_array( $order['items'] ) ? $order['items'] : array() as $index => $item ) {
			if ( 'doremon_clothing' !== ( $item['type'] ?? '' ) || ! empty( $item['extension_of'] ) ) { continue; }
			// Old receipts stay in Admin, but are not part of the current rental library.
			if ( empty( $item['size'] ) || (int) ( $item['rental_days'] ?? 0 ) < 1
				|| ! doremon_clothing_date( $item['pickup_date'] ?? '' ) || ! doremon_clothing_date( $item['return_date'] ?? '' ) ) { continue; }
			$item['order_id'] = $order['id']; $item['item_index'] = $index; $item['status'] = doremon_clothing_status( $item );
			$history[] = $item;
		}
	}
	return $history;
}
