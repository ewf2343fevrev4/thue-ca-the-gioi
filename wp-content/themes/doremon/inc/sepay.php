<?php
/**
 * SePay QR Payment Gateway Integration for "Thue Ca The Gioi"
 * Tu dong tao ma VietQR qua SePay, ho tro webhook va polling xac nhan thanh toan thoi gian thuc.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Danh sach cac ngan hang pho bien ho tro VietQR tai Viet Nam
 */
function doremon_sepay_banks_list() {
	return array(
		'mbbank'      => array( 'bin' => '970422', 'code' => 'MB', 'short_name' => 'MBBank', 'name' => 'MBBank - Ngân hàng Quân Đội' ),
		'vietcombank' => array( 'bin' => '970436', 'code' => 'VCB', 'short_name' => 'Vietcombank', 'name' => 'Vietcombank - Ngoại Thương Việt Nam' ),
		'techcombank' => array( 'bin' => '970407', 'code' => 'TCB', 'short_name' => 'Techcombank', 'name' => 'Techcombank - Kỹ Thương' ),
		'acb'         => array( 'bin' => '970416', 'code' => 'ACB', 'short_name' => 'ACB', 'name' => 'ACB - Á Châu' ),
		'vpbank'      => array( 'bin' => '970432', 'code' => 'VPB', 'short_name' => 'VPBank', 'name' => 'VPBank - Việt Nam Thịnh Vượng' ),
		'tpbank'      => array( 'bin' => '970423', 'code' => 'TPB', 'short_name' => 'TPBank', 'name' => 'TPBank - Tiên Phong' ),
		'bidv'        => array( 'bin' => '970418', 'code' => 'BIDV', 'short_name' => 'BIDV', 'name' => 'BIDV - Đầu Tư & Phát Triển' ),
		'vietinbank'  => array( 'bin' => '970415', 'code' => 'ICB', 'short_name' => 'VietinBank', 'name' => 'VietinBank - Công Thương Việt Nam' ),
		'sacombank'   => array( 'bin' => '970403', 'code' => 'STB', 'short_name' => 'Sacombank', 'name' => 'Sacombank - Sài Gòn Thương Tín' ),
		'hdbank'      => array( 'bin' => '970437', 'code' => 'HDB', 'short_name' => 'HDBank', 'name' => 'HDBank - Phát Triển TP.HCM' ),
		'msb'         => array( 'bin' => '970426', 'code' => 'MSB', 'short_name' => 'MSB', 'name' => 'MSB - Hàng Hải Việt Nam' ),
		'vib'         => array( 'bin' => '970441', 'code' => 'VIB', 'short_name' => 'VIB', 'name' => 'VIB - Quốc Tế Việt Nam' ),
		'agribank'    => array( 'bin' => '970405', 'code' => 'VBA', 'short_name' => 'Agribank', 'name' => 'Agribank - Nông Nghiệp & PTNT' ),
		'ocb'         => array( 'bin' => '970448', 'code' => 'OCB', 'short_name' => 'OCB', 'name' => 'OCB - Phương Đông' ),
		'shb'         => array( 'bin' => '970443', 'code' => 'SHB', 'short_name' => 'SHB', 'name' => 'SHB - Sài Gòn Hà Nội' ),
	);
}

/**
 * Lay thong tin cau hinh SePay
 * Uu tien tu plugin SePay Gateway (woocommerce_sepay_settings), sau do den cai dat rieng cua theme
 */
