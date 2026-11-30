<?php
/**
 * Theme setup, styles and scripts for "Thue Ca The Gioi"
 */

if ( ! defined( 'ABSPATH' ) ) {

function doremon_is_placeholder_rental_post( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	return 'Chào tất cả mọi người!' === trim( $post->post_title ) && false !== strpos( $post->post_content, 'Cảm ơn vì đã sử dụng WordPress.' );
}
	exit; // Chặn truy cập trực tiếp.
}

/**
 * Theme support
 */
function doremon_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ) );

	register_nav_menus( array(
		'primary' => __( 'Menu chính', 'doremon' ),
	) );
}
add_action( 'after_setup_theme', 'doremon_theme_setup' );
require_once get_template_directory() . '/inc/game-rentals.php';
require_once get_template_directory() . '/inc/clothing-rentals.php';
require_once get_template_directory() . '/inc/clothing-admin.php';
require_once get_template_directory() . '/inc/sepay.php';
require_once get_template_directory() . '/inc/wallet.php';
require_once get_template_directory() . '/inc/scratch-card.php';

/**
 * Enqueue styles and scripts
 */
function doremon_enqueue_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );
	$style_version = file_exists( get_stylesheet_directory() . '/style.css' )
		? filemtime( get_stylesheet_directory() . '/style.css' )
		: $theme_version;
	$script_version = file_exists( get_template_directory() . '/js/script.js' )
		? filemtime( get_template_directory() . '/js/script.js' )
		: $theme_version;

	// Google Fonts.
	wp_enqueue_style(
		'doremon-google-fonts',
		'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	// Theme stylesheet (style.css ở gốc theme).
	wp_enqueue_style(
		'doremon-style',
		get_stylesheet_uri(),
		array( 'doremon-google-fonts' ),
		$style_version
	);

	// Theme script (đặt trong thư mục /js).
	wp_enqueue_script(
		'doremon-script',
		get_template_directory_uri() . '/js/script.js',
		array(),
		$script_version . '-gallery-20260907-2',
		true
	);
	wp_localize_script( 'doremon-script', 'doremonAuth', array(
		'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
		'nonce'                  => wp_create_nonce( 'doremon_auth_nonce' ),
		'isLoggedIn'             => is_user_logged_in(),
		'userId'                 => get_current_user_id(),
		'accountUrl'             => doremon_rental_page_url( 'tai-khoan' ),
		'walletBalance'          => is_user_logged_in() && function_exists( 'doremon_get_user_wallet_balance' ) ? doremon_get_user_wallet_balance( get_current_user_id() ) : 0,
		'walletBalanceFormatted' => is_user_logged_in() && function_exists( 'doremon_get_user_wallet_balance' ) ? number_format_i18n( doremon_get_user_wallet_balance( get_current_user_id() ) ) . 'đ' : '0đ',
	) );
	wp_enqueue_style( 'doremon-clothing', get_template_directory_uri() . '/css/clothing-rentals.css', array( 'doremon-style' ), filemtime( get_template_directory() . '/css/clothing-rentals.css' ) );
	wp_enqueue_script( 'doremon-clothing', get_template_directory_uri() . '/js/clothing-rentals.js', array( 'doremon-script' ), filemtime( get_template_directory() . '/js/clothing-rentals.js' ), true );
	// 3D Revolving Glass Showcase for Homepage
	if ( is_front_page() || is_home() ) {
		wp_enqueue_style( 'doremon-hero-showcase', get_template_directory_uri() . '/css/hero-showcase.css', array( 'doremon-style' ), filemtime( get_template_directory() . '/css/hero-showcase.css' ) );
		wp_enqueue_script( 'doremon-hero-showcase', get_template_directory_uri() . '/js/hero-showcase.js', array(), filemtime( get_template_directory() . '/js/hero-showcase.js' ), true );
	}
	// Share mascot interactions between the Game and Clothing pages.
	if ( is_page_template( array( 'page-game.php', 'page-quan-ao.php' ) ) ) {
		wp_enqueue_style( 'doremon-game-mascot', get_template_directory_uri() . '/css/game-mascot.css', array( 'doremon-style' ), filemtime( get_template_directory() . '/css/game-mascot.css' ) );
		wp_enqueue_script( 'doremon-game-mascot', get_template_directory_uri() . '/js/game-mascot.js', array(), filemtime( get_template_directory() . '/js/game-mascot.js' ), true );
	}
}
add_action( 'wp_enqueue_scripts', 'doremon_enqueue_assets' );

function doremon_ajax_auth_check() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );
}

