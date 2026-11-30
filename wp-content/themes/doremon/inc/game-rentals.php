<?php
/** Game pricing and access, integrated with the existing rental orders. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function doremon_game_package_days() {
	return array( 1, 10, 20, 30 );
}

function doremon_game_max_days() {
	return max( 30, absint( apply_filters( 'doremon_game_max_days', 3650 ) ) );
}

function doremon_game_prices( $post_id ) {
	$base = absint( get_post_meta( $post_id, '_doremon_rental_price', true ) );
	// Defaults only: each game can override the package totals in Admin.
	$rates = apply_filters( 'doremon_game_default_rates', array( 1 => 1, 10 => .8, 20 => .7, 30 => .6 ), $post_id );
	$prices = array( 1 => $base );
	$previous = $base;
	foreach ( array_slice( doremon_game_package_days(), 1 ) as $days ) {
		$saved = get_post_meta( $post_id, '_doremon_game_price_' . $days, true );
		$price = '' === $saved ? (int) round( $base * $days * ( $rates[ $days ] ?? 1 ) ) : absint( $saved );
		$prices[ $days ] = max( $previous, min( $base * $days, $price ) );
		$previous = $prices[ $days ];
	}
	return $prices;
}

/** Linear interpolation between packages; after 30 days use the 30-day daily rate. */
function doremon_game_price_for_days( $prices, $days ) {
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

function doremon_game_public_config( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status || 'doremon_game' !== $post->post_type ) { return null; }
	return array(
		'postId' => $post_id,
		'name' => get_the_title( $post_id ),
		'prices' => doremon_game_prices( $post_id ),
		'maxDays' => doremon_game_max_days(),
		'available' => (bool) doremon_game_download_source( $post_id ),
	);
}

function doremon_ajax_game_quotes() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
	$ids = array_slice( array_unique( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ?? '' ) ) ) ) ) ), 0, 100 );
	$configs = array();
	foreach ( $ids as $id ) {
		$config = doremon_game_public_config( $id );
		if ( $config ) { $configs[ $id ] = $config; }
	}
	wp_send_json_success( $configs );
}
add_action( 'wp_ajax_doremon_game_quotes', 'doremon_ajax_game_quotes' );
add_action( 'wp_ajax_nopriv_doremon_game_quotes', 'doremon_ajax_game_quotes' );

function doremon_game_download_source( $post_id ) {
	return esc_url_raw( get_post_meta( $post_id, '_doremon_game_download_url', true ), array( 'https', 'http' ) );
}

function doremon_game_rental_status( $item, $now = null ) {
	$now = null === $now ? time() : $now;
	if ( empty( $item['rental_start'] ) || empty( $item['rental_expires'] ) ) { return 'legacy'; }
	return $now >= (int) $item['rental_expires'] ? 'expired' : 'active';
}

function doremon_game_status_label( $status ) {
	return array( 'active' => 'Đang thuê', 'expired' => 'Đã hết hạn', 'legacy' => 'Chưa có thời hạn (đơn cũ)' )[ $status ] ?? 'Không khả dụng';
}

function doremon_game_order_item( $post_id, $days, $now = null ) {
	$days = filter_var( $days, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => doremon_game_max_days() ) ) );
	if ( false === $days ) { return new WP_Error( 'days', 'Thời gian thuê game không hợp lệ.' ); }
	$config = doremon_game_public_config( $post_id );
	if ( ! $config || ! $config['available'] || $config['prices'][1] <= 0 ) {
		return new WP_Error( 'unavailable', 'Game chưa sẵn sàng cho thuê. Vui lòng liên hệ cửa hàng.' );
	}
	$now = null === $now ? time() : $now;
	$start = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( wp_timezone() );
	return array(
		'name' => $config['name'], 'post_id' => $post_id, 'type' => 'doremon_game',
		'quantity' => 1, 'rental_days' => $days,
		'price' => doremon_game_price_for_days( $config['prices'], $days ),
		'rental_start' => $now,
		'rental_expires' => $start->modify( '+' . $days . ' days' )->getTimestamp(),
	);
}