function doremon_get_sepay_config() {
	$wc_settings = get_option( 'woocommerce_sepay_settings', array() );
	$theme_settings = get_option( 'doremon_sepay_settings', array() );
	$banks = doremon_sepay_banks_list();

	// 1. Ngan hang
	$bank_key = '';
	if ( ! empty( $theme_settings['bank_select'] ) ) {
		$bank_key = strtolower( trim( $theme_settings['bank_select'] ) );
	} elseif ( ! empty( $wc_settings['bank_select'] ) ) {
		$bank_key = strtolower( trim( $wc_settings['bank_select'] ) );
	}
	if ( empty( $bank_key ) || ! isset( $banks[ $bank_key ] ) ) {
		$bank_key = 'mbbank'; // Ngan hang mac dinh
	}
	$bank_info = $banks[ $bank_key ];

	// 2. So tai khoan
	$account_number = '';
	if ( ! empty( $theme_settings['bank_account_number'] ) ) {
		$account_number = trim( $theme_settings['bank_account_number'] );
	} elseif ( ! empty( $wc_settings['sub_account'] ) ) {
		$account_number = trim( $wc_settings['sub_account'] );
	} elseif ( ! empty( $wc_settings['bank_account_number'] ) ) {
		$account_number = trim( $wc_settings['bank_account_number'] );
	}
	if ( empty( $account_number ) ) {
		$account_number = '0388888888'; // Mau mac dinh neu chua cai
	}

	// 3. Chu tai khoan
	$account_holder = '';
	if ( ! empty( $theme_settings['bank_account_holder'] ) ) {
		$account_holder = trim( $theme_settings['bank_account_holder'] );
	} elseif ( ! empty( $wc_settings['bank_account_holder'] ) ) {
		$account_holder = trim( $wc_settings['bank_account_holder'] );
	}
	if ( empty( $account_holder ) ) {
		$account_holder = 'THUE CA THE GIOI';
	}

	// 4. Tien to ma don hang
	$prefix = 'DH';
	if ( ! empty( $theme_settings['pay_code_prefix'] ) ) {
		$prefix = trim( $theme_settings['pay_code_prefix'] );
	} elseif ( ! empty( $wc_settings['pay_code_prefix'] ) ) {
		$prefix = trim( $wc_settings['pay_code_prefix'] );
	}

	// 5. API Key cho webhook
	$api_key = '';
	if ( ! empty( $theme_settings['api_key'] ) ) {
		$api_key = trim( $theme_settings['api_key'] );
	} elseif ( ! empty( $wc_settings['api_key'] ) ) {
		$api_key = trim( $wc_settings['api_key'] );
	}

	return array(
		'bank_key'       => $bank_key,
		'bank_code'      => $bank_info['short_name'],
		'bank_bin'       => $bank_info['bin'],
		'bank_name'      => $bank_info['name'],
		'account_number' => $account_number,
		'account_holder' => mb_strtoupper( $account_holder, 'UTF-8' ),
		'prefix'         => $prefix,
		'api_key'        => $api_key,
		'is_configured'  => ( ! empty( $wc_settings['bank_account_number'] ) || ! empty( $theme_settings['bank_account_number'] ) ),
	);
}

/**
 * Tao du lieu thanh toan VietQR qua SePay
 */
function doremon_generate_sepay_payment_data( $order_id, $amount ) {
	$config = doremon_get_sepay_config();
	$order_id = absint( $order_id );
	$amount = absint( $amount );

	// Noi dung chuyen khoan chuan: vi du "DH45"
	$remark = $config['prefix'] . $order_id;

	// Link ma QR SePay VietQR Template Compact (chuan nhat, chua day du logo va thong tin)
	$qr_url = sprintf(
		'https://qr.sepay.vn/img?acc=%s&bank=%s&amount=%d&des=%s&template=compact',
		urlencode( $config['account_number'] ),
		urlencode( $config['bank_code'] ),
		$amount,
		urlencode( $remark )
	);

	return array(
		'order_id'       => $order_id,
		'amount'         => $amount,
		'amount_format'  => number_format_i18n( $amount ) . 'đ',
		'bank_name'      => $config['bank_name'],
		'bank_code'      => $config['bank_code'],
		'account_number' => $config['account_number'],
		'account_holder' => $config['account_holder'],
		'remark'         => $remark,
		'qr_url'         => $qr_url,
	);
}