function doremon_ajax_login() {
	doremon_ajax_auth_check();
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password = (string) ( $_POST['password'] ?? '' );
	$user = get_user_by( 'email', $email );
	if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		wp_send_json_error( array( 'message' => 'Email hoặc mật khẩu không đúng.' ), 401 );
	}
	wp_set_auth_cookie( $user->ID, true );
	wp_send_json_success( array( 'message' => 'Đăng nhập thành công.', 'userId' => $user->ID, 'redirect' => doremon_rental_page_url( 'tai-khoan' ) ) );
}
add_action( 'wp_ajax_nopriv_doremon_login', 'doremon_ajax_login' );
add_action( 'wp_ajax_doremon_login', 'doremon_ajax_login' );

function doremon_ajax_register() {
	doremon_ajax_auth_check();
	$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$password = (string) ( $_POST['password'] ?? '' );
	if ( ! is_email( $email ) || strlen( $password ) < 6 || '' === $name ) {
		wp_send_json_error( array( 'message' => 'Vui lòng nhập đủ thông tin và dùng mật khẩu từ 6 ký tự.' ), 422 );
	}
	if ( email_exists( $email ) ) {
		wp_send_json_error( array( 'message' => 'Email này đã được đăng ký.' ), 409 );
	}
	$username = sanitize_user( current( explode( '@', $email ) ), true );
	if ( username_exists( $username ) ) {
		$username .= wp_rand( 100, 999 );
	}
	$user_id = wp_insert_user( array(
		'user_login' => $username,
		'user_pass' => $password,
		'user_email' => $email,
		'role' => 'subscriber',
	) );
	if ( is_wp_error( $user_id ) ) {
		wp_send_json_error( array( 'message' => $user_id->get_error_message() ), 422 );
	}
	wp_update_user( array( 'ID' => $user_id, 'display_name' => $name, 'first_name' => $name ) );
	wp_set_auth_cookie( $user_id, true );
	wp_send_json_success( array( 'message' => 'Tạo tài khoản thành công.', 'userId' => $user_id, 'redirect' => doremon_rental_page_url( 'tai-khoan' ) ) );
}
add_action( 'wp_ajax_nopriv_doremon_register', 'doremon_ajax_register' );
add_action( 'wp_ajax_doremon_register', 'doremon_ajax_register' );

