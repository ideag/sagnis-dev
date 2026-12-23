<?php
/**
 * Standalone unit tests for issue #41 admin bar home icon vs fallback site icon.
 *
 * Run with: php tests/sagnis/issue41-tests.php
 */

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/src/' );

$GLOBALS['tests_run']        = 0;
$GLOBALS['filters']          = array();
$GLOBALS['actions']          = array();
$GLOBALS['options']          = array();
$GLOBALS['attachment_urls']  = array();
$GLOBALS['is_admin_context'] = true;

error_reporting( E_ALL );
set_error_handler(
	static function ( $severity, $message, $file, $line ) {
		if ( !( error_reporting() & $severity ) ) {
			return false;
		}
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

function __t41_assert( $cond, $msg ) {
	if ( ! $cond ) {
		fwrite( STDERR, "Assertion failed: {$msg}\n" );
		exit( 1 );
	}
	++$GLOBALS['tests_run'];
}

function add_filter( $tag, $cb, $priority = 10, $args = 1 ) {
	$GLOBALS['filters'][ $tag ][] = array( 'cb' => $cb, 'p' => $priority, 'a' => $args );
	return true;
}

function add_action( $tag, $cb, $priority = 10, $args = 1 ) {
	$GLOBALS['actions'][ $tag ][] = array( 'cb' => $cb, 'p' => $priority, 'a' => $args );
	return true;
}

function apply_filters( $tag, $value, ...$extra ) {
	if ( empty( $GLOBALS['filters'][ $tag ] ) ) {
		return $value;
	}
	$hooks = $GLOBALS['filters'][ $tag ];
	usort( $hooks, static fn( $x, $y ) => $x['p'] <=> $y['p'] );
	foreach ( $hooks as $h ) {
		$args  = array_merge( array( $value ), array_slice( $extra, 0, max( 0, $h['a'] - 1 ) ) );
		$value = call_user_func_array( $h['cb'], $args );
	}
	return $value;
}

function do_action( $tag, ...$args ) {
	if ( empty( $GLOBALS['actions'][ $tag ] ) ) {
		return;
	}
	$hooks = $GLOBALS['actions'][ $tag ];
	usort( $hooks, static fn( $x, $y ) => $x['p'] <=> $y['p'] );
	foreach ( $hooks as $h ) {
		call_user_func_array( $h['cb'], array_slice( $args, 0, $h['a'] ) );
	}
}

function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['options'] ) ? $GLOBALS['options'][ $name ] : $default;
}

function wp_get_attachment_image_src( $attachment_id, $size = 'thumbnail' ) {
	unset( $size );
	$id = (int) $attachment_id;
	if ( ! isset( $GLOBALS['attachment_urls'][ $id ] ) || ! $GLOBALS['attachment_urls'][ $id ] ) {
		return false;
	}
	return array( $GLOBALS['attachment_urls'][ $id ], 32, 32, true );
}

function wp_get_attachment_image_url( $attachment_id, $size = 'thumbnail' ) {
	$src = wp_get_attachment_image_src( $attachment_id, $size );
	return $src ? $src[0] : false;
}

/**
 * Mirrors core get_site_icon_url() in wp-includes/general-template.php, including
 * applying the get_site_icon_url filter (which Sagnis hooks into).
 */
function get_site_icon_url( $size = 512, $url = '', $blog_id = 0 ) {
	$site_icon_id = (int) get_option( 'site_icon' );
	if ( $site_icon_id ) {
		$size_data      = $size >= 512 ? 'full' : array( $size, $size );
		$attachment_url = wp_get_attachment_image_url( $site_icon_id, $size_data );
		if ( $attachment_url ) {
			$url = $attachment_url;
		}
	}

	return apply_filters( 'get_site_icon_url', $url, $size, $blog_id );
}

function has_site_icon( $blog_id = 0 ) {
	return (bool) get_site_icon_url( 512, '', $blog_id );
}