/**
 * Danh dau don thue da thanh toan va hoan tat quy trinh kich hoat quyen thue
 */
function doremon_mark_rental_order_paid( $order_id, $transaction_note = '' ) {
	$order_id = absint( $order_id );
	$post = get_post( $order_id );
	if ( ! $post || 'doremon_rental_order' !== $post->post_type ) {
		return false;
	}

	$current_status = get_post_meta( $order_id, '_doremon_payment_status', true );
	if ( 'Đã thanh toán' === $current_status ) {
		return true; // Da xu ly truoc do
	}

	update_post_meta( $order_id, '_doremon_payment_status', 'Đã thanh toán' );
	update_post_meta( $order_id, '_doremon_paid_at', current_time( 'mysql' ) );

	if ( $transaction_note ) {
		update_post_meta( $order_id, '_doremon_payment_note', sanitize_text_field( $transaction_note ) );
	}

	// Tang luot thue cho san pham
	$order_items = get_post_meta( $order_id, '_doremon_order_items', true );
	if ( is_array( $order_items ) ) {
		foreach ( $order_items as $order_item ) {
			$prod_id = absint( $order_item['post_id'] ?? 0 );
			if ( $prod_id ) {
				$current_count = absint( get_post_meta( $prod_id, '_doremon_rental_count', true ) );
				$qty = absint( $order_item['quantity'] ?? 1 );
				update_post_meta( $prod_id, '_doremon_rental_count', $current_count + $qty );
			}
		}

		// Kich hoat lich thue quan ao
		if ( function_exists( 'doremon_clothing_finalize_order' ) ) {
			try {
				doremon_clothing_finalize_order( $order_id, $order_items );
			} catch ( Exception $e ) {
				error_log( 'SePay Finalize Clothing Error: ' . $e->getMessage() );
			}
		}
	}

	return true;
}

/**
 * AJAX: Kiem tra trang thai don hang thoi gian thuc tu Trinh duyet (Polling)
 */
function doremon_ajax_check_order_payment() {
	$order_id = absint( $_POST['order_id'] ?? 0 );
	$nonce    = sanitize_text_field( wp_unslash( $_POST['check_nonce'] ?? '' ) );

	if ( ! $order_id || ! wp_verify_nonce( $nonce, 'doremon_check_order_' . $order_id ) ) {
		wp_send_json_error( array( 'message' => 'Yêu cầu không hợp lệ hoặc đã hết hạn.' ), 403 );
	}

	$order = get_post( $order_id );
	if ( ! $order || 'doremon_rental_order' !== $order->post_type ) {
		wp_send_json_error( array( 'message' => 'Đơn thuê không tồn tại.' ), 404 );
	}

	$payment_status = get_post_meta( $order_id, '_doremon_payment_status', true );
	$is_paid = ( 'Đã thanh toán' === $payment_status );

	if ( ! $is_paid ) {
		wp_send_json_success( array(
			'paid'   => false,
			'status' => $payment_status ?: 'Chờ thanh toán',
		) );
	}

	// Neu da thanh toan, tra ve thong tin game downloads hoac chuyen huong
	$order_items = get_post_meta( $order_id, '_doremon_order_items', true );
	$order_items = is_array( $order_items ) ? $order_items : array();

	$game_downloads = array();
	$has_clothing = false;
	foreach ( $order_items as $index => $item ) {
		if ( 'doremon_game' === ( $item['type'] ?? '' ) && function_exists( 'doremon_game_download_url' ) ) {
			$game_downloads[] = array(
				'name' => $item['name'] ?? get_the_title( $item['post_id'] ?? 0 ),
				'url'  => doremon_game_download_url( $order_id, $index ),
			);
		}
		if ( 'doremon_clothing' === ( $item['type'] ?? '' ) ) {
			$has_clothing = true;
		}
	}

	wp_send_json_success( array(
		'paid'           => true,
		'message'        => 'Thanh toán thành công qua SePay! Đơn hàng đã được kích hoạt.',
		'game_downloads' => $game_downloads,
		'account_url'    => doremon_rental_page_url( 'tai-khoan' ),
		'has_clothing'   => $has_clothing,
	) );
}
add_action( 'wp_ajax_nopriv_doremon_check_order_payment', 'doremon_ajax_check_order_payment' );
add_action( 'wp_ajax_doremon_check_order_payment', 'doremon_ajax_check_order_payment' );