function doremon_ajax_create_rental_order() {
	check_ajax_referer( 'doremon_auth_nonce', 'nonce' );

	$customer_name = sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? '' ) );
	$customer_email = sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) );
	$customer_phone = sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) );
	$customer_address = sanitize_textarea_field( wp_unslash( $_POST['customer_address'] ?? '' ) );
	$items = json_decode( wp_unslash( $_POST['items'] ?? '[]' ), true );

	if ( '' === $customer_name || ! is_email( $customer_email ) || '' === $customer_phone || '' === $customer_address || ! is_array( $items ) || empty( $items ) ) {
		wp_send_json_error( array( 'message' => 'Vui lòng nhập đủ thông tin người thuê và sản phẩm.' ), 422 );
	}

	$clothing_context = null;
	try {
	$clothing_context = doremon_clothing_checkout_transaction( $items );
	$order_items = array();
	$total = 0;
	$game_ids = array();
	$clothing_keys = array();
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) { wp_send_json_error( array( 'message' => 'Sản phẩm không hợp lệ.' ), 422 ); }
		$quantity = filter_var( $item['quantity'] ?? 1, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		if ( false === $quantity ) {
			wp_send_json_error( array( 'message' => 'Số lượng sản phẩm phải là số nguyên lớn hơn 0.' ), 422 );
		}
		$post_id = absint( $item['postId'] ?? 0 );
		$post = $post_id ? get_post( $post_id ) : null;
		$allowed_types = array( 'doremon_game', 'doremon_clothing' );
		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, $allowed_types, true ) ) {
			continue;
		}
		$name = get_the_title( $post_id );
		if ( 'doremon_game' === $post->post_type ) {
			if ( ! is_user_logged_in() ) { wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để lưu quyền thuê Game.', 'login_required' => true ), 401 ); }
			if ( isset( $game_ids[ $post_id ] ) ) { wp_send_json_error( array( 'message' => 'Mỗi Game chỉ được có một dòng trong giỏ thuê.' ), 422 ); }
			$game_item = doremon_game_order_item( $post_id, $item['rentalDays'] ?? 1 );
			if ( is_wp_error( $game_item ) ) { wp_send_json_error( array( 'message' => $game_item->get_error_message() ), 422 ); }
			// A changed price requires a fresh review, rather than silently changing the order total.
			if ( ! isset( $item['price'] ) || ! is_numeric( $item['price'] ) || (float) $item['price'] !== (float) $game_item['price'] ) {
				wp_send_json_error( array( 'message' => 'Giá Game vừa thay đổi. Vui lòng mở lại giỏ và xác nhận giá mới.', 'refresh_prices' => true ), 409 );
			}
			$order_items[] = $game_item;
			$game_ids[ $post_id ] = true;
			$total += $game_item['price'];
			continue;
		}
		if ( ! is_user_logged_in() ) { wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để theo dõi lịch thuê và hoàn cọc.', 'login_required' => true ), 401 ); }
		$clothing_item = doremon_clothing_quote( $item, $order_items );
		if ( is_wp_error( $clothing_item ) ) { wp_send_json_error( array( 'message' => $clothing_item->get_error_message() ), 409 ); }
		$key = ! empty( $item['renewOrder'] ) ? 'renew:' . absint( $item['renewOrder'] ) . ':' . absint( $item['renewIndex'] ?? 0 ) : $post_id . ':' . $clothing_item['size'] . ':' . $clothing_item['pickup_date'];
		if ( isset( $clothing_keys[ $key ] ) ) { wp_send_json_error( array( 'message' => 'Lượt thuê quần áo bị trùng trong giỏ.' ), 422 ); }
		$clothing_keys[ $key ] = true;
		if ( ! isset( $item['price'], $item['deposit'] ) || (float) $item['price'] !== (float) $clothing_item['price'] || (float) $item['deposit'] !== (float) $clothing_item['deposit'] ) {
			wp_send_json_error( array( 'message' => 'Giá thuê hoặc tiền cọc đã thay đổi. Vui lòng cập nhật lại quần áo trong giỏ.', 'refresh_clothing' => true ), 409 );
		}
		$order_items[] = $clothing_item;
		$total += $clothing_item['price'] + $clothing_item['deposit'];
	}

	if ( empty( $order_items ) ) {
		wp_send_json_error( array( 'message' => 'Đơn thuê chưa có sản phẩm hợp lệ.' ), 422 );
	}

	$order_id = wp_insert_post( array(
		'post_type' => 'doremon_rental_order',
		'post_status' => 'publish',
		'post_title' => 'Đơn thuê - ' . $customer_name . ' - ' . current_time( 'd/m/Y H:i' ),
		'post_content' => wp_json_encode( $order_items, JSON_UNESCAPED_UNICODE ),
	), true );
	if ( is_wp_error( $order_id ) ) {
		wp_send_json_error( array( 'message' => 'Không thể lưu đơn thuê. Vui lòng thử lại.' ), 500 );
	}

	update_post_meta( $order_id, '_doremon_customer_name', $customer_name );
	update_post_meta( $order_id, '_doremon_customer_email', $customer_email );
	update_post_meta( $order_id, '_doremon_customer_phone', $customer_phone );
	update_post_meta( $order_id, '_doremon_customer_address', $customer_address );
	update_post_meta( $order_id, '_doremon_order_items', $order_items );
	update_post_meta( $order_id, '_doremon_order_total', $total );
	if ( is_user_logged_in() ) {
		update_post_meta( $order_id, '_doremon_customer_user_id', get_current_user_id() );
	}
	if ( $clothing_context ) {
		$clothing_context->commit();
	}

	$payment_method = sanitize_text_field( wp_unslash( $_POST['payment_method'] ?? 'sepay' ) );
	if ( ! in_array( $payment_method, array( 'sepay', 'wallet', 'cod' ), true ) ) {
		$payment_method = 'sepay';
	}

	$has_clothing           = (bool) $clothing_context;
	$clothing_deposit_total = 0;
	$clothing_rent_total    = 0;
	foreach ( $order_items as $order_item ) {
		if ( 'doremon_clothing' === ( $order_item['type'] ?? '' ) ) {
			$clothing_deposit_total += absint( $order_item['deposit'] ?? 0 );
			$clothing_rent_total    += absint( $order_item['price'] ?? 0 );
		}
	}

	$game_downloads = array();
	foreach ( $order_items as $index => $order_item ) {
		if ( 'doremon_game' === ( $order_item['type'] ?? '' ) && function_exists( 'doremon_game_download_url' ) ) {
			$game_downloads[] = array( 'name' => $order_item['name'], 'url' => doremon_game_download_url( $order_id, $index ) );
		}
	}

	// 1. Đơn hàng miễn phí (Tổng tiền = 0)
	if ( $total <= 0 ) {
		doremon_mark_rental_order_paid( $order_id, 'Đơn miễn phí' );
		update_post_meta( $order_id, '_doremon_payment_method', 'free' );
		wp_send_json_success( array(
			'requires_payment' => false,
			'message'          => 'Thanh toán thành công. Đơn thuê đã được ghi nhận.',
			'game_downloads'   => $game_downloads,
			'account_url'      => doremon_rental_page_url( 'tai-khoan' ),
			'has_clothing'     => $has_clothing,
		) );
	}

	// 2. Thanh toán bằng Ví số dư tài khoản
	if ( 'wallet' === $payment_method ) {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'Vui lòng đăng nhập để thanh toán bằng Ví số dư.' ), 401 );
		}
		$user_id        = get_current_user_id();
		$wallet_balance = doremon_get_user_wallet_balance( $user_id );
		if ( $wallet_balance < $total ) {
			wp_send_json_error( array(
				'message'    => 'Số dư ví hiện tại (' . number_format_i18n( $wallet_balance ) . 'đ) không đủ. Bạn cần ' . number_format_i18n( $total ) . 'đ. Vui lòng nạp thêm tiền hoặc chọn thanh toán SePay.',
				'need_topup' => true,
				'shortage'   => $total - $wallet_balance,
			), 422 );
		}

		// Trừ tiền ví thành công
		doremon_deduct_wallet_balance( $user_id, $total, 'Thanh toán đơn thuê #' . $order_id, (string) $order_id );
		update_post_meta( $order_id, '_doremon_payment_method', 'wallet' );
		doremon_mark_rental_order_paid( $order_id, 'Thanh toán bằng Ví số dư tài khoản' );

		wp_send_json_success( array(
			'requires_payment'          => false,
			'paid'                      => true,
			'order_id'                  => $order_id,
			'message'                   => 'Thanh toán thành công bằng Ví số dư! Đơn hàng đã được kích hoạt.',
			'game_downloads'            => $game_downloads,
			'account_url'               => doremon_rental_page_url( 'tai-khoan' ),
			'has_clothing'              => $has_clothing,
			'new_wallet_balance'        => doremon_get_user_wallet_balance( $user_id ),
			'new_wallet_balance_format' => number_format_i18n( doremon_get_user_wallet_balance( $user_id ) ) . 'đ',
		) );
	}

	// 3. Thanh toán khi nhận hàng (COD)
	if ( 'cod' === $payment_method ) {
		if ( ! $has_clothing ) {
			wp_send_json_error( array( 'message' => 'Phương thức COD (Thanh toán khi nhận hàng) chỉ áp dụng cho Quần áo / Thời trang.' ), 422 );
		}

		update_post_meta( $order_id, '_doremon_payment_method', 'cod' );
		update_post_meta( $order_id, '_doremon_cod_rent_total', $clothing_rent_total );
		update_post_meta( $order_id, '_doremon_cod_deposit_total', $clothing_deposit_total );

		if ( $clothing_deposit_total > 0 ) {
			// Cần thanh toán Tiền Cọc trước để giữ đồ và book lịch
			update_post_meta( $order_id, '_doremon_payment_status', 'Chờ cọc (COD)' );
			$sepay_data = doremon_generate_sepay_payment_data( $order_id, $clothing_deposit_total );
			update_post_meta( $order_id, '_doremon_payment_code', $sepay_data['remark'] );

			wp_send_json_success( array(
				'requires_payment' => true,
				'is_cod_deposit'   => true,
				'order_id'         => $order_id,
				'deposit_amount'   => $clothing_deposit_total,
				'deposit_format'   => $sepay_data['amount_format'],
				'rent_amount'      => $clothing_rent_total,
				'rent_format'      => number_format_i18n( $clothing_rent_total ) . 'đ',
				'total'            => $clothing_deposit_total,
				'total_formatted'  => $sepay_data['amount_format'],
				'qr_url'           => $sepay_data['qr_url'],
				'bank_name'        => $sepay_data['bank_name'],
				'bank_code'        => $sepay_data['bank_code'],
				'account_number'   => $sepay_data['account_number'],
				'account_holder'   => $sepay_data['account_holder'],
				'remark'           => $sepay_data['remark'],
				'check_nonce'      => wp_create_nonce( 'doremon_check_order_' . $order_id ),
				'message'          => 'Đơn COD đã tạo. Vui lòng quét mã cọc ' . $sepay_data['amount_format'] . ' để giữ đồ. Tiền thuê ' . number_format_i18n( $clothing_rent_total ) . 'đ sẽ trả khi nhận hàng.',
			) );
		} else {
			// Không có cọc -> Đơn COD sẵn sàng
			update_post_meta( $order_id, '_doremon_payment_status', 'Chờ giao hàng (COD)' );
			wp_send_json_success( array(
				'requires_payment' => false,
				'paid'             => false,
				'is_cod'           => true,
				'order_id'         => $order_id,
				'message'          => 'Đơn thuê COD đã được ghi nhận! Shop sẽ liên hệ xác nhận và giao đồ tận nơi cho bạn.',
				'account_url'      => doremon_rental_page_url( 'tai-khoan' ),
				'has_clothing'     => true,
			) );
		}
	}

	// 4. Mặc định: Thanh toán trực tuyến qua SePay VietQR
	update_post_meta( $order_id, '_doremon_payment_method', 'sepay' );
	update_post_meta( $order_id, '_doremon_payment_status', 'Chờ thanh toán' );
	$sepay_data = doremon_generate_sepay_payment_data( $order_id, $total );
	update_post_meta( $order_id, '_doremon_payment_code', $sepay_data['remark'] );

	wp_send_json_success( array(
		'requires_payment' => true,
		'order_id'         => $order_id,
		'total'            => $total,
		'total_formatted'  => $sepay_data['amount_format'],
		'qr_url'           => $sepay_data['qr_url'],
		'bank_name'        => $sepay_data['bank_name'],
		'bank_code'        => $sepay_data['bank_code'],
		'account_number'   => $sepay_data['account_number'],
		'account_holder'   => $sepay_data['account_holder'],
		'remark'           => $sepay_data['remark'],
		'check_nonce'      => wp_create_nonce( 'doremon_check_order_' . $order_id ),
		'message'          => 'Đơn thuê đã được khởi tạo. Vui lòng quét mã QR SePay để thanh toán.',
	) );
	} catch ( Doremon_Clothing_Exception $error ) {
		if ( $clothing_context ) { $clothing_context->close(); }
		wp_send_json_error( array( 'message' => $error->getMessage() ), 409 );
	} finally {
		if ( $clothing_context ) { $clothing_context->close(); }
	}
}
add_action( 'wp_ajax_nopriv_doremon_create_rental_order', 'doremon_ajax_create_rental_order' );
add_action( 'wp_ajax_doremon_create_rental_order', 'doremon_ajax_create_rental_order' );

