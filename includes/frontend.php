<?php
namespace SageCattery;

defined( 'ABSPATH' ) || exit;

function is_storefront() {
	$s = settings();
	return ! empty( $s['enabled'] ) && ! is_feed() && ! is_embed() && ( is_front_page() || ( is_page() && isset( $s['nav_pages'][ get_queried_object_id() ] ) ) );
}

function template( $path ) {
	return is_storefront() ? dirname( __DIR__ ) . '/templates/storefront.php' : $path;
}
add_filter( 'template_include', __NAMESPACE__ . '\\template', 99 );

function frontend_assets() {
	if ( ! is_storefront() ) {
		return;
	}
	wp_enqueue_style( 'sage-cattery', plugins_url( '../assets/storefront.css', __FILE__ ), array(), VERSION );
	wp_enqueue_script( 'sage-cattery', plugins_url( '../assets/storefront.js', __FILE__ ), array(), VERSION, true );
	$s   = settings();
	$css = ':root{';
	foreach ( array( 'primary', 'background', 'text', 'accent' ) as $key ) {
		$css .= '--sage-' . $key . ':' . ( sanitize_hex_color( $s[ $key ] ) ?: defaults()[ $key ] ) . ';';
	}
	$css .= '--sage-border:' . min( 12, max( 0, (int) $s['border'] ) ) . 'px;';
	$css .= '--sage-padding:' . min( 40, max( 0, (int) $s['padding'] ) ) . 'px;}';
	wp_add_inline_style( 'sage-cattery', $css );
	if ( '' !== $s['custom_css'] ) {
		wp_add_inline_style( 'sage-cattery', strip_tags( $s['custom_css'] ) );
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\frontend_assets' );

function published_cats() {
	return get_posts( array( 'post_type' => 'sage_cat', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
}

function family_groups( $cats ) {
	$groups = array();
	foreach ( $cats as $cat ) {
		if ( in_array( cat_meta( $cat->ID, 'role' ), array( 'mother', 'father' ), true ) ) {
			continue;
		}
		$mother = parent_cat( cat_meta( $cat->ID, 'mother' ), 'mother' );
		$father = parent_cat( cat_meta( $cat->ID, 'father' ), 'father' );
		$key    = ( $mother ? $mother->ID : 0 ) . '-' . ( $father ? $father->ID : 0 );
		if ( ! isset( $groups[ $key ] ) ) {
			$groups[ $key ] = array( 'mother' => $mother, 'father' => $father, 'kittens' => array() );
		}
		$groups[ $key ]['kittens'][] = $cat;
	}
	return $groups;
}

function cat_card( $cat, $parent_role = '' ) {
	$id     = $cat->ID;
	$status = cat_meta( $id, 'status' ) ?: 'available';
	$name   = get_the_title( $id );
	$heading_id = wp_unique_id( 'sage-cat-' . $id . '-' );
	$fields = array( 'dob' => 'Date of birth', 'color' => 'Color', 'breed' => 'Breed', 'price' => 'Price' ) + settings()['extra_fields'];
	?>
	<article class="sage-card <?php echo $parent_role ? 'sage-parent' : 'sage-kitten'; ?>" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
		<div class="sage-photo">
			<?php if ( has_post_thumbnail( $id ) ) : ?>
				<?php echo get_the_post_thumbnail( $id, 'large', array( 'alt' => $name, 'loading' => 'lazy' ) ); ?>
			<?php else : ?>
				<div class="sage-photo-placeholder"><span>Portrait coming soon</span></div>
			<?php endif; ?>
			<?php if ( ! $parent_role ) : ?>
				<span class="sage-badge sage-badge-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( statuses()[ $status ] ?? 'Available' ); ?></span>
			<?php endif; ?>
		</div>
		<div class="sage-card-body">
			<?php if ( $parent_role ) : ?><p class="sage-eyebrow"><?php echo esc_html( $parent_role ); ?></p><?php endif; ?>
			<h3 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $name ); ?></h3>
			<?php if ( $cat->post_content ) : ?><div class="sage-description"><?php echo wpautop( esc_html( wp_strip_all_tags( strip_shortcodes( $cat->post_content ) ) ) ); ?></div><?php endif; ?>
			<dl class="sage-stats">
				<?php
				foreach ( $fields as $key => $label ) :
					$value = cat_meta( $id, $key );
					if ( '' === $value || ( $parent_role && in_array( $key, array( 'dob', 'price' ), true ) ) ) {
						continue;
					}
					if ( 'dob' === $key ) {
						$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
						$value = $date ? wp_date( get_option( 'date_format' ), $date->getTimestamp(), new \DateTimeZone( 'UTC' ) ) : $value;
					}
					?>
					<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
				<?php endforeach; ?>
				<?php
				$details = get_post_meta( $id, '_sage:detail-pairs', true );
				foreach ( is_array( $details ) ? $details : array() as $detail ) :
					?>
					<div><dt><?php echo esc_html( $detail['label'] ); ?></dt><dd><?php echo esc_html( $detail['value'] ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
			<?php if ( ! $parent_role ) : ?>
				<a class="sage-button sage-button-outline sage-inquire" href="#inquiry" data-cat-id="<?php echo esc_attr( $id ); ?>" aria-label="<?php echo esc_attr( 'Send an inquiry about ' . $name ); ?>">Inquire <span aria-hidden="true">&nearr;</span></a>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

function inquiry_form( $cats ) {
	?>
	<section id="inquiry" class="sage-inquiry sage-shell" aria-labelledby="inquiry-title">
		<button class="sage-close" type="button" aria-label="Close inquiry form" hidden>&times;</button>
		<p class="sage-eyebrow">A little hello</p>
		<h2 id="inquiry-title">Let's talk about your new companion.</h2>
		<p>Tell us a little about yourself. We look forward to hearing from you.</p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="sage_inquiry">
			<?php wp_nonce_field( 'sage_inquiry', 'sage_nonce', false ); ?>
			<label for="sage-cat">Subject</label>
			<select id="sage-cat" name="cat_id" required>
				<option value="">Choose a cat</option>
				<?php foreach ( $cats as $cat ) : ?>
					<option value="<?php echo esc_attr( $cat->ID ); ?>"><?php echo esc_html( 'Inquiry: ' . get_the_title( $cat ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<label for="sage-name">Your name</label>
			<input type="text" id="sage-name" name="sender_name" autocomplete="name" maxlength="120" required>
			<label for="sage-email">Email address</label>
			<input type="email" id="sage-email" name="sender_email" autocomplete="email" maxlength="254" required>
			<label for="sage-message">Message</label>
			<textarea id="sage-message" name="message" rows="5" maxlength="5000" required></textarea>
			<div class="sage-trap" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<label class="sage-consent"><input type="checkbox" name="consent" value="1" required><span>I agree that my name, email, and message will be stored and used to respond to my inquiry.<?php if ( get_privacy_policy_url() ) : ?> <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy policy</a>.<?php endif; ?></span></label>
			<button class="sage-button" type="submit">Send inquiry <span aria-hidden="true">&nearr;</span></button>
		</form>
	</section>
	<?php
}

function inquiry_error( $message, $code = 400 ) {
	wp_die( esc_html( $message ), 'Inquiry could not be sent', array( 'response' => $code, 'back_link' => true ) );
}

function submit_inquiry() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		inquiry_error( 'Please use the inquiry form.', 405 );
	}
	foreach ( array( 'sage_nonce', 'cat_id', 'sender_name', 'sender_email', 'message', 'consent', 'website' ) as $key ) {
		if ( isset( $_POST[ $key ] ) && ! is_string( $_POST[ $key ] ) ) {
			inquiry_error( 'Please check the form fields and try again.' );
		}
	}
	$data = wp_unslash( $_POST );
	if ( empty( $data['sage_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $data['sage_nonce'] ), 'sage_inquiry' ) ) {
		inquiry_error( 'Your form has expired. Reload the cattery home page and try again.', 403 );
	}
	if ( ! empty( $data['website'] ) ) {
		inquiry_error( 'The spam prevention field must be empty.' );
	}
	$id      = absint( $data['cat_id'] ?? 0 );
	$cat     = $id ? get_post( $id ) : null;
	$name    = sanitize_text_field( $data['sender_name'] ?? '' );
	$email   = sanitize_email( $data['sender_email'] ?? '' );
	$message = sanitize_textarea_field( $data['message'] ?? '' );
	if ( ! $cat || 'sage_cat' !== $cat->post_type || 'publish' !== $cat->post_status ) {
		inquiry_error( 'This cat is no longer listed. Please reload the home page and choose a listed cat.' );
	}
	if ( ! $name || mb_strlen( $name ) > 120 || ! is_email( $email ) || strlen( $email ) > 254 || ! $message || mb_strlen( $message ) > 5000 || '1' !== ( $data['consent'] ?? '' ) ) {
		inquiry_error( 'Enter your name, a valid email address, a message (up to 5,000 characters), and your consent.' );
	}
	$rate_key = 'sage_rate_' . hash_hmac( 'sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', wp_salt( 'nonce' ) );
	if ( get_transient( $rate_key ) ) {
		inquiry_error( 'Please wait one minute before sending another inquiry.', 429 );
	}
	set_transient( $rate_key, 1, MINUTE_IN_SECONDS );
	$subject = 'Inquiry: ' . sanitize_text_field( get_the_title( $id ) );
	$inquiry = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'sage_inquiry',
				'post_status'  => 'private',
				'post_title'   => $subject,
				'post_content' => $message,
				'meta_input'   => array(
					'_sage_name'     => $name,
					'_sage_email'    => $email,
					'_sage_cat_id'   => $id,
					'_sage_notified' => 'no',
				),
			)
		),
		true
	);
	if ( is_wp_error( $inquiry ) || ! $inquiry ) {
		delete_transient( $rate_key );
		inquiry_error( 'We could not save your inquiry. Please try again later.', 500 );
	}
	$body = "From: $name <$email>\nSubject: $subject\n\n$message\n\nView and reply: " . admin_url( 'post.php?post=' . $inquiry . '&action=edit' );
	$sent = wp_mail( settings()['email'], $subject, $body, array( 'Reply-To: ' . $email ) );
	update_post_meta( $inquiry, '_sage_notified', $sent ? 'yes' : 'no' );
	wp_safe_redirect( add_query_arg( 'cattery_inquiry', 'received', home_url( '/' ) ) . '#inquiry-result', 303 );
	exit;
}
add_action( 'admin_post_sage_inquiry', __NAMESPACE__ . '\\submit_inquiry' );
add_action( 'admin_post_nopriv_sage_inquiry', __NAMESPACE__ . '\\submit_inquiry' );