/**
 * Dang ky REST API Webhook rieng cho SePay: /wp-json/doremon/v1/sepay-webhook
 */
function doremon_register_sepay_rest_webhook() {
	register_rest_route( 'doremon/v1', '/sepay-webhook', array(
		'methods'             => 'POST',
		'callback'            => 'doremon_handle_sepay_webhook_request',
		'permission_callback' => '__return_true',
	) );
}
add_action( 'rest_api_init', 'doremon_register_sepay_rest_webhook' );

/**
 * Xu ly Webhook nhan tu SePay khi khach chuyen khoan thanh cong
 */
function doremon_handle_sepay_webhook_request( WP_REST_Request $request ) {
	$params = $request->get_json_params();
	if ( ! is_array( $params ) ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid JSON body' ), 400 );
	}

	// Kiem tra loai giao dich (chi xu ly tien vao 'in')
	$transfer_type = $params['transferType'] ?? '';
	if ( 'in' !== $transfer_type ) {
		return new WP_REST_Response( array( 'success' => true, 'message' => 'Ignored transfer type' ), 200 );
	}

	$config = doremon_get_sepay_config();
	$code = (string) ( $params['code'] ?? '' );
	$content = (string) ( $params['content'] ?? '' );
	$transfer_amount = absint( $params['transferAmount'] ?? 0 );

	// Kiem tra giao dich nap vi qua SePay (cu phap NAP{user_id})
	if ( preg_match( '/NAP\s*(\d+)/i', $code, $nap_matches ) || preg_match( '/NAP\s*(\d+)/i', $content, $nap_matches ) ) {
		$topup_user_id = absint( $nap_matches[1] );
		if ( $topup_user_id && get_userdata( $topup_user_id ) && $transfer_amount > 0 ) {
			if ( function_exists( 'doremon_add_wallet_balance' ) ) {
				$trans_ref = $params['referenceCode'] ?? $params['id'] ?? ( 'SEPAY_' . time() );
				doremon_add_wallet_balance(
					$topup_user_id,
					$transfer_amount,
					'Nạp tiền qua SePay VietQR (' . ( $params['gateway'] ?? 'Ngân hàng' ) . ')',
					$trans_ref
				);
				return new WP_REST_Response( array(
					'success' => true,
					'message' => 'Wallet balance topped up successfully',
					'user_id' => $topup_user_id,
					'amount'  => $transfer_amount,
				), 200 );
			}
		}
	}

	// Trich xuat order_id tu code hoac content (vi du "DH45" -> 45)
	$order_id = 0;
	$prefix = preg_quote( $config['prefix'], '/' );
	if ( preg_match( '/' . $prefix . '\s*(\d+)/i', $code, $matches ) ) {
		$order_id = absint( $matches[1] );
	} elseif ( preg_match( '/' . $prefix . '\s*(\d+)/i', $content, $matches ) ) {
		$order_id = absint( $matches[1] );
	}

	if ( ! $order_id ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => 'Order code not found in transaction' ), 200 );
	}

	$post = get_post( $order_id );
	if ( ! $post || 'doremon_rental_order' !== $post->post_type ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => 'Rental order not found' ), 200 );
	}

	$order_total = absint( get_post_meta( $order_id, '_doremon_order_total', true ) );
	if ( $transfer_amount < $order_total ) {
		return new WP_REST_Response( array( 'success' => false, 'message' => 'Transfer amount is less than order total' ), 200 );
	}

	$note = sprintf(
		'SePay: Đã nhận %s vào STK %s (%s) lúc %s. Mã GD: %s',
		number_format_i18n( $transfer_amount ) . 'đ',
		$params['accountNumber'] ?? '',
		$params['gateway'] ?? '',
		$params['transactionDate'] ?? current_time( 'mysql' ),
		$params['referenceCode'] ?? $params['id'] ?? ''
	);

	doremon_mark_rental_order_paid( $order_id, $note );

	return new WP_REST_Response( array(
		'success' => true,
		'message' => 'Order marked as paid successfully',
		'order_id' => $order_id,
	), 200 );
}