/** Ownership and paid status are mandatory; never infer ownership from an email. */
function doremon_game_order_access_item( $order_id, $index, $user_id ) {
	$order = get_post( $order_id );
	if ( ! $user_id || ! $order || 'doremon_rental_order' !== $order->post_type || 'publish' !== $order->post_status
		|| (int) get_post_meta( $order_id, '_doremon_customer_user_id', true ) !== (int) $user_id
		|| 'Đã thanh toán' !== get_post_meta( $order_id, '_doremon_payment_status', true ) ) { return null; }
	$items = get_post_meta( $order_id, '_doremon_order_items', true );
	$item = is_array( $items ) ? ( $items[ $index ] ?? null ) : null;
	if ( ! is_array( $item ) || 'doremon_game' !== ( $item['type'] ?? '' ) ) { return null; }
	$post = get_post( $item['post_id'] );
	if ( ! $post || 'publish' !== $post->post_status || 'doremon_game' !== $post->post_type ) { return null; }
	// Downloads and the library share the same accumulated entitlement.
	foreach ( doremon_account_game_history( $user_id ) as $rental ) {
		if ( 'active' === $rental['status'] && isset( $rental['rental_members'][ $order_id . ':' . $index ] ) ) { return $rental; }
	}
	return null;
}

function doremon_game_download_url( $order_id, $index ) {
	return add_query_arg( array(
		'action' => 'doremon_game_download', 'order' => $order_id, 'item' => $index,
		'_wpnonce' => wp_create_nonce( 'doremon_game_download_' . $order_id . '_' . $index ),
	), admin_url( 'admin-post.php' ) );
}

function doremon_handle_game_download() {
	nocache_headers();
	$order_id = absint( $_GET['order'] ?? 0 );
	$index = filter_var( $_GET['item'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) );
	if ( ! is_user_logged_in() || false === $index || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'doremon_game_download_' . $order_id . '_' . $index ) ) {
		wp_die( 'Vui lòng đăng nhập và mở lại trang Tài khoản để tải game.', 'Không có quyền tải', array( 'response' => 403 ) );
	}
	$item = doremon_game_order_access_item( $order_id, $index, get_current_user_id() );
	if ( ! $item ) { wp_die( 'Quyền thuê không còn hiệu lực. Vui lòng vào Tài khoản để gia hạn.', 'Cần gia hạn', array( 'response' => 403 ) ); }
	$url = doremon_game_download_source( $item['post_id'] );
	if ( ! $url ) { wp_die( 'Link tải đang được cập nhật. Vui lòng liên hệ cửa hàng.', 'Chưa có link tải', array( 'response' => 404 ) ); }
	// External destination is configured by an editor, never supplied by the request.
	wp_redirect( $url, 302, 'Doremon Game Rental' );
	exit;
}
add_action( 'admin_post_doremon_game_download', 'doremon_handle_game_download' );
add_action( 'admin_post_nopriv_doremon_game_download', 'doremon_handle_game_download' );

/** Fold immutable paid receipts into continuous rental periods, one card per period.
 * Repeated purchases append calendar days to the existing expiry, including
 * overlapping receipts created before accumulation was introduced. Rebuilding
 * from receipts avoids lost days when two checkouts complete concurrently.
 */
function doremon_game_combine_rentals( $items, $now = null ) {
	$now = null === $now ? time() : $now;
	$items = array_values( array_filter( $items, function( $item ) {
		return is_array( $item ) && 'doremon_game' === ( $item['type'] ?? '' )
			&& ! empty( $item['post_id'] ) && ! empty( $item['rental_start'] ) && ! empty( $item['rental_expires'] )
			&& (int) ( $item['rental_days'] ?? 0 ) > 0;
	} ) );
	usort( $items, function( $a, $b ) {
		return array( (int) $a['rental_start'], (int) $a['order_id'], (int) $a['item_index'] ) <=> array( (int) $b['rental_start'], (int) $b['order_id'], (int) $b['item_index'] );
	} );
	$history = array(); $latest = array();
	foreach ( $items as $item ) {
		$id = (int) $item['post_id']; $key = $item['order_id'] . ':' . $item['item_index'];
		$receipt = array( 'order_id' => $item['order_id'], 'days' => (int) $item['rental_days'], 'price' => (int) $item['price'] );
		$previous = $latest[ $id ] ?? null;
		if ( null !== $previous && (int) $item['rental_start'] < (int) $history[ $previous ]['rental_expires'] ) {
			$rental = &$history[ $previous ];
			$end = ( new DateTimeImmutable( '@' . $rental['rental_expires'] ) )->setTimezone( wp_timezone() );
			$rental['rental_expires'] = $end->modify( '+' . (int) $item['rental_days'] . ' days' )->getTimestamp();
			$rental['rental_days'] += (int) $item['rental_days'];
			$rental['price'] += (int) $item['price'];
			$rental['rental_members'][ $key ] = $receipt;
			$rental['last_purchase'] = (int) $item['rental_start'];
			unset( $rental );
		} else {
			$item['rental_members'] = array( $key => $receipt );
			$item['last_purchase'] = (int) $item['rental_start'];
			$latest[ $id ] = count( $history );
			$history[] = $item;
		}
	}
	foreach ( $history as &$rental ) { $rental['status'] = doremon_game_rental_status( $rental, $now ); }
	unset( $rental );
	usort( $history, function( $a, $b ) { return array( $b['last_purchase'], $b['order_id'] ) <=> array( $a['last_purchase'], $a['order_id'] ); } );
	return $history;
}

