<?php
/**
 * Registers the Sagnis admin color scheme and makes it the default for new users.
 *
 * Uses WordPress's native color scheme registry (wp_admin_css_color). Does not
 * replace or modify the Modern or any other upstream color scheme, and never
 * overwrites a user's explicit color scheme choice in their profile.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the default admin color scheme slug for new users.
 *
 * Filterable by site owners (e.g. return 'modern' to opt out of Sagnis default).
 *
 * @return string
 */
function sagnis_default_admin_color_scheme() {
	$scheme = apply_filters( 'sagnis_default_admin_color_scheme', 'sagnis' );
	return is_string( $scheme ) && '' !== $scheme ? $scheme : 'sagnis';
}

/**
 * Registers the Sagnis color scheme after core's register_admin_color_schemes.
 *
 * Runs on admin_init priority 2 (core registers schemes at priority 1).
 */
function sagnis_register_admin_color_scheme() {
	if ( ! function_exists( 'wp_admin_css_color' ) ) {
		return;
	}

	$colors_global = isset( $GLOBALS['_wp_admin_css_colors'] ) && is_array( $GLOBALS['_wp_admin_css_colors'] ) ? $GLOBALS['_wp_admin_css_colors'] : array();
	if ( isset( $colors_global['sagnis'] ) ) {
		return;
	}

	$suffix = ( function_exists( 'is_rtl' ) && is_rtl() ? '-rtl' : '' ) . ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );

	wp_admin_css_color(
		'sagnis',
		__( 'Sagnis' ),
		admin_url( 'sagnis/assets/color-scheme/colors' . $suffix . '.css' ),
		array( '#3D2D22', '#2F5D3A', '#6F8F57', '#5A3E2B' ),
		array(
			'base'    => '#F5F1E8',
			'focus'   => '#FFFFFF',
			'current' => '#FFFFFF',
		)
	);
}

/**
 * Assigns the Sagnis admin color scheme to newly created users by default.
 *
 * Hooked on user_register (fires only on new user creation, never on profile
 * updates), so a user later choosing Modern in their profile is never overridden.
 *
 * @param int   $user_id  Newly registered user ID.
 * @param array $userdata Raw user creation arguments.
 */
function sagnis_default_color_for_new_user( $user_id, $userdata = array() ) {
	$user_id = (int) $user_id;
	if ( $user_id <= 0 ) {
		return;
	}

	if ( is_array( $userdata ) && ! empty( $userdata['admin_color'] ) ) {
		return;
	}

	if ( ! function_exists( 'update_user_option' ) ) {
		return;
	}

	update_user_option( $user_id, 'admin_color', sagnis_default_admin_color_scheme() );
}

/**
 * Falls back to the Sagnis default scheme only when a user has no stored value.
 *
 * @param mixed $result Stored admin_color value from user option.
 * @return mixed
 */
function sagnis_filter_default_admin_color_option( $result ) {
	if ( empty( $result ) ) {
		return sagnis_default_admin_color_scheme();
	}

	return $result;
}

add_action( 'admin_init', 'sagnis_register_admin_color_scheme', 2 );
add_action( 'user_register', 'sagnis_default_color_for_new_user', 10, 2 );
add_filter( 'get_user_option_admin_color', 'sagnis_filter_default_admin_color_option', 10, 1 );
