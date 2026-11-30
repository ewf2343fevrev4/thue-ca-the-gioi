<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'add_meta_boxes', function() {
	add_meta_box( 'doremon_clothing_options', 'Size, tồn kho & gói thuê quần áo', 'doremon_clothing_options_box', 'doremon_clothing', 'normal', 'high' );
	add_meta_box( 'doremon_clothing_management', 'Quần áo — Lịch thuê, trả đồ & hoàn cọc', 'doremon_clothing_order_box', 'doremon_rental_order', 'normal', 'high' );
} );
function doremon_clothing_options_box( $post ) {
	wp_nonce_field( 'doremon_clothing_options', 'doremon_clothing_options_nonce' );
	$config = doremon_clothing_config( $post->ID );
	$stock = get_post_meta( $post->ID, '_doremon_clothing_stock', true );
	$lines = array();
	foreach ( is_array( $stock ) ? $stock : array( 'S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0, 'XXL' => 0 ) as $size => $count ) { $lines[] = $size . '=' . $count; }
	?>
	<p>Giá 1 ngày dùng ô <strong>Giá thuê</strong> hiện có. Mỗi dòng tồn kho: <code>Size=số bộ</code>. Ví dụ <code>L=2</code> có hai bộ size L. Số 0 sẽ khóa size đó.</p>
	<p><label>Size & số bộ có thể cho thuê<br><textarea name="doremon_clothing_stock" rows="6" style="width:100%;max-width:440px"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea></label></p>
	<?php foreach ( array_slice( doremon_clothing_days(), 1 ) as $days ) : ?>
	<p><label>Giá cả gói <?php echo esc_html( $days ); ?> ngày (VNĐ) <input type="number" min="0" step="1" name="doremon_clothing_prices[<?php echo esc_attr( $days ); ?>]" value="<?php echo esc_attr( get_post_meta( $post->ID, '_doremon_clothing_price_' . $days, true ) ); ?>"></label></p>
	<?php endforeach; ?>
	<p class="description">Để trống giá gói để dùng mặc định: 3 ngày = giá ngày × 1,8; 7 ngày × 3; 14 ngày × 5. Tổng giá hiệu lực được giới hạn giữa giá gói trước và giá ngày × số ngày. Ngày lẻ chia đều chênh lệch giữa hai gói.</p>
	<p><label>Tiền cọc mỗi lượt thuê (VNĐ) <input type="number" min="0" step="1" name="doremon_clothing_deposit" value="<?php echo esc_attr( absint( get_post_meta( $post->ID, '_doremon_clothing_deposit', true ) ) ); ?>"></label></p>
	<p><label>Số ngày chuẩn bị đồ sau ngày trả <input type="number" min="0" max="30" name="doremon_clothing_buffer" value="<?php $buffer = get_post_meta( $post->ID, '_doremon_clothing_buffer', true ); echo esc_attr( '' === $buffer ? 1 : $buffer ); ?>"></label></p>
	<p class="description">Mặc định 1: trả ngày 23 thì lịch tiếp theo bắt đầu từ ngày 24. Đồ quá hạn chưa xác nhận trả tiếp tục chiếm tồn kho. Đơn cũ thiếu size/lịch cần được cửa hàng rà soát trước khi nhập số bộ sẵn sàng.</p>
	<?php
}
function doremon_clothing_admin_notice( $message ) {
	set_transient( 'doremon_clothing_notice_' . get_current_user_id(), $message, 120 );
}
add_action( 'admin_notices', function() {
	$key = 'doremon_clothing_notice_' . get_current_user_id(); $notice = get_transient( $key );
	if ( $notice ) { echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $notice ) . '</p></div>'; delete_transient( $key ); }
} );
function doremon_clothing_save_options( $id ) {
	if ( ! isset( $_POST['doremon_clothing_options_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['doremon_clothing_options_nonce'] ) ), 'doremon_clothing_options' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
	$stock = array();
	foreach ( preg_split( '/\R/u', sanitize_textarea_field( wp_unslash( $_POST['doremon_clothing_stock'] ?? '' ) ) ) as $line ) {
		if ( '' === trim( $line ) ) { continue; }
		$parts = explode( '=', $line );
		if ( count( $parts ) !== 2 || ! preg_match( '/^\d{1,4}$/', trim( $parts[1] ) ) || '' === trim( $parts[0] ) || strlen( trim( $parts[0] ) ) > 30 ) { doremon_clothing_admin_notice( 'Chưa lưu cấu hình: hãy nhập mỗi dòng dạng L=2, số bộ từ 0 đến 9999.' ); return; }
		$stock[ sanitize_text_field( trim( $parts[0] ) ) ] = (int) trim( $parts[1] );
	}
	$context = null;
	try {
		$context = new Doremon_Clothing_Transaction( array( 'stock:' . $id ) );
		update_post_meta( $id, '_doremon_clothing_stock', $stock );
		$prices = isset( $_POST['doremon_clothing_prices'] ) && is_array( $_POST['doremon_clothing_prices'] ) ? wp_unslash( $_POST['doremon_clothing_prices'] ) : array();
		foreach ( array_slice( doremon_clothing_days(), 1 ) as $days ) {
			$value = $prices[ $days ] ?? '';
			if ( '' === $value ) { delete_post_meta( $id, '_doremon_clothing_price_' . $days ); }
			elseif ( is_scalar( $value ) && false !== filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 0 ) ) ) ) { update_post_meta( $id, '_doremon_clothing_price_' . $days, (int) $value ); }
		}
		update_post_meta( $id, '_doremon_clothing_deposit', absint( $_POST['doremon_clothing_deposit'] ?? 0 ) );
		update_post_meta( $id, '_doremon_clothing_buffer', min( 30, absint( $_POST['doremon_clothing_buffer'] ?? 1 ) ) );
		$context->commit();
	} catch ( Doremon_Clothing_Exception $error ) { doremon_clothing_admin_notice( $error->getMessage() ); }
	finally { if ( $context ) { $context->close(); } }
}
add_action( 'save_post_doremon_clothing', 'doremon_clothing_save_options' );

function doremon_clothing_confirm( $order_id, $index, $action ) {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_post', $order_id ) ) { return new WP_Error( 'permission', 'Chỉ quản trị viên được xác nhận trả đồ/hoàn cọc.' ); }
	$order = get_post( $order_id );
	if ( ! $order || 'doremon_rental_order' !== $order->post_type || 'publish' !== $order->post_status || 'Đã thanh toán' !== get_post_meta( $order_id, '_doremon_payment_status', true ) ) { return new WP_Error( 'order', 'Đơn thuê không hợp lệ.' ); }
	$items = get_post_meta( $order_id, '_doremon_order_items', true );
	$item = is_array( $items ) ? ( $items[ $index ] ?? null ) : null;
	if ( ! doremon_is_clothing_booking( $item ) ) { return new WP_Error( 'item', 'Không tìm thấy lượt thuê gốc.' ); }
	$context = null;
	try {
		$context = new Doremon_Clothing_Transaction( array( 'order:' . $order_id, 'stock:' . $item['post_id'] ) );
		clean_post_cache( $order_id );
		$items = get_post_meta( $order_id, '_doremon_order_items', true ); $item = &$items[ $index ];
		if ( 'return' === $action && $item['pickup_date'] <= doremon_clothing_today() ) {
			if ( empty( $item['returned_at'] ) ) { $item['returned_at'] = time(); $item['returned_by'] = get_current_user_id(); }
		} elseif ( 'refund' === $action && ! empty( $item['returned_at'] ) ) {
			if ( empty( $item['deposit_refunded_at'] ) ) { $item['deposit_refunded_at'] = time(); $item['deposit_refunded_by'] = get_current_user_id(); }
		} else { return new WP_Error( 'state', 'Chỉ xác nhận trả đồ từ ngày nhận; chỉ hoàn cọc sau khi đã nhận lại đồ.' ); }
		doremon_clothing_save_items( $order_id, $items ); $context->commit();
		return true;
	} catch ( Doremon_Clothing_Exception $error ) { return new WP_Error( 'save', $error->getMessage() ); }
	finally { if ( $context ) { $context->close(); } }
}
function doremon_clothing_save_order_action( $id ) {
	if ( ! isset( $_POST['doremon_clothing_order_action'], $_POST['doremon_clothing_order_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['doremon_clothing_order_nonce'] ) ), 'doremon_clothing_order_' . $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) ) { return; }
	$action = explode( ':', sanitize_text_field( wp_unslash( $_POST['doremon_clothing_order_action'] ) ) );
	if ( count( $action ) !== 2 || ! ctype_digit( $action[1] ) ) { return; }
	$result = doremon_clothing_confirm( $id, (int) $action[1], $action[0] );
	doremon_clothing_admin_notice( is_wp_error( $result ) ? $result->get_error_message() : 'Đã cập nhật xác nhận cho lượt thuê.' );
}
add_action( 'save_post_doremon_rental_order', 'doremon_clothing_save_order_action' );

function doremon_clothing_order_box( $post ) {
	$items = get_post_meta( $post->ID, '_doremon_order_items', true );
	$items = is_array( $items ) ? $items : array();
	wp_nonce_field( 'doremon_clothing_order_' . $post->ID, 'doremon_clothing_order_nonce' );
	$rent = get_post_meta( $post->ID, '_doremon_order_rental_total', true );
	$deposit = get_post_meta( $post->ID, '_doremon_order_deposit_total', true );
	if ( '' !== $rent ) { echo '<p><strong>Tiền thuê (không gồm cọc): ' . esc_html( number_format_i18n( $rent ) ) . 'đ · Tiền cọc: ' . esc_html( number_format_i18n( $deposit ) ) . 'đ · Tổng thanh toán: ' . esc_html( number_format_i18n( (int) $rent + (int) $deposit ) ) . 'đ</strong></p>'; }
	foreach ( $items as $index => $item ) {
		if ( 'doremon_clothing' !== ( $item['type'] ?? '' ) ) { continue; }
		echo '<div style="padding:18px 0;border-top:1px solid #ddd"><h3>' . esc_html( $item['name'] ) . '</h3>';
		if ( empty( $item['pickup_date'] ) ) { echo '<p>Đơn cũ chưa có size/lịch thuê. Không tự động thay đổi dữ liệu cũ.</p></div>'; continue; }
		echo '<p>Size: <strong>' . esc_html( $item['size'] ) . '</strong> · Nhận: ' . esc_html( $item['pickup_date'] ) . ' → Trả: ' . esc_html( $item['return_date'] ) . ' · ' . esc_html( $item['rental_days'] ) . ' ngày</p>';
		echo '<p>Tiền thuê trên đơn này: ' . esc_html( number_format_i18n( $item['price'] ) ) . 'đ · Cọc: ' . esc_html( number_format_i18n( $item['deposit'] ) ) . 'đ</p>';
		if ( ! empty( $item['extension_of'] ) ) {
			echo '<p>Gia hạn từ <a href="' . esc_url( get_edit_post_link( $item['extension_of']['order'] ) ) . '">đơn #' . esc_html( $item['extension_of']['order'] ) . '</a>, dòng ' . esc_html( $item['extension_of']['index'] + 1 ) . '. Tiền cọc giữ ở lượt thuê gốc.</p></div>'; continue;
		}
		echo '<p><strong>' . esc_html( doremon_clothing_status_label( doremon_clothing_status( $item ) ) ) . '</strong> · Hoàn cọc: ' . ( empty( $item['deposit_refunded_at'] ) ? 'Chưa hoàn cọc' : 'Đã hoàn cọc' ) . '</p>';
		if ( ! empty( $item['returned_at'] ) ) { echo '<p>Ngày trả thực tế: ' . esc_html( wp_date( 'd/m/Y H:i', $item['returned_at'] ) ) . '</p>'; }
		if ( ! empty( $item['deposit_refunded_at'] ) ) { echo '<p>Ngày xác nhận hoàn cọc: ' . esc_html( wp_date( 'd/m/Y H:i', $item['deposit_refunded_at'] ) ) . '</p>'; }
		if ( current_user_can( 'manage_options' ) ) {
			if ( empty( $item['returned_at'] ) && $item['pickup_date'] <= doremon_clothing_today() ) { echo '<button type="submit" class="button" name="doremon_clothing_order_action" value="return:' . esc_attr( $index ) . '">Xác nhận đã nhận lại đồ</button> '; }
			if ( ! empty( $item['returned_at'] ) && empty( $item['deposit_refunded_at'] ) ) { echo '<button type="submit" class="button" name="doremon_clothing_order_action" value="refund:' . esc_attr( $index ) . '">Xác nhận đã hoàn cọc</button>'; }
		}
		foreach ( $item['extensions'] ?? array() as $extension ) { echo '<p>Gia hạn <a href="' . esc_url( get_edit_post_link( $extension['order_id'] ) ) . '">#' . esc_html( $extension['order_id'] ) . '</a>: +' . esc_html( $extension['days'] ) . ' ngày, ' . esc_html( $extension['from'] . ' → ' . $extension['to'] ) . ', ' . esc_html( number_format_i18n( $extension['price'] ) ) . 'đ</p>'; }
		echo '</div>';
	}
	echo '<p class="description">Xác nhận hoàn cọc chỉ ghi nhận thao tác đã thực hiện bên ngoài; không tự chuyển tiền. Tiền cọc được lưu riêng với doanh thu thuê.</p>';
}
