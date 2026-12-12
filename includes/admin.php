<?php
namespace SageCattery;

defined( 'ABSPATH' ) || exit;

function admin_menu() {
	add_submenu_page( 'edit.php?post_type=sage_cat', 'Cattery Settings', 'Appearance & Settings', 'manage_options', 'sage-settings', __NAMESPACE__ . '\\settings_page' );
}
add_action( 'admin_menu', __NAMESPACE__ . '\\admin_menu' );

function register_settings() {
	register_setting( 'sage_cattery', OPTION, array( 'sanitize_callback' => __NAMESPACE__ . '\\sanitize_settings' ) );
}
add_action( 'admin_init', __NAMESPACE__ . '\\register_settings' );

function sanitize_settings( $input ) {
	$old = settings();
	if ( ! is_array( $input ) ) {
		add_settings_error( OPTION, 'invalid', 'Settings could not be saved. Please try again.' );
		return $old;
	}
	$out            = $old;
	$out['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
	foreach ( array( 'name', 'tagline', 'intro' ) as $key ) {
		$out[ $key ] = sanitize_text_field( $input[ $key ] ?? '' );
	}
	if ( isset( $input['custom_css'] ) ) {
		if ( is_string( $input['custom_css'] ) ) {
			$out['custom_css'] = strip_tags( $input['custom_css'] );
		} else {
			add_settings_error( OPTION, 'custom_css', 'Custom CSS could not be saved. The previous CSS was kept.' );
		}
	}
	foreach ( array( 'primary', 'background', 'text', 'accent' ) as $key ) {
		$color = sanitize_hex_color( $input[ $key ] ?? '' );
		if ( $color ) {
			$out[ $key ] = $color;
		} else {
			add_settings_error( OPTION, $key, 'Please choose a valid color. The previous color was kept.' );
		}
	}
	foreach ( array( 'logo', 'hero' ) as $key ) {
		$id = absint( $input[ $key ] ?? 0 );
		if ( ! $id || wp_attachment_is_image( $id ) ) {
			$out[ $key ] = $id;
		} else {
			add_settings_error( OPTION, $key, 'Please select an image from the media library.' );
		}
	}
	$out['border']  = min( 12, max( 0, (int) ( $input['border'] ?? 1 ) ) );
	$out['padding'] = min( 40, max( 0, (int) ( $input['padding'] ?? 8 ) ) );
	$email          = sanitize_email( $input['email'] ?? '' );
	if ( is_email( $email ) ) {
		$out['email'] = $email;
	} else {
		add_settings_error( OPTION, 'email', 'Enter a valid notification email address. The previous address was kept.' );
	}
	$out['extra_fields'] = array();
	$labels              = is_array( $input['extra_fields'] ?? '' ) ? $input['extra_fields'] : preg_split( '/\r\n|\r|\n/', $input['extra_fields'] ?? '' );
	foreach ( $labels as $label ) {
		$label = sanitize_text_field( $label );
		$key   = sanitize_title( $label );
		if ( $key && ! in_array( $key, array( 'dob', 'color', 'breed', 'price', 'role', 'status', 'mother', 'father' ), true ) ) {
			$out['extra_fields'][ $key ] = $label;
		}
	}
	$out['nav_pages'] = array();
	foreach ( (array) ( $input['nav_enabled'] ?? array() ) as $id ) {
		$id = absint( $id );
		if ( 'page' === get_post_type( $id ) ) {
			$label = sanitize_text_field( $input['nav_labels'][ $id ] ?? '' );
			$out['nav_pages'][ $id ] = $label ?: get_the_title( $id );
		}
	}
	return $out;
}

function admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( 'sage_cat_page_sage-settings' !== $hook && ! ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && 'sage_cat' === $screen->post_type ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'sage-admin', plugins_url( '../assets/admin.js', __FILE__ ), array( 'jquery', 'media-views' ), VERSION, true );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\admin_assets' );

function settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = settings();
	?>
	<div class="wrap">
		<h1>Cattery Appearance &amp; Settings</h1>
		<p>Add your cats under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sage_cat' ) ); ?>">Cattery</a>. Add mothers and fathers first, then select them on each kitten to build the family tree.</p>
		<?php settings_errors(); ?>
		<form action="options.php" method="post">
			<?php settings_fields( 'sage_cattery' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Front page</th><td><label><input type="checkbox" name="<?php echo esc_attr( OPTION ); ?>[enabled]" value="1" <?php checked( $s['enabled'], 1 ); ?>> Replace the WordPress front page with the cattery storefront</label></td></tr>
				<?php foreach ( array( 'name' => 'Cattery name', 'tagline' => 'Headline', 'intro' => 'Introduction', 'email' => 'Inquiry notification email' ) as $key => $label ) : ?>
					<tr><th scope="row"><label for="sage-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input class="large-text" id="sage-<?php echo esc_attr( $key ); ?>" type="<?php echo 'email' === $key ? 'email' : 'text'; ?>" name="<?php echo esc_attr( OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>" required></td></tr>
				<?php endforeach; ?>
				<?php foreach ( array( 'logo' => 'Logo', 'hero' => 'Hero image' ) as $key => $label ) : ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td>
						<div data-sage-media>
							<input type="hidden" name="<?php echo esc_attr( OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>">
							<div data-preview><?php echo wp_get_attachment_image( $s[ $key ], 'thumbnail' ); ?></div>
							<button type="button" class="button" data-choose>Choose / upload image</button>
							<button type="button" class="button" data-remove>Remove</button>
						</div>
					</td></tr>
				<?php endforeach; ?>
				<?php foreach ( array( 'primary' => 'Primary sage green', 'background' => 'Page background', 'text' => 'Text color', 'accent' => 'Complementary background' ) as $key => $label ) : ?>
					<tr><th scope="row"><label for="sage-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input type="color" id="sage-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>"></td></tr>
				<?php endforeach; ?>
				<tr><th scope="row"><label for="sage-border">Image border width (px)</label></th><td><input id="sage-border" type="number" min="0" max="12" name="<?php echo esc_attr( OPTION ); ?>[border]" value="<?php echo esc_attr( $s['border'] ); ?>"></td></tr>
				<tr><th scope="row"><label for="sage-padding">Padding around images (px)</label></th><td><input id="sage-padding" type="number" min="0" max="40" name="<?php echo esc_attr( OPTION ); ?>[padding]" value="<?php echo esc_attr( $s['padding'] ); ?>"></td></tr>
				<tr><th scope="row"><label for="sage-css">Custom CSS</label></th><td><textarea class="large-text code" id="sage-css" rows="8" name="<?php echo esc_attr( OPTION ); ?>[custom_css]"><?php echo esc_textarea( $s['custom_css'] ); ?></textarea><p class="description">Applied after the plugin's styles on the storefront and selected pages. Enter CSS only, without style tags.</p></td></tr>
				<tr><th scope="row"><label for="sage-fields">Shared cat information fields</label></th><td><textarea class="large-text" id="sage-fields" rows="5" name="<?php echo esc_attr( OPTION ); ?>[extra_fields]"><?php echo esc_textarea( implode( "\n", $s['extra_fields'] ) ); ?></textarea><p class="description">One label per line, for example: Eye color, Toe count, Paw type. These appear on every cat editor and on the storefront when filled in. Keep a label unchanged to keep using its existing values. Removing a label hides, but does not delete, its saved values.</p></td></tr>
			</table>
			<h2>Pages &amp; navigation titles</h2>
			<p>Edit page content in <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>">Pages</a>. Publish your About Us and Terms of Sale drafts when ready. Select any additional pages here; they use the storefront layout too. Links appear in the order shown below.</p>
			<table class="widefat striped"><thead><tr><th>Show in menu</th><th>Menu title</th><th>Edit content</th></tr></thead><tbody>
				<?php
				$pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
				foreach ( $pages as $page ) :
					?>
					<tr><td><label><input type="checkbox" name="<?php echo esc_attr( OPTION ); ?>[nav_enabled][]" value="<?php echo esc_attr( $page->ID ); ?>" <?php checked( isset( $s['nav_pages'][ $page->ID ] ) ); ?>> <?php echo esc_html( $page->post_title . ( 'publish' === $page->post_status ? '' : ' (' . $page->post_status . ')' ) ); ?></label></td>
					<td><input aria-label="<?php echo esc_attr( 'Menu title for ' . $page->post_title ); ?>" type="text" name="<?php echo esc_attr( OPTION . '[nav_labels][' . $page->ID . ']' ); ?>" value="<?php echo esc_attr( $s['nav_pages'][ $page->ID ] ?? $page->post_title ); ?>"></td>
					<td><a href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>">Edit page</a></td></tr>
				<?php endforeach; ?>
			</tbody></table>
			<?php submit_button(); ?>
		</form>
		<p>Inquiries are saved privately under Cattery &rarr; Inquiries. Configure your site's email delivery and privacy policy before launch. Delete inquiries permanently from Trash when they are no longer needed. Deactivation restores your theme; it does not delete cats, pages, settings, or inquiries.</p>
	</div>
	<?php
}

function meta_boxes() {
	add_meta_box( 'sage-profile', 'Cat profile & family', __NAMESPACE__ . '\\cat_fields', 'sage_cat', 'normal', 'high' );
	remove_meta_box( 'postimagediv', 'sage_cat', 'side' );
	add_meta_box( 'postimagediv', 'Cat photo', 'post_thumbnail_meta_box', 'sage_cat', 'normal', 'high' );
	add_meta_box( 'sage-contact', 'Contact details', __NAMESPACE__ . '\\inquiry_details', 'sage_inquiry', 'normal', 'high' );
}
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\meta_boxes' );

function cat_fields( $post ) {
	wp_nonce_field( 'sage_cat_save', 'sage_cat_nonce' );
	$fields = array( 'dob' => 'Date of birth', 'color' => 'Color', 'breed' => 'Breed', 'price' => 'Price (include currency)' ) + settings()['extra_fields'];
	$details = get_post_meta( $post->ID, '_sage:detail-pairs', true );
	$details = is_array( $details ) ? $details : array();
	$details[] = array( 'label' => '', 'value' => '' );
	?>
	<p>Use the title for the cat's name, the editor for an optional short bio, and Cat photo to choose or upload their photo. Publish the profile to show it on the storefront. Mothers and fathers are unavailable and have no date of birth or price; saving a parent clears those fields.</p>
	<table class="form-table" role="presentation">
		<?php foreach ( array( 'role' => roles(), 'status' => statuses() ) as $key => $choices ) : ?>
			<tr><th><label for="sage-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( ucfirst( $key ) ); ?></label></th><td><select id="sage-<?php echo esc_attr( $key ); ?>" name="sage[<?php echo esc_attr( $key ); ?>]">
				<?php foreach ( $choices as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( cat_meta( $post->ID, $key ) ?: array_key_first( $choices ), $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select><?php if ( 'status' === $key ) : ?> <span data-sage-parent-status hidden>Parents are unavailable.</span><?php endif; ?></td></tr>
		<?php endforeach; ?>
		<?php foreach ( array( 'mother' => 'Mother', 'father' => 'Father' ) as $key => $label ) : ?>
			<tr><th><label for="sage-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><select id="sage-<?php echo esc_attr( $key ); ?>" name="sage[<?php echo esc_attr( $key ); ?>]"><option value="0">Not specified</option>
				<?php foreach ( get_posts( array( 'post_type' => 'sage_cat', 'numberposts' => -1, 'post_status' => 'publish', 'meta_key' => '_sage_role', 'meta_value' => $key, 'exclude' => array( $post->ID ), 'orderby' => 'title', 'order' => 'ASC' ) ) as $parent ) : ?>
					<option value="<?php echo esc_attr( $parent->ID ); ?>" <?php selected( cat_meta( $post->ID, $key ), $parent->ID ); ?>><?php echo esc_html( $parent->post_title ); ?></option>
				<?php endforeach; ?>
			</select><p class="description">For kittens. Publish parents with the matching role first.</p></td></tr>
		<?php endforeach; ?>
		<?php foreach ( $fields as $key => $label ) : ?>
			<tr<?php echo in_array( $key, array( 'dob', 'price' ), true ) ? ' data-sage-kitten-field' : ''; ?>><th><label for="sage-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input class="regular-text" id="sage-<?php echo esc_attr( $key ); ?>" type="<?php echo 'dob' === $key ? 'date' : 'text'; ?>" name="sage[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( cat_meta( $post->ID, $key ) ); ?>"></td></tr>
		<?php endforeach; ?>
	</table>
	<h3>Information for this cat</h3>
	<p class="description">Add any other details, such as eye color, toe count, or standard/polydactyl. Clear both boxes to remove a detail. Shared fields can be configured in Appearance &amp; Settings.</p>
	<div data-sage-details>
		<input type="hidden" name="sage_details_present" value="1">
		<div data-sage-detail-rows>
			<?php foreach ( $details as $detail ) : ?>
				<p data-sage-detail-row>
					<input type="text" name="sage_details[label][]" aria-label="Information label" placeholder="Label" value="<?php echo esc_attr( $detail['label'] ); ?>">
					<input type="text" name="sage_details[value][]" aria-label="Information value" placeholder="Value" value="<?php echo esc_attr( $detail['value'] ); ?>">
					<button type="button" class="button" data-sage-detail-remove>Remove</button>
				</p>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button" data-sage-detail-add>Add information</button>
	</div>
	<?php
}

function cat_save_error( $message ) {
	set_transient( 'sage_error_' . get_current_user_id(), $message, 60 );
}

function save_cat( $id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( empty( $_POST['sage_cat_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sage_cat_nonce'] ) ), 'sage_cat_save' ) ) {
		return;
	}
	$data = isset( $_POST['sage'] ) && is_array( $_POST['sage'] ) ? wp_unslash( $_POST['sage'] ) : array();
	$role = sanitize_key( $data['role'] ?? '' );
	$is_parent = in_array( $role, array( 'mother', 'father' ), true );
	$status = $is_parent ? 'unavailable' : sanitize_key( $data['status'] ?? '' );
	if ( ! isset( roles()[ $role ], statuses()[ $status ] ) ) {
		cat_save_error( 'Cat profile fields were not saved: choose a valid role and status.' );
		return;
	}
	$dob = $is_parent ? '' : sanitize_text_field( $data['dob'] ?? '' );
	if ( $dob ) {
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $dob );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $dob ) {
			cat_save_error( 'Cat profile fields were not saved: enter a valid date of birth.' );
			return;
		}
	}
	$clean = array( 'role' => $role, 'status' => $status, 'dob' => $dob );
	foreach ( array( 'mother', 'father' ) as $key ) {
		$parent = 'kitten' === $role ? absint( $data[ $key ] ?? 0 ) : 0;
		if ( $parent && ( $parent === $id || ! parent_cat( $parent, $key ) ) ) {
			cat_save_error( 'Cat profile fields were not saved: select a published parent with the correct role.' );
			return;
		}
		$clean[ $key ] = $parent;
	}
	foreach ( array_merge( array( 'color', 'breed', 'price' ), array_keys( settings()['extra_fields'] ) ) as $key ) {
		$clean[ $key ] = $is_parent && 'price' === $key ? '' : sanitize_text_field( $data[ $key ] ?? '' );
	}
	if ( isset( $_POST['sage_details_present'] ) ) {
		$details = isset( $_POST['sage_details'] ) && is_array( $_POST['sage_details'] ) ? wp_unslash( $_POST['sage_details'] ) : array();
		$labels = $details['label'] ?? array();
		$values = $details['value'] ?? array();
		if ( ! is_array( $labels ) || ! is_array( $values ) || count( $labels ) !== count( $values ) ) {
			cat_save_error( 'Cat profile fields were not saved: check the information fields.' );
			return;
		}
		$clean_details = array();
		foreach ( $labels as $index => $label ) {
			$value = $values[ $index ] ?? null;
			if ( ! is_string( $label ) || ! is_string( $value ) ) {
				cat_save_error( 'Cat profile fields were not saved: check the information fields.' );
				return;
			}
			$label = sanitize_text_field( $label );
			$value = sanitize_text_field( $value );
			if ( '' === $label && '' === $value ) {
				continue;
			}
			if ( '' === $label || '' === $value ) {
				cat_save_error( 'Cat profile fields were not saved: enter both a label and a value for each detail, or clear both.' );
				return;
			}
			$clean_details[] = array( 'label' => $label, 'value' => $value );
		}
	}
	foreach ( $clean as $key => $value ) {
		update_post_meta( $id, '_sage_' . $key, wp_slash( $value ) );
	}
	if ( isset( $clean_details ) ) {
		update_post_meta( $id, '_sage:detail-pairs', wp_slash( $clean_details ) );
	}
}
add_action( 'save_post_sage_cat', __NAMESPACE__ . '\\save_cat' );

function admin_notices() {
	$message = get_transient( 'sage_error_' . get_current_user_id() );
	if ( $message ) {
		delete_transient( 'sage_error_' . get_current_user_id() );
		echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', __NAMESPACE__ . '\\admin_notices' );

function cat_columns( $columns ) {
	return array_slice( $columns, 0, 2, true ) + array( 'sage_role' => 'Role', 'sage_status' => 'Availability' ) + array_slice( $columns, 2, null, true );
}
add_filter( 'manage_sage_cat_posts_columns', __NAMESPACE__ . '\\cat_columns' );

function cat_column( $column, $id ) {
	if ( 'sage_role' === $column ) {
		echo esc_html( roles()[ cat_meta( $id, 'role' ) ] ?? 'Kitten' );
	} elseif ( 'sage_status' === $column ) {
		echo esc_html( statuses()[ cat_meta( $id, 'status' ) ] ?? 'Available' );
	}
}
add_action( 'manage_sage_cat_posts_custom_column', __NAMESPACE__ . '\\cat_column', 10, 2 );

function inquiry_details( $post ) {
	$email = get_post_meta( $post->ID, '_sage_email', true );
	$sent  = get_post_meta( $post->ID, '_sage_notified', true );
	?>
	<p><strong>From:</strong> <?php echo esc_html( get_post_meta( $post->ID, '_sage_name', true ) ); ?> &lt;<?php echo esc_html( $email ); ?>&gt;</p>
	<p><strong>Subject:</strong> <?php echo esc_html( $post->post_title ); ?></p>
	<p><strong>Received:</strong> <?php echo esc_html( get_the_date( 'F j, Y H:i', $post ) ); ?></p>
	<p><strong>Email notification:</strong> <?php echo 'yes' === $sent ? 'Accepted by your mail server (delivery is not guaranteed).' : 'Failed. This inquiry is safely stored here; please reply directly and check your email configuration.'; ?></p>
	<div style="white-space:pre-wrap"><?php echo esc_html( $post->post_content ); ?></div>
	<p><a class="button button-primary" href="<?php echo esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( 'Re: ' . $post->post_title ) ); ?>">Reply by email</a></p>
	<p>Replies open in your email application. To remove personal data, move this inquiry to Trash and permanently delete it; also remove any email copies as appropriate.</p>
	<?php
}

function inquiry_columns() {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Subject / cat', 'sage_sender' => 'Sender', 'sage_email' => 'Reply email', 'sage_notified' => 'Email notification', 'date' => 'Received' );
}
add_filter( 'manage_sage_inquiry_posts_columns', __NAMESPACE__ . '\\inquiry_columns' );

function inquiry_column( $column, $id ) {
	if ( 'sage_sender' === $column ) {
		echo esc_html( get_post_meta( $id, '_sage_name', true ) );
	} elseif ( 'sage_email' === $column ) {
		$email = get_post_meta( $id, '_sage_email', true );
		echo '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
	} elseif ( 'sage_notified' === $column ) {
		echo 'yes' === get_post_meta( $id, '_sage_notified', true ) ? 'Sent to mail server' : 'Failed - reply directly';
	}
}
add_action( 'manage_sage_inquiry_posts_custom_column', __NAMESPACE__ . '\\inquiry_column', 10, 2 );