function doremon_password_security_profile_field( $profile_user ) {
	?>
	<h2>Bảo mật tài khoản Thuê Cả Thế Giới</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label>Mật khẩu</label></th>
			<td>
				<strong>Đã được mã hóa bằng hash WordPress</strong>
				<p class="description">Mật khẩu không được hiển thị hoặc lưu dạng văn bản. Bạn có thể dùng nút đặt mật khẩu mới bên dưới.</p>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'doremon_password_security_profile_field' );
add_action( 'edit_user_profile', 'doremon_password_security_profile_field' );

function doremon_register_rental_content() {
	register_post_type( 'doremon_game', array(
		'labels' => array( 'name' => 'Game', 'singular_name' => 'Game' ),
		'public' => true,
		'has_archive' => false,
		'show_in_rest' => true,
		'menu_icon' => 'dashicons-games',
		'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		'taxonomies' => array( 'doremon_game_genre' ),
	) );
	register_taxonomy( 'doremon_game_genre', 'doremon_game', array(
		'label' => 'Thể loại game',
		'public' => false,
		'show_ui' => true,
		'show_in_rest' => true,
		'show_admin_column' => true,
		'hierarchical' => true,
	) );
	register_taxonomy_for_object_type( 'doremon_game_genre', 'doremon_game' );

	register_post_type( 'doremon_clothing', array(
		'labels' => array( 'name' => 'Quần áo', 'singular_name' => 'Sản phẩm quần áo' ),
		'public' => true,
		'has_archive' => false,
		'show_in_rest' => true,
		'menu_icon' => 'dashicons-admin-appearance',
		'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
	) );
	register_post_type( 'doremon_rental_order', array(
		'labels' => array( 'name' => 'Đơn thuê', 'singular_name' => 'Đơn thuê' ),
		'public' => false,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_icon' => 'dashicons-clipboard',
		'supports' => array( 'title' ),
	) );
	register_taxonomy( 'doremon_clothing_category', 'doremon_clothing', array(
		'label' => 'Danh mục quần áo',
		'public' => false,
		'show_ui' => true,
		'show_in_rest' => true,
		'hierarchical' => false,
	) );
}
add_action( 'init', 'doremon_register_rental_content' );

