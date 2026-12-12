<?php
/**
 * Run only against a disposable WordPress installation:
 * SAGE_TEST_ALLOW_WRITE=1 WP_ROOT=/path/to/wordpress WP_BASE_URL=http://127.0.0.1:8765 php tests/integration.php
 */

if ( '1' !== getenv( 'SAGE_TEST_ALLOW_WRITE' ) || ! getenv( 'WP_ROOT' ) ) {
	fwrite( STDERR, "Set SAGE_TEST_ALLOW_WRITE=1 and WP_ROOT to a disposable WordPress installation with Sage Cattery active.\n" );
	exit( 1 );
}
require rtrim( getenv( 'WP_ROOT' ), '/' ) . '/wp-load.php';

use function SageCattery\cat_meta;
use function SageCattery\settings;

if ( ! post_type_exists( 'sage_cat' ) ) {
	throw new RuntimeException( 'Activate Sage Cattery before running these tests.' );
}

$created = array();
$old     = get_option( SageCattery\OPTION );
$post    = $_POST;
$user    = get_current_user_id();
$admin   = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
wp_set_current_user( $admin->ID );
$checks = 0;

function expect( $condition, $message ) {
	global $checks;
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	++$checks;
}

function fixture( $type, $title, $meta = array(), $status = 'publish' ) {
	global $created;
	$id = wp_insert_post( array( 'post_type' => $type, 'post_title' => $title, 'post_status' => $status, 'meta_input' => $meta ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$created[] = $id;
	return $id;
}

function save_profile( $id, $overrides = array() ) {
	$_POST = array(
		'sage_cat_nonce' => wp_create_nonce( 'sage_cat_save' ),
		'sage' => array_merge( array( 'role' => 'kitten', 'status' => 'available', 'dob' => '2026-04-12', 'mother' => 0, 'father' => 0, 'color' => 'Silver', 'breed' => 'British Shorthair', 'price' => '$2,000', 'eye-color' => 'Green' ), $overrides ),
	);
	SageCattery\save_cat( $id );
}

function request( $path, $fields = null, $cookies = '' ) {
	$curl = curl_init( rtrim( getenv( 'WP_BASE_URL' ), '/' ) . $path );
	curl_setopt_array( $curl, array( CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 20, CURLOPT_COOKIE => $cookies ) );
	if ( null !== $fields ) {
		curl_setopt_array( $curl, array( CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query( $fields ) ) );
	}
	$response = curl_exec( $curl );
	if ( false === $response ) {
		throw new RuntimeException( curl_error( $curl ) );
	}
	return array( curl_getinfo( $curl, CURLINFO_HTTP_CODE ), substr( $response, curl_getinfo( $curl, CURLINFO_HEADER_SIZE ) ), substr( $response, 0, curl_getinfo( $curl, CURLINFO_HEADER_SIZE ) ) );
}

$rate_key = 'sage_rate_' . hash_hmac( 'sha256', '127.0.0.1', wp_salt( 'nonce' ) );
$session_token = '';
try {
	$options                 = settings();
	$options['extra_fields'] = "Eye color\nBreed\n<b>Registration</b>";
	$options['border']       = 99;
	$options['padding']      = -5;
	$options['nav_enabled']  = array();
	$options['custom_css']   = ".sage-card { color: red; }\n</style><script>alert(1)</script>";
	$clean                   = SageCattery\sanitize_settings( $options );
	expect( 12 === $clean['border'] && 0 === $clean['padding'], 'Image spacing must be bounded.' );
	expect( array( 'eye-color' => 'Eye color', 'registration' => 'Registration' ) === $clean['extra_fields'], 'Custom field labels must be sanitized and reserved keys excluded.' );
	expect( str_contains( $clean['custom_css'], '.sage-card { color: red; }' ) && ! str_contains( $clean['custom_css'], '<' ), 'Custom CSS must retain rules without allowing HTML tags.' );
	$options['custom_css'] = ".sage-card { color: red; }\n.sage-card::before { content: \"Cat's paw\"; }";
	$options['extra_fields'] = "Eye color";
	$options['enabled']      = 1;
	$options['name']         = 'Willow & Fern Test Cattery';
	$clean                   = SageCattery\sanitize_settings( $options );
	update_option( SageCattery\OPTION, $clean );
	expect( current_theme_supports( 'post-thumbnails', 'sage_cat' ), 'Cat portraits must be supported independently of the theme.' );

	$mother  = fixture( 'sage_cat', 'Test Mom <b>Willow</b>', array( '_sage_role' => 'mother' ) );
	$father  = fixture( 'sage_cat', 'Test Dad Jasper', array( '_sage_role' => 'father' ) );
	$kitten  = fixture( 'sage_cat', 'Test Luna' );
	$sibling = fixture( 'sage_cat', 'Test Milo' );
	$draft   = fixture( 'sage_cat', 'Test Secret Kitten', array( '_sage_role' => 'kitten' ), 'draft' );
	save_profile( $kitten, array( 'mother' => $mother, 'father' => $father, 'status' => 'sold' ) );
	save_profile( $sibling, array( 'mother' => $mother, 'father' => $father, 'status' => 'pending' ) );
	expect( 'sold' === cat_meta( $kitten, 'status' ), 'A kitten status must save.' );
	expect( 'Green' === cat_meta( $kitten, 'eye-color' ), 'Custom fields must save on a cat.' );
	foreach ( array( $mother => 'mother', $father => 'father' ) as $parent_id => $role ) {
		save_profile( $parent_id, array( 'role' => $role, 'status' => 'available', 'dob' => 'invalid', 'price' => '$2,000' ) );
		expect( 'unavailable' === cat_meta( $parent_id, 'status' ) && '' === cat_meta( $parent_id, 'dob' ) && '' === cat_meta( $parent_id, 'price' ), 'Parents must save as unavailable without a date of birth or price.' );
		expect( 'Silver' === cat_meta( $parent_id, 'color' ), 'Parent profiles must save other fields.' );
	}
	unset( $_POST['sage']['status'], $_POST['sage']['dob'], $_POST['sage']['price'] );
	SageCattery\save_cat( $father );
	expect( 'unavailable' === cat_meta( $father, 'status' ), 'Parents must save when the disabled status and fields are omitted.' );
	save_profile( $sibling, array( 'role' => 'father' ) );
	expect( 'unavailable' === cat_meta( $sibling, 'status' ) && '' === cat_meta( $sibling, 'dob' ) && '' === cat_meta( $sibling, 'price' ), 'Changing a kitten to a parent must clear its date of birth and price.' );
	save_profile( $sibling, array( 'mother' => $mother, 'father' => $father, 'status' => 'pending' ) );
	expect( 'pending' === cat_meta( $sibling, 'status' ) && '2026-04-12' === cat_meta( $sibling, 'dob' ) && '$2,000' === cat_meta( $sibling, 'price' ), 'Kittens must retain their normal profile fields.' );
	save_profile( $kitten, array( 'mother' => $mother, 'father' => $father, 'status' => 'sold' ) );
	$_POST['sage_details_present'] = '1';
	$_POST['sage_details'] = array( 'label' => array( 'Toe count', 'Paw type', '' ), 'value' => array( '24', 'Polydactyl', '' ) );
	SageCattery\save_cat( $kitten );
	expect( array( array( 'label' => 'Toe count', 'value' => '24' ), array( 'label' => 'Paw type', 'value' => 'Polydactyl' ) ) === get_post_meta( $kitten, '_sage:detail-pairs', true ), 'Per-cat details must save and ignore empty rows.' );
	$_POST['sage_details'] = array( 'label' => array( 'Toe count' ), 'value' => array( '' ) );
	$_POST['sage']['status'] = 'available';
	SageCattery\save_cat( $kitten );
	expect( 'sold' === cat_meta( $kitten, 'status' ) && 2 === count( get_post_meta( $kitten, '_sage:detail-pairs', true ) ), 'Incomplete details must not partially overwrite the profile.' );
	expect( '' === get_post_meta( $sibling, '_sage:detail-pairs', true ), 'Individual details must not be shared with other cats.' );
	save_profile( $kitten, array( 'dob' => '2026-02-31' ) );
	expect( '2026-04-12' === cat_meta( $kitten, 'dob' ) && 'sold' === cat_meta( $kitten, 'status' ), 'Invalid dates must not partially overwrite the profile.' );
	save_profile( $kitten, array( 'mother' => $father ) );
	expect( (int) cat_meta( $kitten, 'mother' ) === $mother, 'A father cannot be saved as a mother.' );
	$_POST['sage_cat_nonce'] = 'invalid';
	$_POST['sage']['status'] = 'available';
	SageCattery\save_cat( $kitten );
	expect( 'sold' === cat_meta( $kitten, 'status' ), 'Profile updates require a valid nonce.' );

	$upload = wp_upload_bits( 'sage-test-portrait.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0u8AAAAASUVORK5CYII=' ) );
	expect( ! $upload['error'], 'The portrait fixture must upload.' );
	$image = wp_insert_attachment( array( 'post_title' => 'Sage test portrait', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), $upload['file'] );
	$created[] = $image;
	set_post_thumbnail( $kitten, $image );
	update_post_meta( $kitten, '_sage_color', '<script>alert(1)</script>' );
	ob_start();
	SageCattery\cat_card( get_post( $kitten ) );
	$card = ob_get_clean();
	expect( str_contains( $card, 'sage-badge-sold' ) && str_contains( $card, '<img' ), 'A sold kitten must retain its photo and show an overlay.' );
	expect( str_contains( $card, 'sage-inquire' ), 'A kitten must retain its inquiry button.' );
	expect( str_contains( $card, 'Eye color' ) && str_contains( $card, 'Green' ), 'Extra fields must render.' );
	expect( str_contains( $card, 'Toe count' ) && str_contains( $card, '24' ) && str_contains( $card, 'Polydactyl' ), 'Per-cat details must render on the profile.' );
	expect( ! str_contains( $card, '<script>' ) && str_contains( $card, '&lt;script&gt;' ), 'Public profile values must be escaped.' );
	update_post_meta( $mother, '_sage_dob', '2020-01-01' );
	update_post_meta( $mother, '_sage_price', '$1,000' );
	ob_start();
	SageCattery\cat_card( get_post( $mother ), 'Mother' );
	$parent_card = ob_get_clean();
	expect( ! str_contains( $parent_card, 'Date of birth' ) && ! str_contains( $parent_card, '$1,000' ), 'Legacy parent dates of birth and prices must not appear on their cards.' );
	expect( ! str_contains( $parent_card, 'sage-inquire' ), 'A parent must not have an inquiry button.' );
	$cats   = array_map( 'get_post', array( $mother, $father, $kitten, $sibling ) );
	$groups = SageCattery\family_groups( $cats );
	expect( 1 === count( $groups ) && 2 === count( reset( $groups )['kittens'] ), 'Siblings must share their parent family group.' );
	wp_update_post( array( 'ID' => $mother, 'post_status' => 'draft' ) );
	$groups = SageCattery\family_groups( $cats );
	expect( null === reset( $groups )['mother'], 'An unpublished parent must not leak into a family tree.' );
	wp_update_post( array( 'ID' => $mother, 'post_status' => 'publish' ) );
	$published_ids = wp_list_pluck( SageCattery\published_cats(), 'ID' );
	expect( ! in_array( $draft, $published_ids, true ), 'Draft kittens must remain private.' );

	$page = fixture( 'page', 'Test Cattery About' );
	$options = settings();
	$options['nav_enabled'] = array( $page );
	$options['nav_labels']  = array( $page => 'Our Story' );
	update_option( SageCattery\OPTION, SageCattery\sanitize_settings( $options ) );
	expect( 'Our Story' === settings()['nav_pages'][ $page ], 'Additional pages must have custom navigation titles.' );
	expect( ! user_can( 0, 'edit_post', $kitten ) && ! user_can( 0, 'edit_post', $draft ), 'Anonymous visitors cannot manage cats.' );
	$subscriber = wp_insert_user( array( 'user_login' => 'sage_test_' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password( 32 ), 'role' => 'subscriber' ) );
	expect( ! is_wp_error( $subscriber ), 'The permission fixture must be created.' );
	expect( ! user_can( $subscriber, 'edit_posts', 'sage_inquiry' ) && ! user_can( $subscriber, 'edit_post', $kitten ), 'Subscribers cannot manage cattery data.' );

	if ( getenv( 'WP_BASE_URL' ) ) {
		list( $status, $html ) = request( '/' );
		expect( 200 === $status && str_contains( $html, 'Willow &amp; Fern Test Cattery' ), 'The plugin must take over the front page.' );
		expect( str_contains( $html, '.sage-card { color: red; }' ) && str_contains( $html, "Cat's paw" ), 'Custom CSS must appear on the storefront with quotes intact.' );
		expect( str_contains( $html, 'sage-badge-pending' ) && str_contains( $html, 'sage-badge-sold' ), 'Sold and pending kittens must both stay visible.' );
		expect( ! str_contains( $html, 'Test Secret Kitten' ), 'The HTML must not expose draft cats.' );
		expect( str_contains( $html, 'Their kittens' ) && str_contains( $html, 'Test Dad Jasper' ), 'The page must render parents and their offspring.' );
		$document = new DOMDocument();
		@$document->loadHTML( $html );
		$xpath = new DOMXPath( $document );
		$nonce = $xpath->evaluate( 'string(//input[@name="sage_nonce"]/@value)' );
		expect( '' !== $nonce, 'The public inquiry form must have a nonce.' );
		$ids = array();
		foreach ( $xpath->query( '//*[@id]' ) as $element ) {
			$ids[] = $element->getAttribute( 'id' );
		}
		expect( count( $ids ) === count( array_unique( $ids ) ), 'Rendered elements must have unique IDs.' );
		list( $status, $html ) = request( '/?page_id=' . $page );
		expect( 200 === $status && str_contains( $html, 'sage-page-content' ) && str_contains( $html, 'Our Story' ), 'Linked pages must share the cattery layout.' );
		$session_token = WP_Session_Tokens::get_instance( $admin->ID )->create( time() + HOUR_IN_SECONDS );
		$cookies = AUTH_COOKIE . '=' . wp_generate_auth_cookie( $admin->ID, time() + HOUR_IN_SECONDS, 'auth', $session_token ) . '; ' . LOGGED_IN_COOKIE . '=' . wp_generate_auth_cookie( $admin->ID, time() + HOUR_IN_SECONDS, 'logged_in', $session_token );
		list( $status, $html ) = request( '/wp-admin/edit.php?post_type=sage_cat&page=sage-settings', null, $cookies );
		expect( 200 === $status && str_contains( $html, 'Cattery Appearance &amp; Settings' ) && str_contains( $html, 'data-sage-media' ), 'Administrators must be able to configure images and appearance.' );

		$fields = array( 'action' => 'sage_inquiry', 'sage_nonce' => $nonce, 'cat_id' => $kitten, 'sender_name' => "Test O'Visitor", 'sender_email' => 'visitor@example.test', 'message' => "Please tell me about Luna. My note: C:\\cats\\Luna.", 'consent' => '1', 'website' => '' );
		delete_transient( $rate_key );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'sage_nonce' => 'bad' ) ) );
		expect( 403 === $status, 'Inquiry submission must reject an invalid nonce.' );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'cat_id' => $draft ) ) );
		expect( 400 === $status, 'Inquiry submission must reject an unpublished cat.' );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'consent' => '' ) ) );
		expect( 400 === $status, 'Inquiry submission must require consent.' );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'sender_email' => array( 'bad' ) ) ) );
		expect( 400 === $status, 'Malformed field arrays must be rejected without a fatal error.' );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'message' => str_repeat( 'a', 5001 ) ) ) );
		expect( 400 === $status, 'Messages longer than 5,000 characters must be rejected.' );
		list( $status ) = request( '/wp-admin/admin-post.php', array_merge( $fields, array( 'website' => 'spam.example.test' ) ) );
		expect( 400 === $status, 'The honeypot must reject automated submissions.' );
		list( $status, , $headers ) = request( '/wp-admin/admin-post.php', $fields + array( 'subject' => 'Forged subject' ) );
		expect( 303 === $status && str_contains( $headers, 'cattery_inquiry=received' ), 'A valid inquiry must redirect to a receipt.' );
		$inquiries = get_posts( array( 'post_type' => 'sage_inquiry', 'post_status' => 'private', 'meta_key' => '_sage_cat_id', 'meta_value' => $kitten, 'numberposts' => -1 ) );
		foreach ( $inquiries as $inquiry ) {
			$created[] = $inquiry->ID;
		}
		expect( 1 === count( $inquiries ), 'One private inquiry must be stored.' );
		$inquiry = $inquiries[0];
		expect( 'Inquiry: Test Luna' === $inquiry->post_title && 'visitor@example.test' === get_post_meta( $inquiry->ID, '_sage_email', true ), 'The inbox must retain the selected cat subject and reply address.' );
		expect( $fields['message'] === $inquiry->post_content && $fields['sender_name'] === get_post_meta( $inquiry->ID, '_sage_name', true ), 'Messages and names must preserve apostrophes and backslashes.' );
		expect( ! user_can( $subscriber, 'read_post', $inquiry->ID ) && ! user_can( $subscriber, 'edit_post', $inquiry->ID ), 'A subscriber must not access the private inquiry.' );
		ob_start();
		SageCattery\inquiry_details( $inquiry );
		$details = ob_get_clean();
		expect( str_contains( $details, 'mailto:visitor@example.test' ), 'The inbox must provide an email reply link.' );
		if ( 'no' === get_post_meta( $inquiry->ID, '_sage_notified', true ) ) {
			expect( str_contains( $details, 'Failed.' ), 'Mail failure must be visible while the message remains stored.' );
		}
		list( $status ) = request( '/wp-admin/admin-post.php', $fields );
		expect( 429 === $status, 'Repeated inquiries must be rate limited.' );
		$options = settings();
		$options['enabled'] = 0;
		update_option( SageCattery\OPTION, $options );
		list( , $html ) = request( '/' );
		expect( ! str_contains( $html, 'sage-hero' ), 'Disabling takeover must restore the theme.' );
	}
	echo "Passed $checks integration checks.\n";
} finally {
	foreach ( array_reverse( $created ) as $id ) {
		if ( 'attachment' === get_post_type( $id ) ) {
			wp_delete_attachment( $id, true );
		} else {
			wp_delete_post( $id, true );
		}
	}
	if ( ! empty( $subscriber ) && ! is_wp_error( $subscriber ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $subscriber );
	}
	if ( $session_token ) {
		WP_Session_Tokens::get_instance( $admin->ID )->destroy( $session_token );
	}
	update_option( SageCattery\OPTION, $old );
	delete_transient( $rate_key );
	delete_transient( 'sage_error_' . $admin->ID );
	wp_set_current_user( $user );
	$_POST = $post;
}
