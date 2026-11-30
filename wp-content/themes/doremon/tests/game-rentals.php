<?php
// Run with PHP CLI. All fixture writes are rolled back; no emails or downloads.
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'DOING_AJAX', true );
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
function rental_assert( $value, $label ) {
	if ( ! $value ) { throw new RuntimeException( $label ); }
}
function rental_ajax( $items ) {
	$_POST = array( 'customer_name' => 'Rental Test', 'customer_email' => 'rental-test@example.invalid', 'customer_phone' => '0000000000', 'customer_address' => 'Test fixture', 'items' => wp_json_encode( $items ) );
	$_REQUEST['nonce'] = wp_create_nonce( 'doremon_auth_nonce' );
	ob_start();
	try { doremon_ajax_create_rental_order(); }
	catch ( RuntimeException $error ) { if ( 'ajax_exit' !== $error->getMessage() ) { ob_end_clean(); throw $error; } }
	return json_decode( ob_get_clean(), true );
}
add_filter( 'wp_die_ajax_handler', function() { return function() { throw new RuntimeException( 'ajax_exit' ); }; } );
$engines = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
foreach ( $engines as $table ) {
	if ( in_array( $table['Name'], array( $wpdb->posts, $wpdb->postmeta, $wpdb->users, $wpdb->usermeta, $wpdb->options ), true ) ) {
		rental_assert( 'InnoDB' === $table['Engine'], 'Tests require transactional tables.' );
	}
}
$wpdb->query( 'START TRANSACTION' );
$result = '';
try {
	$user_id = wp_insert_user( array( 'user_login' => 'rental_test_' . wp_generate_password( 10, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
	rental_assert( ! is_wp_error( $user_id ), 'Create test user' );
	wp_set_current_user( $user_id );
	$game = wp_insert_post( array( 'post_type' => 'doremon_game', 'post_status' => 'publish', 'post_title' => 'Rental test game' ) );
	$clothes = wp_insert_post( array( 'post_type' => 'doremon_clothing', 'post_status' => 'publish', 'post_title' => 'Rental test clothing' ) );
	update_post_meta( $game, '_doremon_rental_price', 10000 );
	update_post_meta( $game, '_doremon_game_download_url', 'https://example.invalid/test-game.zip' );
	update_post_meta( $clothes, '_doremon_rental_price', 30000 );
	update_post_meta( $clothes, '_doremon_clothing_stock', array( 'M' => 1 ) );
	update_post_meta( $clothes, '_doremon_clothing_deposit', 200000 );
	$prices = doremon_game_prices( $game );
	rental_assert( ! isset( doremon_game_public_config( $game )['url'] ), 'Public config excludes download URL' );
	foreach ( array( 1 => 10000, 10 => 80000, 11 => 86000, 20 => 140000, 30 => 180000, 31 => 186000 ) as $days => $price ) {
		rental_assert( doremon_game_price_for_days( $prices, $days ) === $price, 'Price for ' . $days . ' days' );
	}
	$start = ( new DateTimeImmutable( '2026-09-15 10:00:00', wp_timezone() ) )->getTimestamp();
	$dated = doremon_game_order_item( $game, 20, $start );
	rental_assert( wp_date( 'Y-m-d H:i', $dated['rental_expires'] ) === '2026-10-05 10:00', 'Calendar expiry' );
	rental_assert( 'active' === doremon_game_rental_status( $dated, $dated['rental_expires'] - 1 ), 'Before expiry' );
	rental_assert( 'expired' === doremon_game_rental_status( $dated, $dated['rental_expires'] ), 'At expiry' );
	foreach ( array( 0, -1, 1.5, 'abc', 3651 ) as $invalid ) {
		rental_assert( is_wp_error( doremon_game_order_item( $game, $invalid ) ), 'Invalid duration' );
	}
	$game_input = array( 'postId' => $game, 'quantity' => 99, 'rentalDays' => 11, 'price' => 86000 );
	$clothes_input = array( 'postId' => $clothes, 'quantity' => 1, 'price' => 54000, 'deposit' => 200000, 'size' => 'M', 'rentalDays' => 3, 'pickupDate' => doremon_clothing_today() );
	$response = rental_ajax( array( $game_input, $clothes_input ) );
	rental_assert( $response['success'], 'Mixed checkout' );
	$history = doremon_account_game_history( $user_id );
	rental_assert( count( $history ) === 1, 'Owner history' );
	$order_id = $history[0]['order_id'];
	$items = get_post_meta( $order_id, '_doremon_order_items', true );
	rental_assert( $items[0]['quantity'] === 1 && $items[0]['rental_days'] === 11 && $items[0]['price'] === 86000, 'Game is one license with days' );
	rental_assert( $items[1]['quantity'] === 1 && $items[1]['price'] === 54000 && $items[1]['deposit'] === 200000, 'Clothing rental and deposit coexist with Game' );
	rental_assert( (int) get_post_meta( $order_id, '_doremon_order_total', true ) === 340000, 'Mixed total' );
	rental_assert( null !== doremon_game_order_access_item( $order_id, 0, $user_id ), 'Owner download allowed' );
	rental_assert( null === doremon_game_order_access_item( $order_id, 0, $user_id + 1 ), 'Other user denied' );
	rental_assert( null === doremon_game_order_access_item( $order_id, 1, $user_id ), 'Clothing is not downloadable game' );
	rental_assert( null === doremon_game_order_access_item( $order_id, 0, 0 ), 'Guest denied' );
	rental_assert( array() === doremon_account_game_history( $user_id + 1 ), 'Other history denied' );
	rental_assert( strpos( wp_json_encode( $response ), 'example.invalid/test-game.zip' ) === false, 'Response does not leak target URL' );
	update_post_meta( $order_id, '_doremon_payment_status', 'Chưa thanh toán' );
	rental_assert( null === doremon_game_order_access_item( $order_id, 0, $user_id ), 'Unpaid denied' );
	update_post_meta( $order_id, '_doremon_payment_status', 'Đã thanh toán' );
	$items[0]['rental_expires'] = time();
	update_post_meta( $order_id, '_doremon_order_items', $items );
	rental_assert( null === doremon_game_order_access_item( $order_id, 0, $user_id ), 'Expired access denied' );
	$response = rental_ajax( array( $game_input ) );
	rental_assert( $response['success'], 'Renew expired game through checkout' );
	$history = doremon_account_game_history( $user_id );
	rental_assert( count( $history ) === 2 && 'active' === $history[0]['status'] && 'expired' === $history[1]['status'], 'Renewal preserves history and grants new access' );
	ob_start();
	include dirname( __DIR__ ) . '/template-parts/account-games.php';
	$html = ob_get_clean();
	rental_assert( substr_count( $html, 'class="account-game-card"' ) === 2, 'Account renders rental history' );
	rental_assert( substr_count( $html, 'class="rental-btn rental-btn-primary game-access-download"' ) === 1, 'Only active rental renders download' );
	rental_assert( strpos( $html, 'example.invalid/test-game.zip' ) === false, 'Account does not embed source URL' );
	ob_start();
	doremon_render_rental_order_meta_box( get_post( $order_id ) );
	$admin_html = ob_get_clean();
	rental_assert( strpos( $admin_html, '11 ngày' ) !== false, 'Admin shows rental days' );
	// Repeat purchases from the public catalogue accumulate while still active.
	$active_before = $history[0];
	$response = rental_ajax( array( $game_input ) );
	rental_assert( $response['success'], 'Repeat active game checkout' );
	$history = doremon_account_game_history( $user_id );
	rental_assert( count( $history ) === 2 && $history[0]['rental_days'] === 22, 'One active card with accumulated days; expired period stays separate' );
	$expected_end = ( new DateTimeImmutable( '@' . $active_before['rental_expires'] ) )->setTimezone( wp_timezone() )->modify( '+11 days' )->getTimestamp();
	rental_assert( $history[0]['rental_expires'] === $expected_end && $history[0]['price'] === 172000, 'Repeat purchase appends days to expiry and sums paid fees' );
	foreach ( $history[0]['rental_members'] as $key => $receipt ) {
		list( $receipt_order, $receipt_index ) = array_map( 'intval', explode( ':', $key ) );
		$access = doremon_game_order_access_item( $receipt_order, $receipt_index, $user_id );
		rental_assert( $access && $access['rental_expires'] === $expected_end, 'Every receipt download uses accumulated expiry' );
	}
	$again = doremon_account_game_history( $user_id );
	rental_assert( $again === $history, 'Refresh does not add days twice' );
	$root_receipt = get_post_meta( $active_before['order_id'], '_doremon_order_items', true );
	rental_assert( $root_receipt[0]['rental_days'] === 11 && $root_receipt[0]['price'] === 86000, 'Original financial receipt unchanged' );
	ob_start(); include dirname( __DIR__ ) . '/template-parts/account-games.php'; $combined_html = ob_get_clean();
	rental_assert( substr_count( $combined_html, 'class="account-game-card"' ) === 2 && strpos( $combined_html, 'Đã cộng dồn 2 lần thuê' ) !== false, 'Combined card and receipt details render' );
	$original_item = $items[0];
	unset( $items[0]['rental_start'], $items[0]['rental_expires'], $items[0]['rental_days'] );
	update_post_meta( $order_id, '_doremon_order_items', $items );
	rental_assert( null === doremon_game_order_access_item( $order_id, 0, $user_id ), 'Legacy undated rental does not grant access' );
	rental_assert( count( doremon_account_game_history( $user_id ) ) === 1, 'Legacy rental hidden from account' );
	$items[0] = $original_item;
	update_post_meta( $order_id, '_doremon_order_items', $items );
	$bad_price = $game_input; $bad_price['price'] = 1;
	$response = rental_ajax( array( $bad_price ) );
	rental_assert( ! $response['success'] && $response['data']['refresh_prices'], 'Price tampering rejected' );
	$response = rental_ajax( array( $game_input, $game_input ) );
	rental_assert( ! $response['success'], 'Duplicate game rejected' );
	// Previously duplicated 30-day and 10-day receipts form one real entitlement.
	$first = doremon_game_order_item( $game_input['postId'], 30, $start ); $first['order_id'] = 1; $first['item_index'] = 0;
	$second = doremon_game_order_item( $game_input['postId'], 10, $start + DAY_IN_SECONDS ); $second['order_id'] = 2; $second['item_index'] = 0;
	$folded = doremon_game_combine_rentals( array( $second, $first ), $start + 35 * DAY_IN_SECONDS );
	rental_assert( count( $folded ) === 1 && $folded[0]['rental_days'] === 40 && 'active' === $folded[0]['status'], 'Old overlaps preserve all 40 purchased days, beyond both original expiries' );
	rental_assert( 'expired' === doremon_game_combine_rentals( array( $first, $second ), $folded[0]['rental_expires'] )[0]['status'], 'Combined entitlement expires at exact boundary' );
	$simultaneous = $first; $simultaneous['order_id'] = 3;
	$folded = doremon_game_combine_rentals( array( $simultaneous, $first ), $start );
	rental_assert( $folded[0]['rental_days'] === 60 && count( $folded[0]['rental_members'] ) === 2, 'Simultaneous checkouts cannot lose purchased days' );
	wp_set_current_user( 0 );
	$response = rental_ajax( array( $game_input ) );
	rental_assert( ! $response['success'] && $response['data']['login_required'], 'Guest game order denied' );
	$response = rental_ajax( array( $clothes_input ) );
	rental_assert( ! $response['success'] && $response['data']['login_required'], 'New clothing tracking requires login' );
	$result = "PASS: real WordPress checkout, mixed cart, pricing, dates, ownership, expiration, renewal, tampering, guest clothing. Fixtures rolled back.\n";
} catch ( Throwable $error ) {
	$result = 'FAIL: ' . $error->getMessage() . "\n";
} finally {
	$wpdb->query( 'ROLLBACK' );
	wp_cache_flush();
}
echo $result;
exit( strpos( $result, 'PASS:' ) === 0 ? 0 : 1 );
