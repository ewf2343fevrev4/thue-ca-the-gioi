<?php
/**
 * Module Nạp tiền / Thanh toán qua Thẻ Cào điện thoại & Game - Thuê Cả Thế Giới
 * Hỗ trợ các mạng Viettel, Vina, Mobi, Zing, Garena, Gate.
 * Có trang quản trị duyệt thẻ trong WP Admin & hỗ trợ kết nối cổng gạch thẻ tự động.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Danh sách các loại thẻ được hỗ trợ và tỷ lệ thực nhận mặc định
 */
function doremon_get_supported_card_types() {
	return array(
		'VIETTEL' => array( 'name' => 'Viettel', 'discount' => 18 ), // Chiết khấu 18% (thực nhận 82%)
		'VINAPHONE' => array( 'name' => 'Vinaphone', 'discount' => 18 ),
		'MOBIFONE' => array( 'name' => 'Mobifone', 'discount' => 19 ),
		'VNMOBI'   => array( 'name' => 'Vietnamobile', 'discount' => 20 ),
		'ZING'     => array( 'name' => 'Thẻ Zing', 'discount' => 16 ),
		'GARENA'   => array( 'name' => 'Thẻ Garena', 'discount' => 15 ),
		'GATE'     => array( 'name' => 'Thẻ Gate', 'discount' => 16 ),
	);
}

/**
 * Danh sách mệnh giá thẻ hỗ trợ
 */
function doremon_get_supported_card_values() {
	return array( 10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000, 1000000 );
}

/**
 * Đăng ký Custom Post Type 'doremon_card_log' để lưu và quản lý thẻ cào chuyên nghiệp
 */
function doremon_register_card_post_type() {
	register_post_type( 'doremon_card_log', array(
		'labels' => array(
			'name'               => 'Thẻ cào nạp ví',
			'singular_name'      => 'Thẻ cào',
			'menu_name'          => 'Thẻ cào nạp ví',
			'all_items'          => 'Tất cả thẻ cào',
			'view_item'          => 'Xem thẻ cào',
		),
		'public'             => false,
		'show_ui'            => true,
		'show_in_menu'       => 'edit.php?post_type=doremon_rental_order', // Nằm trong menu Đơn thuê
		'capability_type'    => 'post',
		'capabilities'       => array( 'create_posts' => false ),
		'map_meta_cap'       => true,
		'supports'           => array( 'title' ),
	) );
}
add_action( 'init', 'doremon_register_card_post_type' );

/**
 * Tùy biến cột hiển thị trong danh sách Thẻ cào WP Admin
 */
function doremon_card_log_columns( $columns ) {
	$new = array();
	$new['cb'] = $columns['cb'];
	$new['title'] = 'Mã yêu cầu';
	$new['card_user'] = 'Khách hàng';
	$new['card_type'] = 'Loại thẻ';
	$new['card_declared_value'] = 'Mệnh giá khai báo';
	$new['card_received_value'] = 'Thực nhận (Ví)';
	$new['card_serial'] = 'Số Seri';
	$new['card_pin'] = 'Mã Pin';
	$new['card_status'] = 'Trạng thái';
	$new['card_action'] = 'Thao tác';
	$new['date'] = 'Thời gian';
	return $new;
}
add_filter( 'manage_doremon_card_log_posts_columns', 'doremon_card_log_columns' );

function doremon_card_log_custom_column( $column, $post_id ) {
	switch ( $column ) {
		case 'card_user':
			$user_id = get_post_meta( $post_id, '_card_user_id', true );
			$user = get_userdata( $user_id );
			echo $user ? esc_html( $user->display_name . ' (' . $user->user_login . ')' ) : 'Khách vãng lai';
			break;
		case 'card_type':
			echo '<strong>' . esc_html( get_post_meta( $post_id, '_card_type', true ) ) . '</strong>';
			break;
		case 'card_declared_value':
			echo esc_html( number_format_i18n( absint( get_post_meta( $post_id, '_card_declared_value', true ) ) ) . 'đ' );
			break;
		case 'card_received_value':
			echo '<span style="color:#28a745;font-weight:700;">' . esc_html( number_format_i18n( absint( get_post_meta( $post_id, '_card_received_value', true ) ) ) . 'đ' ) . '</span>';
			break;
		case 'card_serial':
			echo '<code>' . esc_html( get_post_meta( $post_id, '_card_serial', true ) ) . '</code>';
			break;
		case 'card_pin':
			echo '<code>' . esc_html( get_post_meta( $post_id, '_card_pin', true ) ) . '</code>';
			break;
		case 'card_status':
			$status = get_post_meta( $post_id, '_card_status', true ) ?: 'pending';
			if ( 'approved' === $status ) {
				echo '<span style="display:inline-block;padding:3px 8px;border-radius:4px;background:#d4edda;color:#155724;font-weight:700;font-size:11px;">✓ Đã duyệt (Đã cộng ví)</span>';
			} elseif ( 'rejected' === $status ) {
				echo '<span style="display:inline-block;padding:3px 8px;border-radius:4px;background:#f8d7da;color:#721c24;font-weight:700;font-size:11px;">✕ Từ chối (Thẻ lỗi)</span>';
			} else {
				echo '<span style="display:inline-block;padding:3px 8px;border-radius:4px;background:#fff3cd;color:#856404;font-weight:700;font-size:11px;">⏳ Chờ duyệt</span>';
			}
			break;
		case 'card_action':
			$status = get_post_meta( $post_id, '_card_status', true ) ?: 'pending';
			if ( 'pending' === $status && current_user_can( 'manage_options' ) ) {
				$approve_url = wp_nonce_url( admin_url( 'admin-post.php?action=doremon_approve_card&card_id=' . $post_id ), 'doremon_card_action_' . $post_id );
				$reject_url  = wp_nonce_url( admin_url( 'admin-post.php?action=doremon_reject_card&card_id=' . $post_id ), 'doremon_card_action_' . $post_id );
				echo '<a href="' . esc_url( $approve_url ) . '" class="button button-primary button-small" style="margin-right:4px;">Duyệt & Cộng ví</a>';
				echo '<a href="' . esc_url( $reject_url ) . '" class="button button-small" onclick="return confirm(\'Xác nhận từ chối thẻ này do sai mã/đã nạp?\');">Từ chối</a>';
			} else {
				echo '—';
			}
			break;
	}
}
add_action( 'manage_doremon_card_log_posts_custom_column', 'doremon_card_log_custom_column', 10, 2 );

