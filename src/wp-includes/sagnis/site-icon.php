<?php
/**
 * Hook-based Sagnis fallback favicon and embed icon.
 *
 * Uses the native get_site_icon_url filter, which also feeds the embed 2x srcset.
 * Never overrides a site icon uploaded by an administrator.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the Sagnis icon filename best matching a requested pixel size.
 *
 * @param int $size Requested size in pixels.
 * @return string Asset filename.
 */
function sagnis_site_icon_filename( $size ) {
	$size = (int) $size;

	if ( $size <= 16 ) {
		return 'sagnis-icon-16.png';
	}
	if ( $size <= 32 ) {
		return 'sagnis-icon-32.png';
	}
	if ( $size <= 48 ) {
		return 'sagnis-icon-48.png';
	}
	if ( $size <= 64 ) {
		return 'sagnis-icon-64.png';
	}
	if ( $size <= 128 ) {
		return 'sagnis-icon-128.png';
	}
	if ( $size <= 256 ) {
		return 'sagnis-icon-192.png';
	}

	return 'sagnis-icon-512.png';
}

/**
 * Checks whether a site icon URL is a core default/fallback value (or empty).
 *
 * @param string $url Current site icon URL from core.
 * @return bool
 */
function sagnis_is_fallback_site_icon_url( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return true;
	}

	return false !== strpos( $url, 'w-logo-gray-white-bg.svg' )
		|| false !== strpos( $url, 'w-logo-blue' )
		|| false !== strpos( $url, 'wordpress-logo' );
}

/**
 * Replaces fallback site/favicon/embed icon URLs with local Sagnis tree PNGs.
 *
 * @param string $url     Current site icon URL.
 * @param int    $size    Requested icon size.
 * @param int    $blog_id Site ID.
 * @return string
 */
function sagnis_filter_site_icon_url( $url, $size = 512, $blog_id = 0 ) {
	unset( $blog_id );

	if ( ! sagnis_is_fallback_site_icon_url( $url ) ) {
		return $url;
	}

	if ( ! sagnis_branding_is_sagnis() ) {
		if ( ! sagnis_branding_is_stock() ) {
			$theme = sagnis_branding_theme();
			if ( ! empty( $theme['favicon_url'] ) ) {
				return (string) $theme['favicon_url'];
			}
		}
		// Omit Sagnis fallback favicon; custom uploaded site icons are never touched.
		return '';
	}

	return sagnis_asset_url( sagnis_site_icon_filename( (int) $size ) );
}

/**
 * Adds a crisp simplified micro-mark SVG favicon in addition to core PNG
 * fallbacks when no custom site icon is set. Core's wp_site_icon() also links
 * the fallback micro-mark 32px and full-detail 192px PNGs at priority 99.
 */
function sagnis_add_vector_favicon() {
	if ( ! sagnis_branding_is_sagnis() ) {
		return;
	}

	$url = get_site_icon_url( 32, '' );
	if ( '' !== $url && sagnis_is_fallback_site_icon_url( $url ) ) {
		return;
	}

	if ( '' === $url || str_contains( $url, '/sagnis/assets/sagnis-icon-' ) ) {
		printf( '<link rel="icon" href="%s" type="image/svg+xml" />' . "\n", esc_url( sagnis_asset_url( 'sagnis-favicon.svg' ) ) );
	}
}

/**
 * Limits admin bar site icons to real administrator-uploaded site icons.
 *
 * Sagnis substitutes fallback tree PNGs via get_site_icon_url, which makes core's
 * has_site_icon() return true even when no custom icon exists. Returning false here
 * keeps the site-name home/dashboard icon visible (no has-site-icon class) and lets
 * core render its default blavatar for my-sites instead of a dark fallback tree PNG.
 *
 * @param bool $show_site_icons Whether core should show site icons in the toolbar.
 * @return bool
 */
function sagnis_filter_admin_bar_show_site_icons( $show_site_icons ) {
	if ( ! $show_site_icons ) {
		return false;
	}

	$site_icon_id = (int) get_option( 'site_icon' );
	if ( $site_icon_id <= 0 ) {
		return false;
	}

	$image = wp_get_attachment_image_src( $site_icon_id, array( 32, 32 ) );
	if ( empty( $image[0] ) || sagnis_is_fallback_site_icon_url( $image[0] ) ) {
		return false;
	}

	return true;
}

add_filter( 'get_site_icon_url', 'sagnis_filter_site_icon_url', 10, 3 );
add_action( 'wp_head', 'sagnis_add_vector_favicon', 1 );
add_action( 'login_head', 'sagnis_add_vector_favicon', 1 );
add_filter( 'wp_admin_bar_show_site_icons', 'sagnis_filter_admin_bar_show_site_icons' );
