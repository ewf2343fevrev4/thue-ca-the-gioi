<?php
/**
 * Module Ví số dư tài khoản (Rental Wallet) - Thuê Cả Thế Giới
 * Cho phép khách hàng nạp tiền trước và thanh toán đơn thuê 1-chạm không cần quét mã lại.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lấy số dư ví của người dùng (VND)
 */
function doremon_get_user_wallet_balance( $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return 0;
	}
	$balance = get_user_meta( $user_id, '_doremon_wallet_balance', true );
	return '' === $balance ? 0 : max( 0, absint( $balance ) );
}

/**
 * Cập nhật số dư ví
 */
function doremon_set_user_wallet_balance( $user_id, $amount ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return false;
	}
	return update_user_meta( $user_id, '_doremon_wallet_balance', max( 0, absint( $amount ) ) );
}

/**
 * Lấy lịch sử giao dịch ví của người dùng
 */
function doremon_get_wallet_transactions( $user_id = 0, $limit = 30 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	if ( ! $user_id ) {
		return array();
	}
	$logs = get_user_meta( $user_id, '_doremon_wallet_transactions', true );
	if ( ! is_array( $logs ) ) {
		return array();
	}
	return array_slice( $logs, 0, $limit );
}

/**
 * Ghi log giao dịch ví
 */
function doremon_record_wallet_transaction( $user_id, $type, $amount, $balance_after, $description, $ref_id = '' ) {
	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return;
	}
	$logs = get_user_meta( $user_id, '_doremon_wallet_transactions', true );
	if ( ! is_array( $logs ) ) {
		$logs = array();
	}

	$entry = array(
		'id'            => 'TX' . time() . wp_rand( 100, 999 ),
		'type'          => $type, // 'in' (nạp/hoàn tiền) hoặc 'out' (thanh toán thuê)
		'amount'        => absint( $amount ),
		'balance_after' => absint( $balance_after ),
		'description'   => sanitize_text_field( $description ),
		'ref_id'        => sanitize_text_field( $ref_id ),
		'time'          => current_time( 'timestamp' ),
		'time_formatted'=> current_time( 'd/m/Y H:i' ),
	);

	array_unshift( $logs, $entry );
	// Giữ tối đa 100 giao dịch gần nhất
	if ( count( $logs ) > 100 ) {
		$logs = array_slice( $logs, 0, 100 );
	}
	update_user_meta( $user_id, '_doremon_wallet_transactions', $logs );
	return $entry;
}

/**
 * Cộng tiền vào ví
 */
function doremon_add_wallet_balance( $user_id, $amount, $description = 'Nạp tiền vào ví', $ref_id = '' ) {
	$user_id = absint( $user_id );
	$amount  = absint( $amount );
	if ( ! $user_id || $amount <= 0 ) {
		return false;
	}

	$current_balance = doremon_get_user_wallet_balance( $user_id );
	$new_balance     = $current_balance + $amount;

	doremon_set_user_wallet_balance( $user_id, $new_balance );
	doremon_record_wallet_transaction( $user_id, 'in', $amount, $new_balance, $description, $ref_id );

	return $new_balance;
}

/**
 * Trừ tiền trong ví
 */
function doremon_deduct_wallet_balance( $user_id, $amount, $description = 'Thanh toán đơn thuê', $ref_id = '' ) {
	$user_id = absint( $user_id );
	$amount  = absint( $amount );
	if ( ! $user_id || $amount <= 0 ) {
		return false;
	}

	$current_balance = doremon_get_user_wallet_balance( $user_id );
	if ( $current_balance < $amount ) {
		return false; // Số dư không đủ
	}

	$new_balance = $current_balance - $amount;

	doremon_set_user_wallet_balance( $user_id, $new_balance );
	doremon_record_wallet_transaction( $user_id, 'out', $amount, $new_balance, $description, $ref_id );

	return $new_balance;
}

/**
 * AJAX: Lấy số dư và trạng thái ví người dùng hiện tại
 */