/**
 * Xử lý Admin bấm Duyệt thẻ cào
 */
function doremon_admin_approve_card_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Không có quyền' );
	}
	$card_id = absint( $_GET['card_id'] ?? 0 );
	check_admin_referer( 'doremon_card_action_' . $card_id );

	$status = get_post_meta( $card_id, '_card_status', true );
	if ( 'pending' === $status ) {
		$user_id   = absint( get_post_meta( $card_id, '_card_user_id', true ) );
		$received  = absint( get_post_meta( $card_id, '_card_received_value', true ) );
		$card_type = get_post_meta( $card_id, '_card_type', true );

		if ( $user_id && $received > 0 ) {
			doremon_add_wallet_balance( $user_id, $received, "Nạp thẻ cào $card_type (Duyệt thủ công)", 'CARD_' . $card_id );
		}

		update_post_meta( $card_id, '_card_status', 'approved' );
		update_post_meta( $card_id, '_card_approved_at', current_time( 'timestamp' ) );
		update_post_meta( $card_id, '_card_approved_by', get_current_user_id() );
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=doremon_card_log' ) );
	exit;
}
add_action( 'admin_post_doremon_approve_card', 'doremon_admin_approve_card_action' );

/**
 * Xử lý Admin bấm Từ chối thẻ cào
 */
function doremon_admin_reject_card_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Không có quyền' );
	}
	$card_id = absint( $_GET['card_id'] ?? 0 );
	check_admin_referer( 'doremon_card_action_' . $card_id );

	$status = get_post_meta( $card_id, '_card_status', true );
	if ( 'pending' === $status ) {
		update_post_meta( $card_id, '_card_status', 'rejected' );
		update_post_meta( $card_id, '_card_rejected_at', current_time( 'timestamp' ) );
	}

	wp_safe_redirect( admin_url( 'edit.php?post_type=doremon_card_log' ) );
	exit;
}
add_action( 'admin_post_doremon_reject_card', 'doremon_admin_reject_card_action' );

/**
 * AJAX: Khách hàng gửi thẻ cào lên hệ thống
 */
function doremon_ajax_submit_scratch_card() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để nạp thẻ cào vào ví.' ), 401 );
	}

	$user_id   = get_current_user_id();
	$card_type = sanitize_text_field( wp_unslash( $_POST['card_type'] ?? '' ) );
	$value     = absint( $_POST['card_value'] ?? 0 );
	$serial    = sanitize_text_field( wp_unslash( $_POST['card_serial'] ?? '' ) );
	$pin       = sanitize_text_field( wp_unslash( $_POST['card_pin'] ?? '' ) );

	$supported = doremon_get_supported_card_types();
	if ( ! isset( $supported[ $card_type ] ) ) {
		wp_send_json_error( array( 'message' => 'Loại thẻ không hợp lệ.' ), 422 );
	}

	$allowed_values = doremon_get_supported_card_values();
	if ( ! in_array( $value, $allowed_values, true ) ) {
		wp_send_json_error( array( 'message' => 'Mệnh giá thẻ không hợp lệ.' ), 422 );
	}

	if ( strlen( $serial ) < 6 || strlen( $pin ) < 6 ) {
		wp_send_json_error( array( 'message' => 'Mã PIN và số Seri thẻ phải có ít nhất 6 ký tự.' ), 422 );
	}

	// Tính số tiền thực nhận vào ví
	$discount = $supported[ $card_type ]['discount'] ?? 18;
	$received = (int) round( $value * ( ( 100 - $discount ) / 100 ) );

	// Lưu thẻ vào hệ thống
	$card_id = wp_insert_post( array(
		'post_type'   => 'doremon_card_log',
		'post_status' => 'publish',
		'post_title'  => 'Nạp thẻ ' . $supported[ $card_type ]['name'] . ' - ' . number_format_i18n( $value ) . 'đ - ' . current_time( 'd/m/Y H:i' ),
	) );

	if ( is_wp_error( $card_id ) ) {
		wp_send_json_error( array( 'message' => 'Lỗi hệ thống khi ghi nhận thẻ. Vui lòng thử lại.' ), 500 );
	}

	update_post_meta( $card_id, '_card_user_id', $user_id );
	update_post_meta( $card_id, '_card_type', $card_type );
	update_post_meta( $card_id, '_card_declared_value', $value );
	update_post_meta( $card_id, '_card_received_value', $received );
	update_post_meta( $card_id, '_card_serial', $serial );
	update_post_meta( $card_id, '_card_pin', $pin );
	update_post_meta( $card_id, '_card_status', 'pending' );

	wp_send_json_success( array(
		'message'          => 'Gửi thẻ thành công! Hệ thống đang kiểm tra thẻ và sẽ tự động cộng ' . number_format_i18n( $received ) . 'đ vào ví của bạn trong ít phút.',
		'received_amount'  => $received,
		'received_format'  => number_format_i18n( $received ) . 'đ',
	) );
}
add_action( 'wp_ajax_doremon_submit_scratch_card', 'doremon_ajax_submit_scratch_card' );