function is_admin() {
	return $GLOBALS['is_admin_context'];
}

function current_user_can( $cap ) {
	return 'read' === $cap;
}

function home_url( $path = '' ) {
	return 'https://example.test' . ( '' !== $path ? '/' . ltrim( $path, '/' ) : '' );
}

function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function includes_url( $path = '' ) {
	return 'https://example.test/wp-includes/' . ltrim( $path, '/' );
}

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function wp_lazy_loading_enabled( $tag_name, $context ) {
	return true;
}

function wp_get_icon( $icon, $args = array() ) {
	return '<svg data-icon="' . esc_attr( $icon ) . '"></svg>';
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

require ABSPATH . 'wp-includes/sagnis/brand.php';
require ABSPATH . 'wp-includes/sagnis/site-icon.php';

/**
 * Simulates core wp_admin_bar_site_menu() site-name node logic (admin-bar.php:432-463)
 * and reports whether core's admin-bar.css rule would hide the ab-icon.
 */
function simulate_site_name_node( $is_admin_request = true ) {
	$title = 'Sagnis Test Site';
	$meta  = array( 'menu_title' => $title );

	$show_site_icons = apply_filters( 'wp_admin_bar_show_site_icons', true );

	if ( true === $show_site_icons && has_site_icon() ) {
		$site_icon_url    = get_site_icon_url( 32 );
		$site_icon_url_2x = get_site_icon_url( 64 );
		$srcset           = ( $site_icon_url_2x && $site_icon_url !== $site_icon_url_2x ) ? sprintf( ' srcset="%s 2x"', esc_url( $site_icon_url_2x ) ) : '';
		$site_icon        = sprintf(
			'<img class="site-icon" src="%s"%s alt="" width="20" height="20" />',
			esc_url( $site_icon_url ),
			$srcset
		);

		$title         = $site_icon . $title;
		$meta['class'] = 'has-site-icon';
	}

	$links_to_home = $is_admin_request || ! current_user_can( 'read' );
	$icon_class   = $links_to_home ? 'core-admin/home' : 'core-admin/dashboard';
	$href         = $links_to_home ? home_url( '/' ) : admin_url();
	$has_class    = isset( $meta['class'] ) && 'has-site-icon' === $meta['class'];

	// Core admin-bar.css: #wp-admin-bar-site-name.has-site-icon > .ab-item > .ab-icon { display: none; }.
	$ab_icon_visible = ! $has_class;

	return array(
		'id'               => 'site-name',
		'icon'             => $icon_class,
		'title'            => $title,
		'href'             => $href,
		'meta'             => $meta,
		'has_site_icon'    => $has_class,
		'ab_icon_visible'  => $ab_icon_visible,
		'has_img_siteicon' => false !== strpos( $title, '<img class="site-icon"' ),
	);
}

/**
 * Simulates core's my-sites blavatar choice (admin-bar.php:743-758) for a blog without
 * a custom icon, assuming the current blog's filter decision applies.
 */
function simulate_my_sites_blavatar( $site_icon_id_for_blog = 0 ) {
	$show_site_icons = apply_filters( 'wp_admin_bar_show_site_icons', true );
	$saved           = get_option( 'site_icon' );
	$GLOBALS['options']['site_icon'] = $site_icon_id_for_blog;
	$has_icon        = has_site_icon();

	if ( true === $show_site_icons && $has_icon ) {
		$blavatar = sprintf(
			'<img class="blavatar" src="%s" srcset="%s 2x" alt="" width="16" height="16" />',
			esc_url( get_site_icon_url( 16 ) ),
			esc_url( get_site_icon_url( 32 ) )
		);
	} else {
		$blavatar = '<div class="blavatar">' . wp_get_icon( 'core-admin/wordpress', array( 'size' => 16 ) ) . '</div>';
	}

	if ( false === $saved ) {
		unset( $GLOBALS['options']['site_icon'] );
	} else {
		$GLOBALS['options']['site_icon'] = $saved;
	}

	return $blavatar;
}

// Verify hooks are registered by site-icon.php.
$get_icon_cbs = array_column( $GLOBALS['filters']['get_site_icon_url'] ?? array(), 'cb' );
$toolbar_cbs  = array_column( $GLOBALS['filters']['wp_admin_bar_show_site_icons'] ?? array(), 'cb' );
$head_cbs     = array_column( $GLOBALS['actions']['wp_head'] ?? array(), 'cb' );
__t41_assert( in_array( 'sagnis_filter_site_icon_url', $get_icon_cbs, true ), 'sagnis_filter_site_icon_url stays hooked on get_site_icon_url.' );
__t41_assert( in_array( 'sagnis_filter_admin_bar_show_site_icons', $toolbar_cbs, true ), 'sagnis_filter_admin_bar_show_site_icons hooked on core wp_admin_bar_show_site_icons.' );
__t41_assert( in_array( 'sagnis_add_vector_favicon', $head_cbs, true ), 'sagnis_add_vector_favicon stays hooked on wp_head.' );

// ---------------------------------------------------------------------------
// 1. No custom site icon: fallback PNG filter still makes has_site_icon() true
//    (root cause), but admin bar filter returns strict false and home icon shows.
// ---------------------------------------------------------------------------
foreach ( array( '__unset__', 0, '0', '', false, 'not-a-number' ) as $empty_value ) {
	$GLOBALS['options'] = array();
	if ( '__unset__' !== $empty_value ) {
		$GLOBALS['options']['site_icon'] = $empty_value;
	}
	$label = '__unset__' === $empty_value ? 'unset' : var_export( $empty_value, true );

	__t41_assert( str_contains( get_site_icon_url( 32 ), 'sagnis-icon-32.png' ), "Fallback get_site_icon_url still supplies Sagnis PNG for site_icon={$label}." );
	__t41_assert( true === has_site_icon(), "Confirm polluted has_site_icon() returns true via fallback PNG for site_icon={$label}." );
	$show = apply_filters( 'wp_admin_bar_show_site_icons', true );
	__t41_assert( false === $show, "wp_admin_bar_show_site_icons resolves to strict boolean false for site_icon={$label}." );

	$GLOBALS['is_admin_context'] = true;
	$node                        = simulate_site_name_node( true );
	__t41_assert( false === $node['has_site_icon'] && ! isset( $node['meta']['class'] ), "site-name node has no has-site-icon class/meta for site_icon={$label}." );
	__t41_assert( false === $node['has_img_siteicon'], "site-name node has no fallback <img class=\"site-icon\"> for site_icon={$label}." );
	__t41_assert( 'core-admin/home' === $node['icon'] && true === $node['ab_icon_visible'], "Home icon is set and visible (not hidden by CSS) for site_icon={$label}." );
	__t41_assert( home_url( '/' ) === $node['href'], "site-name href points to home_url('/') for site_icon={$label}." );

	$GLOBALS['is_admin_context'] = false;
	$front_node                  = simulate_site_name_node( false );
	__t41_assert( 'core-admin/dashboard' === $front_node['icon'] && true === $front_node['ab_icon_visible'] && ! $front_node['has_site_icon'], "Frontend dashboard icon remains visible without has-site-icon for site_icon={$label}." );

	$blavatar = simulate_my_sites_blavatar( 0 );
	__t41_assert( str_contains( $blavatar, 'class="blavatar"' ) && ! str_contains( $blavatar, '<img class="blavatar"' ) && str_contains( $blavatar, 'core-admin/wordpress' ), "my-sites falls back to clean core default blavatar (no fallback tree img, no empty markup) for site_icon={$label}." );
}
$GLOBALS['is_admin_context'] = true;

// Missing/deleted attachment behind a stale site_icon ID must also disable toolbar icons.
$GLOBALS['options']['site_icon']     = 999;
$GLOBALS['attachment_urls']          = array();
__t41_assert( false === apply_filters( 'wp_admin_bar_show_site_icons', true ), 'Stale site_icon ID with missing attachment URL returns false rather than Sagnis fallback tree.' );

// An incoming false from another filter is preserved.
__t41_assert( false === sagnis_filter_admin_bar_show_site_icons( false ), 'Incoming false from wp_admin_bar_show_site_icons is respected.' );

// ---------------------------------------------------------------------------
// 2. Real custom site icon: upstream site-icon-instead-of-home-icon behavior.
// ---------------------------------------------------------------------------
$custom_url                        = 'https://example.test/wp-content/uploads/2026/12/my-custom-icon.png';
$GLOBALS['options']['site_icon']   = 42;
$GLOBALS['attachment_urls'][42]    = $custom_url;

__t41_assert( $custom_url === get_site_icon_url( 32 ), 'get_site_icon_url returns the custom uploaded icon URL at 32px (not Sagnis fallback).' );
__t41_assert( $custom_url === get_site_icon_url( 512 ), 'get_site_icon_url returns the custom uploaded icon URL at 512px (not Sagnis fallback).' );
$show_custom = apply_filters( 'wp_admin_bar_show_site_icons', true );
__t41_assert( true === $show_custom, 'wp_admin_bar_show_site_icons resolves to strict boolean true for a real custom icon (upstream behavior).' );

$custom_node = simulate_site_name_node( true );
__t41_assert( true === $custom_node['has_site_icon'] && true === $custom_node['has_img_siteicon'], 'With a custom icon, upstream site-name renders <img class="site-icon"> and has-site-icon class.' );
__t41_assert( str_contains( $custom_node['title'], $custom_url ) && ! str_contains( $custom_node['title'], 'sagnis-icon-' ), 'Rendered site-name icon markup uses the custom uploaded icon URL, not a Sagnis tree PNG.' );

$custom_blavatar = simulate_my_sites_blavatar( 42 );
__t41_assert( str_contains( $custom_blavatar, '<img class="blavatar" src="' . $custom_url . '"' ), 'my-sites blavatar renders the custom uploaded icon URL.' );

// ---------------------------------------------------------------------------
// 3. Favicon fallback behavior is unchanged in both modes.
// ---------------------------------------------------------------------------
$GLOBALS['options']             = array();
$GLOBALS['attachment_urls']     = array();
ob_start();
do_action( 'wp_head' );
$head_fallback = ob_get_clean();

__t41_assert( str_contains( get_site_icon_url( 64 ), 'sagnis-icon-64.png' ), 'Fallback favicon 64px still resolves to Sagnis PNG.' );
__t41_assert( 1 === substr_count( $head_fallback, '<link rel="icon"' ) && str_contains( $head_fallback, 'sagnis-favicon.svg' ) && str_contains( $head_fallback, 'type="image/svg+xml"' ), 'wp_head + sagnis_add_vector_favicon outputs the Sagnis micro-mark SVG favicon when no custom icon is set.' );

$GLOBALS['options']['site_icon'] = 42;
$GLOBALS['attachment_urls'][42] = $custom_url;
ob_start();
sagnis_add_vector_favicon();
$head_custom = ob_get_clean();
__t41_assert( '' === $head_custom, 'sagnis_add_vector_favicon emits no Sagnis SVG link when a real custom icon is configured.' );

// Guard: no legacy sagnis_* custom hook tags added in site-icon.php.
$source = file_get_contents( ABSPATH . 'wp-includes/sagnis/site-icon.php' );
__t41_assert( 0 === preg_match( '/\b(?:apply_filters|do_action|add_filter|add_action)\(\s*[\'"]sagnis_/', (string) $source ), 'site-icon.php uses no legacy sagnis_* custom hook tags.' );

echo 'Sagnis issue #41 admin bar home icon tests passed (' . $GLOBALS['tests_run'] . " assertions).\n";