/**
 * Hook tu dong bat ca Webhook cua SePay WooCommerce Gateway (neu nguoi dung cai dat san o SePay)
 */
function doremon_catch_sepay_wc_webhook( $response, $handler, $request ) {
	$route = $request->get_route();
	if ( false !== strpos( $route, 'sepay-gateway' ) ) {
		$params = $request->get_json_params();
		if ( is_array( $params ) && ! empty( $params['code'] ) ) {
			if ( preg_match( '/NAP\s*(\d+)/i', $params['code'], $wc_nap ) ) {
				$topup_user_id = absint( $wc_nap[1] );
				if ( $topup_user_id && get_userdata( $topup_user_id ) && function_exists( 'doremon_add_wallet_balance' ) ) {
					doremon_add_wallet_balance(
						$topup_user_id,
						absint( $params['transferAmount'] ?? 0 ),
						'Nạp tiền qua SePay Gateway'
					);
				}
			}
			$config = doremon_get_sepay_config();
			$prefix = preg_quote( $config['prefix'], '/' );
			if ( preg_match( '/' . $prefix . '\s*(\d+)/i', $params['code'], $matches ) ) {
				$order_id = absint( $matches[1] );
				if ( $order_id ) {
					$note = 'SePay Webhook (WC): Đã nhận ' . number_format_i18n( absint( $params['transferAmount'] ?? 0 ) ) . 'đ';
					doremon_mark_rental_order_paid( $order_id, $note );
				}
			}
		}
	}
	return $response;
}
add_filter( 'rest_request_after_callbacks', 'doremon_catch_sepay_wc_webhook', 10, 3 );

/**
 * Trang Admin: Menu con "Cài đặt SePay" duoi muc "Đơn thuê"
 */
function doremon_sepay_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=doremon_rental_order',
		'Cấu hình SePay',
		'Cài đặt SePay',
		'manage_options',
		'doremon-sepay-settings',
		'doremon_render_sepay_settings_page'
	);
}
add_action( 'admin_menu', 'doremon_sepay_admin_menu' );

/**
 * Render trang Cai dat SePay trong Admin
 */
