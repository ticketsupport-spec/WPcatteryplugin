<?php
/**
 * Plugin Name: Sage Cattery
 * Description: An elegant cattery storefront with family trees, kitten profiles, and a private inquiry inbox.
 * Version: 1.0.1
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author: Sage Cattery
 * Text Domain: sage-cattery
 * License: GPL-2.0-or-later
 */

namespace SageCattery;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.0.1';
const OPTION = 'sage_cattery_settings';

require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/frontend.php';

function defaults() {
	return array(
		'enabled'      => 1,
		'name'         => get_bloginfo( 'name' ),
		'tagline'      => 'Raised with love. Cherished for a lifetime.',
		'intro'        => 'Discover our feline family and find a little companion to make your house a home.',
		'logo'         => 0,
		'hero'         => 0,
		'primary'      => '#526b52',
		'background'   => '#f6f7f2',
		'text'         => '#1e2923',
		'accent'       => '#e0e8da',
		'border'       => 1,
		'padding'      => 8,
		'email'        => get_option( 'admin_email' ),
		'custom_css'   => '',
		'extra_fields' => array(),
		'nav_pages'    => array(),
	);
}

function settings() {
	return wp_parse_args( get_option( OPTION, array() ), defaults() );
}

function roles() {
	return array( 'kitten' => 'Kitten', 'mother' => 'Mother', 'father' => 'Father' );
}

function statuses() {
	return array( 'available' => 'Available', 'pending' => 'Pending', 'sold' => 'Sold', 'unavailable' => 'Unavailable' );
}

function register_types() {
	register_post_type(
		'sage_cat',
		array(
			'labels'       => array(
				'name'          => 'Cattery Cats',
				'singular_name' => 'Cat',
				'add_new_item'  => 'Add Cat',
				'edit_item'     => 'Edit Cat',
				'menu_name'     => 'Cattery',
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-pets',
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'capability_type' => 'post',
			'capabilities' => array(
				'edit_posts'             => 'manage_options',
				'edit_others_posts'      => 'manage_options',
				'publish_posts'          => 'manage_options',
				'read_private_posts'     => 'manage_options',
				'delete_posts'           => 'manage_options',
				'delete_others_posts'    => 'manage_options',
				'edit_published_posts'   => 'manage_options',
				'delete_published_posts' => 'manage_options',
				'edit_private_posts'     => 'manage_options',
				'delete_private_posts'   => 'manage_options',
			),
			'map_meta_cap' => true,
		)
	);
	register_post_type(
		'sage_inquiry',
		array(
			'labels'          => array( 'name' => 'Inquiries', 'singular_name' => 'Inquiry' ),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=sage_cat',
			'supports'        => array(),
			'capability_type' => 'post',
			'capabilities'    => array(
				'create_posts'          => 'do_not_allow',
				'edit_posts'            => 'manage_options',
				'edit_others_posts'     => 'manage_options',
				'publish_posts'         => 'manage_options',
				'read_private_posts'    => 'manage_options',
				'delete_posts'          => 'manage_options',
				'delete_others_posts'   => 'manage_options',
				'edit_published_posts'  => 'manage_options',
				'delete_published_posts' => 'manage_options',
				'edit_private_posts'    => 'manage_options',
				'delete_private_posts'  => 'manage_options',
			),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\\register_types' );

function thumbnail_support() {
	if ( ! current_theme_supports( 'post-thumbnails' ) ) {
		add_theme_support( 'post-thumbnails' );
	} elseif ( ! current_theme_supports( 'post-thumbnails', 'sage_cat' ) ) {
		$support = get_theme_support( 'post-thumbnails' );
		add_theme_support( 'post-thumbnails', array_merge( $support[0], array( 'sage_cat' ) ) );
	}
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\\thumbnail_support', 99 );

function activate() {
	register_types();
	if ( false === get_option( OPTION ) ) {
		$options = defaults();
		foreach ( array( 'About Us', 'Terms of Sale' ) as $title ) {
			$existing = get_posts( array( 'post_type' => 'page', 'title' => $title, 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => 1 ) );
			$id       = $existing ? $existing[0]->ID : wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_content' => 'Terms of Sale' === $title
						? 'Please replace this draft with your own terms of sale, including deposits, reservations, health guarantees, collection, and refunds. Have your terms reviewed before publishing.'
						: 'Tell visitors about your cattery, your cats, and how you raise and care for your kittens.',
				),
				true
			);
			if ( ! is_wp_error( $id ) && $id ) {
				$options['nav_pages'][ $id ] = $title;
			}
		}
		add_option( OPTION, $options );
	}
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );

function cat_meta( $id, $key ) {
	return get_post_meta( $id, '_sage_' . $key, true );
}

function parent_cat( $id, $role ) {
	$parent = get_post( (int) $id );
	return $parent && 'sage_cat' === $parent->post_type && 'publish' === $parent->post_status && $role === cat_meta( $parent->ID, 'role' ) ? $parent : null;
}

function add_privacy_information() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'Sage Cattery', '<p>Cattery inquiries store the sender name, email address, message, and selected cat in this site’s private WordPress inbox and send an email notification to the cattery. A hashed IP address is temporarily used for abuse prevention (one minute). Describe your retention period and contact details here. Administrators can permanently delete inquiries from Cattery &gt; Inquiries &gt; Trash. Include copies held in email when handling deletion requests.</p>' );
	}
}
add_action( 'admin_init', __NAMESPACE__ . '\\add_privacy_information' );