function doremon_account_game_history( $user_id ) {
	if ( ! $user_id || (int) $user_id !== get_current_user_id() ) { return array(); }
	$orders = get_posts( array(
		'post_type' => 'doremon_rental_order', 'post_status' => 'publish', 'posts_per_page' => -1,
		'orderby' => 'date ID', 'order' => 'DESC',
		'meta_query' => array(
			array( 'key' => '_doremon_customer_user_id', 'value' => $user_id, 'type' => 'NUMERIC' ),
			array( 'key' => '_doremon_payment_status', 'value' => 'Đã thanh toán' ),
		),
	) );
	$history = array();
	foreach ( $orders as $order ) {
		$items = get_post_meta( $order->ID, '_doremon_order_items', true );
		foreach ( is_array( $items ) ? $items : array() as $index => $item ) {
			if ( 'doremon_game' !== ( $item['type'] ?? '' ) ) { continue; }
			$item['order_id'] = $order->ID;
			$item['item_index'] = $index;
			$item['status'] = doremon_game_rental_status( $item );
			$history[] = $item;
		}
	}
	return doremon_game_combine_rentals( $history );
}

function doremon_game_admin_meta_box() {
	add_meta_box( 'doremon_game_rental_options', 'Gói thuê & link tải Game', 'doremon_render_game_options', 'doremon_game', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'doremon_game_admin_meta_box' );

function doremon_render_game_options( $post ) {
	wp_nonce_field( 'doremon_game_options', 'doremon_game_options_nonce' );
	$prices = doremon_game_prices( $post->ID );
	echo '<p>Gói 1 ngày dùng ô <strong>Giá thuê</strong> hiện có. Các ô bên dưới là tổng giá cả gói (VNĐ). Để trống để dùng mức mặc định theo giá 1 ngày.</p>';
	foreach ( array_slice( doremon_game_package_days(), 1 ) as $days ) {
		$value = get_post_meta( $post->ID, '_doremon_game_price_' . $days, true );
		echo '<p><label>Gói ' . esc_html( $days ) . ' ngày <input type="number" min="0" step="1" name="doremon_game_prices[' . esc_attr( $days ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $prices[ $days ] ) . '"></label></p>';
	}
	echo '<p class="description">Giá hiệu lực không thấp hơn gói trước và không cao hơn giá 1 ngày × số ngày. Ngày lẻ: chia đều chênh lệch giữa hai gói; sau 30 ngày: dùng đơn giá bình quân gói 30 ngày.</p>';
	echo '<p><label>Link tải Game (HTTP/HTTPS)<br><input type="url" name="doremon_game_download_url" style="width:100%" value="' . esc_attr( doremon_game_download_source( $post->ID ) ) . '"></label></p>';
	echo '<p class="description">Website chỉ cấp link qua kiểm tra đăng nhập, chủ đơn và hạn thuê. Link đích bên ngoài đã được người dùng lưu lại không thể bị thu hồi bởi website; dùng kho tải có URL ký hạn nếu cần bảo vệ cả file.</p>';
}

function doremon_save_game_options( $post_id ) {
	if ( ! isset( $_POST['doremon_game_options_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['doremon_game_options_nonce'] ) ), 'doremon_game_options' )
		|| ! current_user_can( 'edit_post', $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) { return; }
	$input = isset( $_POST['doremon_game_prices'] ) && is_array( $_POST['doremon_game_prices'] ) ? wp_unslash( $_POST['doremon_game_prices'] ) : array();
	foreach ( array_slice( doremon_game_package_days(), 1 ) as $days ) {
		$value = $input[ $days ] ?? '';
		if ( '' === $value ) { delete_post_meta( $post_id, '_doremon_game_price_' . $days ); }
		elseif ( is_scalar( $value ) && false !== filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) ) ) { update_post_meta( $post_id, '_doremon_game_price_' . $days, absint( $value ) ); }
	}
	if ( isset( $_POST['doremon_game_download_url'] ) && is_string( $_POST['doremon_game_download_url'] ) ) {
		update_post_meta( $post_id, '_doremon_game_download_url', esc_url_raw( wp_unslash( $_POST['doremon_game_download_url'] ), array( 'https', 'http' ) ) );
	}
}
add_action( 'save_post_doremon_game', 'doremon_save_game_options' );

function doremon_game_account_no_cache() {
	if ( is_page_template( 'page-account.php' ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
		nocache_headers();
	}
}
add_action( 'template_redirect', 'doremon_game_account_no_cache' );