function doremon_is_placeholder_rental_post( $post ) {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	return 'Chào tất cả mọi người!' === trim( $post->post_title ) && false !== strpos( $post->post_content, 'Cảm ơn vì đã sử dụng WordPress.' );
}

function doremon_rental_order_meta_boxes() {
	add_meta_box( 'doremon_rental_order_details', 'Thông tin đơn thuê', 'doremon_render_rental_order_meta_box', 'doremon_rental_order', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'doremon_rental_order_meta_boxes' );

function doremon_render_rental_order_meta_box( $post ) {
	$items = get_post_meta( $post->ID, '_doremon_order_items', true );
	$items = is_array( $items ) ? $items : array();
	$total = absint( get_post_meta( $post->ID, '_doremon_order_total', true ) );
	$payment_status = get_post_meta( $post->ID, '_doremon_payment_status', true );
	?>
	<table class="widefat striped"><tbody>
		<tr><td><strong>Người thuê</strong></td><td><?php echo esc_html( get_post_meta( $post->ID, '_doremon_customer_name', true ) ); ?></td></tr>
		<tr><td><strong>Email</strong></td><td><?php echo esc_html( get_post_meta( $post->ID, '_doremon_customer_email', true ) ); ?></td></tr>
		<tr><td><strong>Số điện thoại</strong></td><td><?php echo esc_html( get_post_meta( $post->ID, '_doremon_customer_phone', true ) ); ?></td></tr>
		<tr><td><strong>Địa chỉ</strong></td><td><?php echo nl2br( esc_html( get_post_meta( $post->ID, '_doremon_customer_address', true ) ) ); ?></td></tr>
		<tr><td><strong>Trạng thái</strong></td><td><?php echo esc_html( $payment_status ?: 'Đã thanh toán' ); ?></td></tr>
	</tbody></table>
	<h3>Sản phẩm thuê</h3>
	<table class="widefat striped"><thead><tr><th>Sản phẩm</th><th>Loại</th><th>Giá thuê</th><th>Số lượng / thời gian</th></tr></thead><tbody>
	<?php foreach ( $items as $item ) : ?>
		<?php $is_game = 'doremon_game' === ( $item['type'] ?? '' ); ?>
		<tr><td><?php echo esc_html( $item['name'] ?? '' ); ?></td><td><?php echo $is_game ? 'Game' : 'Quần áo'; ?></td><td><?php echo esc_html( number_format_i18n( absint( $item['price'] ?? 0 ) ) . ( $is_game || ! empty( $item['pickup_date'] ) ? 'đ / kỳ thuê' : 'đ / ngày' ) ); ?></td><td>
		<?php if ( $is_game ) : ?>
			<?php echo esc_html( ( $item['rental_days'] ?? '?' ) . ' ngày · ' . doremon_game_status_label( doremon_game_rental_status( $item ) ) ); ?>
			<?php if ( ! empty( $item['rental_start'] ) && ! empty( $item['rental_expires'] ) ) : ?><br>Bắt đầu: <?php echo esc_html( wp_date( 'd/m/Y H:i', $item['rental_start'] ) ); ?><br>Hết hạn: <?php echo esc_html( wp_date( 'd/m/Y H:i', $item['rental_expires'] ) ); ?><?php endif; ?>
		<?php elseif ( ! empty( $item['pickup_date'] ) ) : echo esc_html( 'Size ' . $item['size'] . ' · ' . $item['rental_days'] . ' ngày · ' . $item['pickup_date'] . ' → ' . $item['return_date'] );
		else : echo esc_html( max( 1, absint( $item['quantity'] ?? 1 ) ) ); endif; ?>
		</td></tr>
	<?php endforeach; ?>
	<tr><th colspan="3">Tổng cộng</th><th><?php echo esc_html( number_format_i18n( $total ) . 'đ' ); ?></th></tr>
	</tbody></table>
	<?php
}

function doremon_rental_order_columns( $columns ) {
	return array(
		'cb' => $columns['cb'],
		'title' => 'Đơn thuê',
		'customer' => 'Người thuê',
		'total' => 'Tổng tiền',
		'payment_status' => 'Trạng thái',
		'date' => 'Ngày tạo',
	);
}
add_filter( 'manage_doremon_rental_order_posts_columns', 'doremon_rental_order_columns' );

function doremon_rental_order_column_content( $column, $post_id ) {
	if ( 'customer' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_doremon_customer_name', true ) );
	}
	if ( 'total' === $column ) {
		echo esc_html( number_format_i18n( absint( get_post_meta( $post_id, '_doremon_order_total', true ) ) ) . 'đ' );
	}
	if ( 'payment_status' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_doremon_payment_status', true ) ?: 'Đã thanh toán' );
	}
}
add_action( 'manage_doremon_rental_order_posts_custom_column', 'doremon_rental_order_column_content', 10, 2 );

function doremon_refresh_rental_rewrites() {
	$rewrite_version = '20260906';
	if ( get_option( 'doremon_rental_rewrite_version' ) === $rewrite_version ) {
		return;
	}
	flush_rewrite_rules( false );
	update_option( 'doremon_rental_rewrite_version', $rewrite_version );
}
add_action( 'init', 'doremon_refresh_rental_rewrites', 30 );

function doremon_register_rental_price_meta() {
	foreach ( array( 'doremon_game', 'doremon_clothing' ) as $screen_type ) {
		add_meta_box( 'doremon_rental_price', 'Giá thuê', 'doremon_rental_price_meta_box', $screen_type, 'side' );
		add_meta_box( 'doremon_rental_gallery', 'Thư viện ảnh', 'doremon_rental_gallery_meta_box', $screen_type, 'normal', 'default' );
	}
	add_meta_box( 'doremon_game_clip', 'Clip giới thiệu game', 'doremon_game_clip_meta_box', 'doremon_game', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'doremon_register_rental_price_meta' );

function doremon_enqueue_rental_admin_media( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->post_type, array( 'doremon_game', 'doremon_clothing' ), true ) ) {
		wp_enqueue_media();
	}
}
add_action( 'admin_enqueue_scripts', 'doremon_enqueue_rental_admin_media' );

