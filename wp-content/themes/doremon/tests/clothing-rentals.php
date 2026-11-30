<?php
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'DOING_AJAX', true );
require dirname( __DIR__, 4 ) . '/wp-load.php';
global $wpdb;
function clothing_assert( $test, $label ) { if ( ! $test ) { throw new RuntimeException( $label ); } }
function clothing_ajax_test( $items ) {
	$_POST = array( 'customer_name' => 'Clothing test', 'customer_email' => 'test@example.invalid', 'customer_phone' => '0000000000', 'customer_address' => 'Fixture', 'items' => wp_json_encode( $items ) );
	$_REQUEST['nonce'] = wp_create_nonce( 'doremon_auth_nonce' );
	ob_start();
	try { doremon_ajax_create_rental_order(); } catch ( RuntimeException $error ) { if ( 'test_ajax_exit' !== $error->getMessage() ) { ob_end_clean(); throw $error; } }
	return json_decode( ob_get_clean(), true );
}
add_filter( 'wp_die_ajax_handler', function() { return function() { throw new RuntimeException( 'test_ajax_exit' ); }; } );
foreach ( array( $wpdb->posts, $wpdb->postmeta, $wpdb->users, $wpdb->usermeta, $wpdb->options ) as $table ) {
	clothing_assert( 'InnoDB' === $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table ) ), 'Transactional test tables' );
}
$wpdb->query( 'START TRANSACTION' ); $message = '';
try {
	$user = wp_insert_user( array( 'user_login' => 'cloth_test_' . wp_generate_password( 9, false ), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
	$admin = wp_insert_user( array( 'user_login' => 'cloth_admin_' . wp_generate_password( 9, false ), 'user_pass' => wp_generate_password(), 'role' => 'administrator' ) );
	clothing_assert( ! is_wp_error( $user ) && ! is_wp_error( $admin ), 'Test users' );
	wp_set_current_user( $user );
	$id = wp_insert_post( array( 'post_type' => 'doremon_clothing', 'post_status' => 'publish', 'post_title' => 'Clothing fixture' ) );
	update_post_meta( $id, '_doremon_rental_price', 50000 );
	update_post_meta( $id, '_doremon_clothing_stock', array( 'S' => 0, 'M' => 1, 'L' => 2 ) );
	update_post_meta( $id, '_doremon_clothing_deposit', 200000 );
	$today = doremon_clothing_today(); $config = doremon_clothing_config( $id );
	foreach ( array( 1 => 50000, 3 => 90000, 4 => 105000, 7 => 150000, 14 => 250000 ) as $days => $price ) { clothing_assert( doremon_clothing_price( $config['prices'], $days ) === $price, 'Package price ' . $days ); }
	clothing_assert( doremon_clothing_add_days( '2026-09-20', 3 ) === '2026-09-23', 'Return calculation' );
	clothing_assert( ! doremon_clothing_date( '2026-02-30' ), 'Invalid calendar date rejected' );
	$input = array( 'postId' => $id, 'quantity' => 9, 'size' => 'M', 'rentalDays' => 3, 'pickupDate' => $today, 'price' => 90000, 'deposit' => 200000 );
	$quote = doremon_clothing_quote( $input );
	clothing_assert( ! is_wp_error( $quote ) && $quote['quantity'] === 1 && $quote['return_date'] === doremon_clothing_add_days( $today, 3 ), 'Normal quote, quantity forced to one' );
	foreach ( array( array( 'size' => 'S' ), array( 'size' => 'BAD' ), array( 'pickupDate' => '2020-01-01' ), array( 'rentalDays' => 0 ), array( 'rentalDays' => -1 ), array( 'rentalDays' => 1.5 ) ) as $invalid ) { clothing_assert( is_wp_error( doremon_clothing_quote( array_merge( $input, $invalid ) ) ), 'Invalid choice rejected' ); }
	$response = clothing_ajax_test( array( $input ) );
	clothing_assert( $response['success'] && $response['data']['has_clothing'], 'Existing checkout accepts rental' );
	$history = doremon_clothing_history(); clothing_assert( count( $history ) === 1, 'Owner history' );
	$order_id = $history[0]['order_id'];
	clothing_assert( (int) get_post_meta( $order_id, '_doremon_order_total', true ) === 290000, 'Total includes deposit' );
	clothing_assert( (int) get_post_meta( $order_id, '_doremon_order_rental_total', true ) === 90000, 'Rental revenue excludes deposit' );
	clothing_assert( (int) get_post_meta( $order_id, '_doremon_order_deposit_total', true ) === 200000, 'Deposit separate' );
	clothing_assert( is_wp_error( doremon_clothing_quote( array_merge( $input, array( 'pickupDate' => doremon_clothing_add_days( $today, 1 ) ) ) ) ), 'Overlap denied' );
	clothing_assert( ! is_wp_error( doremon_clothing_quote( array_merge( $input, array( 'pickupDate' => doremon_clothing_add_days( $today, 4 ) ) ) ) ), 'Next interval after turnaround allowed' );
	clothing_assert( ! is_wp_error( doremon_clothing_quote( array_merge( $input, array( 'size' => 'L' ) ) ) ), 'Different size remains available' );
	$bad = array_merge( $input, array( 'size' => 'L', 'price' => 1 ) ); clothing_assert( ! clothing_ajax_test( array( $bad ) )['success'], 'Price tamper denied' );
	$bad['price'] = 90000; $bad['deposit'] = 0; clothing_assert( ! clothing_ajax_test( array( $bad ) )['success'], 'Deposit tamper denied' );
	$dup = array_merge( $input, array( 'size' => 'L' ) ); clothing_assert( ! clothing_ajax_test( array( $dup, $dup ) )['success'], 'Duplicate cart line denied' );
	// A second database connection cannot acquire a held stock lock.
	$other_db = new wpdb( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
	$lock_name = 'doremon_' . md5( DB_NAME . ':' . $wpdb->prefix . ':stock:' . $id );
	$lock_context = new Doremon_Clothing_Transaction( array( 'stock:' . $id ) );
	clothing_assert( '0' === (string) $other_db->get_var( $other_db->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_name ) ), 'Concurrent stock lock denied' );
	$lock_context->commit();
	clothing_assert( '1' === (string) $other_db->get_var( $other_db->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_name ) ), 'Stock lock released after commit' );
	$other_db->get_var( $other_db->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) ); $other_db->close();
	// Simulate storage failure after checkout has inserted an order.
	$count_before = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='doremon_rental_order'" );
	$fail_deposit = function( $check, $object_id, $meta_key ) { return '_doremon_order_deposit_total' === $meta_key ? false : $check; };
	add_filter( 'update_post_metadata', $fail_deposit, 10, 3 );
	try { $failed = clothing_ajax_test( array( $dup ) ); }
	finally { remove_filter( 'update_post_metadata', $fail_deposit, 10 ); }
	clothing_assert( ! $failed['success'], 'Partial storage failure rejected' );
	clothing_assert( $count_before === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='doremon_rental_order'" ), 'Partial order rolled back' );
	clothing_assert( 2 === doremon_clothing_remaining( $config, 'L', $today, doremon_clothing_add_days( $today, 3 ) ), 'Failed order does not reserve inventory' );
	$renew = array( 'postId' => $id, 'quantity' => 1, 'renewOrder' => $order_id, 'renewIndex' => 0, 'renewFrom' => $quote['return_date'], 'rentalDays' => 3, 'price' => 90000, 'deposit' => 0 );
	clothing_assert( ! is_wp_error( doremon_clothing_quote( $renew ) ), 'Owner renewal quote' );
	wp_set_current_user( $admin );
	clothing_assert( is_wp_error( doremon_clothing_quote( $renew ) ), 'Other account cannot renew even admin' );
	clothing_assert( count( doremon_clothing_history() ) === 0, 'Other account history isolated' );
	wp_set_current_user( $user );
	$future = array_merge( $input, array( 'pickupDate' => doremon_clothing_add_days( $today, 5 ) ) );
	clothing_assert( clothing_ajax_test( array( $future ) )['success'], 'Future rental allowed' );
	clothing_assert( is_wp_error( doremon_clothing_quote( $renew ) ), 'Renewal cannot take future booking' );
	$future_order = doremon_clothing_history()[0]['order_id'];
	update_post_meta( $future_order, '_doremon_payment_status', 'Chưa thanh toán' );
	clothing_assert( clothing_ajax_test( array( $renew ) )['success'], 'Renew through existing checkout' );
	$source = doremon_clothing_owned_item( $order_id, 0, $user );
	clothing_assert( $source['return_date'] === doremon_clothing_add_days( $today, 6 ) && $source['rental_days'] === 6, 'Source rental extended' );
	clothing_assert( $source['rental_price_total'] === 180000 && $source['deposit'] === 200000 && count( $source['extensions'] ) === 1, 'Extension payment linked, no extra deposit' );
	clothing_assert( is_wp_error( doremon_clothing_quote( $renew ) ), 'Stale renewal replay denied' );
	clothing_assert( is_wp_error( doremon_clothing_confirm( $order_id, 0, 'return' ) ), 'Subscriber cannot confirm return' );
	$status_item = $source;
	clothing_assert( 'waiting' === doremon_clothing_status( $status_item, '2020-01-01' ), 'Waiting state' );
	clothing_assert( 'active' === doremon_clothing_status( $status_item, $today ), 'Active state' );
	clothing_assert( 'due' === doremon_clothing_status( $status_item, doremon_clothing_add_days( $today, 5 ) ), 'Due soon state' );
	clothing_assert( 'overdue' === doremon_clothing_status( $status_item, doremon_clothing_add_days( $today, 7 ) ), 'Overdue state' );
	$overdue = $source; $overdue['pickup_date'] = '2020-01-01'; $overdue['return_date'] = '2020-01-04';
	doremon_clothing_save_items( $order_id, array( $overdue ) );
	clothing_assert( is_wp_error( doremon_clothing_quote( array_merge( $input, array( 'pickupDate' => doremon_clothing_add_days( $today, 30 ) ) ) ) ), 'Overdue unreturned unit blocks future inventory' );
	doremon_clothing_save_items( $order_id, array( $source ) );
	wp_set_current_user( $admin );
	clothing_assert( is_wp_error( doremon_clothing_confirm( $order_id, 0, 'refund' ) ), 'Refund cannot precede return' );
	clothing_assert( true === doremon_clothing_confirm( $order_id, 0, 'return' ), 'Admin confirms return' );
	clothing_assert( true === doremon_clothing_confirm( $order_id, 0, 'refund' ), 'Admin records refund' );
	wp_set_current_user( $user ); $source = doremon_clothing_owned_item( $order_id, 0, $user );
	clothing_assert( 'returned' === doremon_clothing_status( $source ) && $source['deposit_refunded_at'] > 0, 'Actual return and refund recorded' );
	clothing_assert( ! is_wp_error( doremon_clothing_quote( array_merge( $input, array( 'pickupDate' => doremon_clothing_add_days( $today, 1 ) ) ) ) ), 'Inventory released after actual return plus turnaround' );
	ob_start(); get_template_part( 'template-parts/account-clothing' ); $html = ob_get_clean();
	clothing_assert( strpos( $html, 'Đã hoàn cọc' ) !== false && strpos( $html, 'Gia hạn #' ) !== false, 'Account renders refund and extension history' );
	clothing_assert( strpos( $html, 'class="clothing-history-top"' ) !== false && strpos( $html, 'class="clothing-rental-calendar"' ) !== false, 'Account separates product identity and calendar' );
	$modern_count = count( doremon_clothing_history() );
	$legacy_order = wp_insert_post( array( 'post_type' => 'doremon_rental_order', 'post_status' => 'publish', 'post_title' => 'Legacy account fixture' ) );
	update_post_meta( $legacy_order, '_doremon_customer_user_id', $user );
	update_post_meta( $legacy_order, '_doremon_payment_status', 'Đã thanh toán' );
	update_post_meta( $legacy_order, '_doremon_order_items', array( array( 'type' => 'doremon_clothing', 'post_id' => $id, 'name' => 'Legacy garment', 'price' => 50000, 'quantity' => 1 ) ) );
	clothing_assert( count( doremon_clothing_history() ) === $modern_count, 'Undated legacy clothing hidden from account' );
	clothing_assert( get_post_meta( $legacy_order, '_doremon_order_items', true )[0]['name'] === 'Legacy garment', 'Legacy record remains intact in Admin' );
	wp_set_current_user( 0 ); clothing_assert( ! clothing_ajax_test( array( $input ) )['success'], 'Guest must login for clothing tracking' );
	$message = "PASS: real checkout, sizes, dates, deposits, stock overlaps, turnaround, renewal conflicts, ownership, statuses, admin return/refund. Fixtures rolled back.\n";
} catch ( Throwable $error ) { $message = 'FAIL: ' . $error->getMessage() . ' at ' . $error->getLine() . "\n"; }
finally { $wpdb->query( 'ROLLBACK' ); wp_cache_flush(); }
echo $message; exit( strpos( $message, 'PASS:' ) === 0 ? 0 : 1 );