function doremon_ajax_get_wallet_info() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập.' ), 401 );
	}

	$user_id = get_current_user_id();
	$balance = doremon_get_user_wallet_balance( $user_id );
	$logs    = doremon_get_wallet_transactions( $user_id, 10 );

	wp_send_json_success( array(
		'balance'           => $balance,
		'balance_formatted' => number_format_i18n( $balance ) . 'đ',
		'transactions'      => $logs,
	) );
}
add_action( 'wp_ajax_doremon_get_wallet_info', 'doremon_ajax_get_wallet_info' );

/**
 * AJAX: Tạo yêu cầu nạp ví qua VietQR SePay
 */
function doremon_ajax_create_wallet_topup() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để nạp tiền vào ví.' ), 401 );
	}

	$user_id = get_current_user_id();
	$amount  = absint( $_POST['amount'] ?? 0 );

	if ( $amount < 10000 ) {
		wp_send_json_error( array( 'message' => 'Số tiền nạp tối thiểu là 10.000đ.' ), 422 );
	}

	if ( $amount > 20000000 ) {
		wp_send_json_error( array( 'message' => 'Số tiền nạp tối đa là 20.000.000đ cho mỗi lần nạp.' ), 422 );
	}

	$config = doremon_get_sepay_config();
	// Cú pháp nạp ví: NAP{user_id} (Ví dụ: NAP1, NAP45)
	// Để tránh nhầm lẫn nếu cùng user nạp nhiều lần, có thể dùng NAP{user_id} hoặc NAP{user_id}_{rand}
	$remark = 'NAP' . $user_id;

	$qr_url = sprintf(
		'https://qr.sepay.vn/img?acc=%s&bank=%s&amount=%d&des=%s&template=compact',
		rawurlencode( $config['account_number'] ),
		rawurlencode( $config['bank_code'] ),
		$amount,
		rawurlencode( $remark )
	);

	// Lưu phiên nạp tiền tạm thời để polling
	$topup_token = wp_generate_password( 12, false );
	update_user_meta( $user_id, '_doremon_last_topup_attempt', array(
		'token'           => $topup_token,
		'amount'          => $amount,
		'initial_balance' => doremon_get_user_wallet_balance( $user_id ),
		'remark'          => $remark,
		'time'            => time(),
	) );

	wp_send_json_success( array(
		'qr_url'           => $qr_url,
		'amount'           => $amount,
		'amount_formatted' => number_format_i18n( $amount ) . 'đ',
		'bank_name'        => $config['bank_name'],
		'bank_code'        => $config['bank_code'],
		'account_number'   => $config['account_number'],
		'account_holder'   => $config['account_holder'],
		'remark'           => $remark,
		'check_token'      => $topup_token,
	) );
}
add_action( 'wp_ajax_doremon_create_wallet_topup', 'doremon_ajax_create_wallet_topup' );

/**
 * AJAX: Polling kiểm tra xem tiền nạp đã vào ví chưa
 */
function doremon_ajax_check_wallet_topup() {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => 'Chưa đăng nhập' ), 401 );
	}

	$user_id = get_current_user_id();
	$token   = sanitize_text_field( wp_unslash( $_POST['check_token'] ?? '' ) );
	$attempt = get_user_meta( $user_id, '_doremon_last_topup_attempt', true );

	$current_balance = doremon_get_user_wallet_balance( $user_id );

	if ( is_array( $attempt ) && ( $attempt['token'] ?? '' ) === $token ) {
		$initial = absint( $attempt['initial_balance'] ?? 0 );
		if ( $current_balance > $initial ) {
			// Tiền đã vào ví!
			delete_user_meta( $user_id, '_doremon_last_topup_attempt' );
			wp_send_json_success( array(
				'topped_up'         => true,
				'new_balance'       => $current_balance,
				'new_balance_format'=> number_format_i18n( $current_balance ) . 'đ',
				'added_amount'      => $current_balance - $initial,
				'message'           => 'Nạp tiền thành công! Số dư ví của bạn đã được cộng thêm.',
			) );
		}
	}

	wp_send_json_success( array(
		'topped_up'         => false,
		'current_balance'   => $current_balance,
		'balance_formatted' => number_format_i18n( $current_balance ) . 'đ',
	) );
}
add_action( 'wp_ajax_doremon_check_wallet_topup', 'doremon_ajax_check_wallet_topup' );