function doremon_get_rental_gallery_ids( $post_id ) {
	$gallery_ids = get_post_meta( $post_id, '_doremon_rental_gallery', true );
	if ( is_string( $gallery_ids ) && '' !== trim( $gallery_ids ) ) {
		$gallery_ids = explode( ',', $gallery_ids );
	}
	if ( ! is_array( $gallery_ids ) ) {
		$gallery_ids = array();
	}
	$gallery_ids = array_values( array_filter( array_unique( array_map( 'absint', $gallery_ids ) ) ) );
	$gallery_ids = array_values( array_filter( $gallery_ids, function ( $image_id ) {
		return (bool) wp_get_attachment_url( $image_id );
	} ) );

	if ( count( $gallery_ids ) < 2 ) {
		$attached_images = get_children( array(
			'post_parent' => $post_id,
			'post_type' => 'attachment',
			'post_mime_type' => 'image',
			'numberposts' => -1,
			'orderby' => 'menu_order ID',
			'order' => 'ASC',
			'fields' => 'ids',
		) );
		$gallery_ids = array_values( array_unique( array_merge( $gallery_ids, array_map( 'absint', $attached_images ) ) ) );
	}

	return $gallery_ids;
}

function doremon_rental_gallery_meta_box( $post ) {
	$gallery_ids = doremon_get_rental_gallery_ids( $post->ID );
	wp_nonce_field( 'doremon_save_rental_gallery', 'doremon_rental_gallery_nonce' );
	?>
	<p>Chọn nhiều ảnh để hiển thị trong trang chi tiết. Ảnh đại diện vẫn được dùng làm ảnh chính nếu chưa chọn gallery.</p>
	<input type="hidden" id="doremon-rental-gallery" name="doremon_rental_gallery" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
	<div id="doremon-rental-gallery-preview" style="display:flex;gap:8px;flex-wrap:wrap;margin:12px 0">
		<?php foreach ( $gallery_ids as $image_id ) : ?>
			<?php $image_url = wp_get_attachment_image_url( $image_id, 'thumbnail' ); ?>
			<?php if ( $image_url ) : ?><img src="<?php echo esc_url( $image_url ); ?>" data-image-id="<?php echo esc_attr( $image_id ); ?>" style="width:80px;height:80px;object-fit:cover;border:1px solid #ccd0d4"><?php endif; ?>
		<?php endforeach; ?>
	</div>
	<button type="button" class="button" id="doremon-rental-gallery-select">Chọn nhiều ảnh</button>
	<button type="button" class="button" id="doremon-rental-gallery-clear">Xóa tất cả</button>
	<?php
}