function doremon_render_sepay_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$saved = false;
	if ( isset( $_POST['doremon_sepay_save'] ) && check_admin_referer( 'doremon_sepay_save_action', 'doremon_sepay_nonce' ) ) {
		$new_settings = array(
			'bank_select'          => sanitize_text_field( wp_unslash( $_POST['bank_select'] ?? '' ) ),
			'bank_account_number'  => sanitize_text_field( wp_unslash( $_POST['bank_account_number'] ?? '' ) ),
			'bank_account_holder'  => sanitize_text_field( wp_unslash( $_POST['bank_account_holder'] ?? '' ) ),
			'pay_code_prefix'      => sanitize_text_field( wp_unslash( $_POST['pay_code_prefix'] ?? 'DH' ) ),
			'api_key'              => sanitize_text_field( wp_unslash( $_POST['api_key'] ?? '' ) ),
		);
		update_option( 'doremon_sepay_settings', $new_settings );
		$saved = true;
	}

	$config = doremon_get_sepay_config();
	$banks  = doremon_sepay_banks_list();
	$wc_settings = get_option( 'woocommerce_sepay_settings', array() );
	$has_wc_sepay = class_exists( 'WC_Gateway_SePay' ) || ! empty( $wc_settings );
	$webhook_url = home_url( '/wp-json/doremon/v1/sepay-webhook' );
	?>
	<div class="wrap">
		<h1>Cấu hình Thanh toán SePay (VietQR)</h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><strong>Đã lưu cài đặt SePay thành công!</strong></p></div>
		<?php endif; ?>

		<div style="background:#fff;border-left:4px solid #00a32a;padding:12px 18px;margin:20px 0;box-shadow:0 1px 3px rgba(0,0,0,.08)">
			<p style="margin:0 0 6px 0;font-size:14px">
				<strong>Trạng thái tích hợp:</strong> 
				<?php if ( $has_wc_sepay ) : ?>
					<span style="color:#00a32a;font-weight:700">✓ Đã phát hiện SePay Gateway Plugin trên website</span>
				<?php else : ?>
					<span style="color:#d63638;font-weight:700">● Plugin SePay chưa kích hoạt, đang sử dụng cấu hình trực tiếp của theme</span>
				<?php endif; ?>
			</p>
			<p style="margin:0;color:#646970;font-size:13px">
				Hệ thống tự động đồng bộ cấu hình từ SePay Gateway. Khi khách thuê quét mã, tiền sẽ được chuyển thẳng vào tài khoản của bạn và đơn thuê sẽ tự động kích hoạt ngay lập tức.
			</p>
		</div>

		<div style="display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,0.8fr);gap:24px">
			<form method="post" style="background:#fff;padding:24px;border:1px solid #ccd0d4;border-radius:4px">
				<?php wp_nonce_field( 'doremon_sepay_save_action', 'doremon_sepay_nonce' ); ?>
				
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="bank_select">Ngân hàng thụ hưởng</label></th>
							<td>
								<select name="bank_select" id="bank_select" class="regular-text" style="width:100%;max-width:380px">
									<?php foreach ( $banks as $k => $b ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $config['bank_key'], $k ); ?>>
											<?php echo esc_html( $b['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Chọn ngân hàng của tài khoản SePay.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bank_account_number">Số tài khoản</label></th>
							<td>
								<input name="bank_account_number" type="text" id="bank_account_number" value="<?php echo esc_attr( $config['account_number'] ); ?>" class="regular-text" required placeholder="0123456789">
								<p class="description">Số tài khoản ngân hàng nhận tiền chuyển khoản.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="bank_account_holder">Tên chủ tài khoản</label></th>
							<td>
								<input name="bank_account_holder" type="text" id="bank_account_holder" value="<?php echo esc_attr( $config['account_holder'] ); ?>" class="regular-text" required placeholder="NGUYEN VAN A">
								<p class="description">Tên chủ thẻ (viết hoa không dấu hoặc có dấu).</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pay_code_prefix">Tiền tố mã thanh toán</label></th>
							<td>
								<input name="pay_code_prefix" type="text" id="pay_code_prefix" value="<?php echo esc_attr( $config['prefix'] ); ?>" class="small-text" style="width:100px" required>
								<p class="description">Tiền tố trong nội dung chuyển khoản (Mặc định: <strong>DH</strong> -> KH chuyển "DH123").</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="api_key">API Key (Tùy chọn)</label></th>
							<td>
								<input name="api_key" type="password" id="api_key" value="<?php echo esc_attr( $config['api_key'] ); ?>" class="regular-text">
								<p class="description">API Key lấy tại my.sepay.vn (nếu cấu hình Webhook bảo mật).</p>
							</td>
						</tr>
					</tbody>
				</table>

				<div style="margin-top:20px;padding-top:15px;border-top:1px solid #f0f0f1">
					<p><strong>Webhook URL (Copy vào my.sepay.vn):</strong></p>
					<input type="text" readonly value="<?php echo esc_url( $webhook_url ); ?>" class="regular-text" style="width:100%;background:#f6f7f7" onclick="this.select()">
					<p class="description">Dán link này vào mục <em>Webhook</em> trên dashboard của SePay để nhận xác nhận thanh toán tự động trong 3 giây.</p>
				</div>

				<p class="submit" style="margin-top:24px">
					<button type="submit" name="doremon_sepay_save" class="button button-primary button-large">Lưu cấu hình SePay</button>
				</p>
			</form>

			<div style="background:#fff;padding:24px;border:1px solid #ccd0d4;border-radius:4px;text-align:center">
				<h3 style="margin-top:0">Xem trước Mã VietQR SePay</h3>
				<p style="color:#646970;font-size:13px">Mã QR mẫu với đơn hàng thử nghiệm 50.000đ</p>
				<?php
				$sample_qr = doremon_generate_sepay_payment_data( 999, 50000 );
				?>
				<div style="display:inline-block;padding:12px;background:#f8f9fa;border:1px solid #e2e4e7;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.08)">
					<img src="<?php echo esc_url( $sample_qr['qr_url'] ); ?>" alt="QR Demo" style="max-width:240px;height:auto;display:block">
				</div>
				<div style="margin-top:15px;font-size:13px;line-height:1.6;text-align:left;background:#f0f6fc;padding:12px;border-radius:6px">
					<div><strong>Ngân hàng:</strong> <?php echo esc_html( $sample_qr['bank_name'] ); ?></div>
					<div><strong>STK:</strong> <?php echo esc_html( $sample_qr['account_number'] ); ?></div>
					<div><strong>Chủ TK:</strong> <?php echo esc_html( $sample_qr['account_holder'] ); ?></div>
					<div><strong>Nội dung:</strong> <code style="color:#d63638"><?php echo esc_html( $sample_qr['remark'] ); ?></code></div>
				</div>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Them nut cap nhat trang thai thanh toan nhanh trong danh sach Don Thue
 */
function doremon_add_order_quick_pay_action( $column, $post_id ) {
	if ( 'payment_status' === $column ) {
		$status = get_post_meta( $post_id, '_doremon_payment_status', true ) ?: 'Chờ thanh toán';
		$is_paid = ( 'Đã thanh toán' === $status );
		?>
		<div style="display:flex;align-items:center;gap:6px">
			<span style="display:inline-block;padding:3px 8px;border-radius:3px;font-weight:600;font-size:11px;background:<?php echo $is_paid ? '#e7f7ed;color:#008a20' : '#fff4e5;color:#b25e00'; ?>">
				<?php echo esc_html( $status ); ?>
			</span>
			<?php if ( ! $is_paid ) : ?>
				<?php
				$mark_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'   => 'doremon_quick_mark_paid',
							'order_id' => $post_id,
						),
						admin_url( 'admin-post.php' )
					),
					'doremon_mark_paid_' . $post_id
				);
				?>
				<a href="<?php echo esc_url( $mark_url ); ?>" class="button button-small" title="Xác nhận đã nhận tiền thủ công">
					✓ Đã nhận tiền
				</a>
			<?php endif; ?>
		</div>
		<?php
	}
}
add_action( 'manage_doremon_rental_order_posts_custom_column', 'doremon_add_order_quick_pay_action', 20, 2 );

/**
 * Xu ly danh dau da thanh toan thu cong tu Admin
 */
function doremon_admin_quick_mark_paid() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Không đủ quyền truy cập.' );
	}
	$order_id = absint( $_GET['order_id'] ?? 0 );
	check_admin_referer( 'doremon_mark_paid_' . $order_id );

	doremon_mark_rental_order_paid( $order_id, 'Xác nhận thủ công bởi Quản trị viên lúc ' . current_time( 'mysql' ) );

	wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=doremon_rental_order' ) );
	exit;
}
add_action( 'admin_post_doremon_quick_mark_paid', 'doremon_admin_quick_mark_paid' );