function doremon_save_rental_gallery( $post_id ) {
	if ( ! isset( $_POST['doremon_rental_gallery_nonce'] ) || ! wp_verify_nonce( $_POST['doremon_rental_gallery_nonce'], 'doremon_save_rental_gallery' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$gallery_ids = isset( $_POST['doremon_rental_gallery'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['doremon_rental_gallery'] ) ) ) : array();
	$gallery_ids = array_values( array_filter( array_unique( array_map( 'absint', $gallery_ids ) ) ) );
	update_post_meta( $post_id, '_doremon_rental_gallery', $gallery_ids );
}
add_action( 'save_post_doremon_game', 'doremon_save_rental_gallery' );
add_action( 'save_post_doremon_clothing', 'doremon_save_rental_gallery' );

function doremon_game_clip_meta_box( $post ) {
	wp_nonce_field( 'doremon_save_game_clip', 'doremon_game_clip_nonce' );
	$clip_url = get_post_meta( $post->ID, '_doremon_game_clip_url', true );
	?>
	<label for="doremon-game-clip-url">Dán link YouTube, Vimeo hoặc link file video</label>
	<input id="doremon-game-clip-url" name="doremon_game_clip_url" type="url" value="<?php echo esc_attr( $clip_url ); ?>" placeholder="https://..." style="width:100%;margin-top:6px">
	<p class="description">Không cần tải video lên WordPress. Clip sẽ hiện khi rê chuột lên game.</p>
	<?php
}

function doremon_save_game_clip( $post_id ) {
	if ( ! isset( $_POST['doremon_game_clip_nonce'] ) || ! wp_verify_nonce( $_POST['doremon_game_clip_nonce'], 'doremon_save_game_clip' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$clip_url = isset( $_POST['doremon_game_clip_url'] ) ? esc_url_raw( wp_unslash( $_POST['doremon_game_clip_url'] ) ) : '';
	if ( $clip_url ) {
		update_post_meta( $post_id, '_doremon_game_clip_url', $clip_url );
	} else {
		delete_post_meta( $post_id, '_doremon_game_clip_url' );
	}
}
add_action( 'save_post_doremon_game', 'doremon_save_game_clip' );

function doremon_get_game_clip_embed_url( $clip_url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $clip_url, $matches ) ) {
		return 'https://www.youtube.com/embed/' . rawurlencode( $matches[1] ) . '?autoplay=1&mute=1&loop=1&playlist=' . rawurlencode( $matches[1] ) . '&controls=0&rel=0';
	}
	if ( preg_match( '~vimeo\.com/(?:video/)?([0-9]+)~', $clip_url, $matches ) ) {
		return 'https://player.vimeo.com/video/' . rawurlencode( $matches[1] ) . '?autoplay=1&muted=1&loop=1&background=1';
	}
	return '';
}

function doremon_rental_gallery_admin_script() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, array( 'doremon_game', 'doremon_clothing' ), true ) ) {
		return;
	}
	?>
	<script>
	jQuery(function($) {
		var frame;
		var input = $('#doremon-rental-gallery');
		var preview = $('#doremon-rental-gallery-preview');
		$('#doremon-rental-gallery-select').on('click', function() {
			if (frame) { frame.open(); return; }
			frame = wp.media({ title: 'Chọn ảnh gallery', button: { text: 'Dùng các ảnh này' }, multiple: true });
			frame.on('select', function() {
				var ids = [];
				preview.empty();
				frame.state().get('selection').each(function(attachment) {
					var data = attachment.toJSON();
					var image = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;
					ids.push(data.id);
					$('<img>', { src: image, 'data-image-id': data.id }).css({ width: '80px', height: '80px', objectFit: 'cover', border: '1px solid #ccd0d4' }).appendTo(preview);
				});
				input.val(ids.join(','));
			});
			frame.open();
		});
		$('#doremon-rental-gallery-clear').on('click', function() { input.val(''); preview.empty(); });
	});
	</script>
	<?php
}
add_action( 'admin_footer-post.php', 'doremon_rental_gallery_admin_script' );
add_action( 'admin_footer-post-new.php', 'doremon_rental_gallery_admin_script' );

function doremon_rental_price_meta_box( $post ) {
	wp_nonce_field( 'doremon_save_rental_price', 'doremon_rental_price_nonce' );
	$value = get_post_meta( $post->ID, '_doremon_rental_price', true );
	echo '<label for="doremon-rental-price">Giá theo ngày (VNĐ)</label>';
	echo '<input id="doremon-rental-price" name="doremon_rental_price" type="number" min="0" step="1000" value="' . esc_attr( $value ) . '" style="width:100%;margin-top:6px">';
}

function doremon_save_rental_price( $post_id ) {
	if ( ! isset( $_POST['doremon_rental_price_nonce'] ) || ! wp_verify_nonce( $_POST['doremon_rental_price_nonce'], 'doremon_save_rental_price' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['doremon_rental_price'] ) ) {
		update_post_meta( $post_id, '_doremon_rental_price', absint( $_POST['doremon_rental_price'] ) );
	}
}
add_action( 'save_post_doremon_game', 'doremon_save_rental_price' );
add_action( 'save_post_doremon_clothing', 'doremon_save_rental_price' );

function doremon_ensure_rental_pages() {
	$pages = array(
		'game' => array( 'title' => 'Xem Game', 'template' => 'page-game.php' ),
		'quan-ao' => array( 'title' => 'Xem Quần Áo', 'template' => 'page-quan-ao.php' ),
		'tai-khoan' => array( 'title' => 'Tài khoản', 'template' => 'page-account.php' ),
	);

	foreach ( $pages as $slug => $page ) {
		$existing_page = get_page_by_path( $slug );
		if ( $existing_page ) {
			continue;
		}
		$page_id = wp_insert_post( array(
			'post_title' => $page['title'],
			'post_name' => $slug,
			'post_status' => 'publish',
			'post_type' => 'page',
		) );
		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_post_meta( $page_id, '_wp_page_template', $page['template'] );
		}
	}
}
add_action( 'after_switch_theme', 'doremon_ensure_rental_pages' );
add_action( 'init', 'doremon_ensure_rental_pages', 20 );

function doremon_rental_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/index.php/' . $slug . '/' );
}

function doremon_support_page_url() {
	$page = get_page_by_path( 'chinh-sach-thue' );
	if ( ! $page ) {
		$page = get_page_by_path( 'lien-he' );
	}
	if ( ! $page ) {
		$pages = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-chinh-sach-thue.php', 'number' => 1 ) );
		$page = $pages ? $pages[0] : null;
	}

	return $page ? get_permalink( $page ) : home_url( '/chinh-sach-thue/' );
}
