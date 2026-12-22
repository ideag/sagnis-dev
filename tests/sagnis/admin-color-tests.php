<?php
/**
 * Standalone unit tests for the Sagnis admin color scheme registration and defaults.
 *
 * Run with: php tests/sagnis/admin-color-tests.php
 */

$ROOT = dirname( __DIR__, 2 );
define( 'ABSPATH', $ROOT . '/src/' );
$GLOBALS['admin_tests_run'] = 0;
$GLOBALS['admin_user_options'] = array();

function admin_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "Assertion failed: {$message}\n" );
		exit( 1 );
	}
	++$GLOBALS['admin_tests_run'];
}

function add_action( $tag, $cb, $priority = 10, $args = 1 ) {
	$GLOBALS['admin_hooks'][ $tag ][] = compact( 'cb', 'priority', 'args' );
	return true;
}

function add_filter( $tag, $cb, $priority = 10, $args = 1 ) {
	return add_action( $tag, $cb, $priority, $args );
}

function apply_filters( $tag, $value, ...$extra ) {
	foreach ( $GLOBALS['admin_hooks'][ $tag ] ?? array() as $hook ) {
		$call = array_merge( array( $value ), array_slice( $extra, 0, max( 0, $hook['args'] - 1 ) ) );
		$value = call_user_func_array( $hook['cb'], $call );
	}
	return $value;
}

function __( $text ) {
	return $text;
}

function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function is_rtl() {
	return false;
}

function wp_admin_css_color( $key, $name, $url, $colors = array(), $icons = array() ) {
	$GLOBALS['_wp_admin_css_colors'][ $key ] = (object) array(
		'name'        => $name,
		'url'         => $url,
		'colors'      => $colors,
		'icon_colors' => $icons,
	);
}

function update_user_option( $user_id, $option, $value ) {
	$GLOBALS['admin_user_options'][ $user_id ][ $option ] = $value;
	return true;
}

// Pre-populate Modern as core would on admin_init priority 1.
wp_admin_css_color( 'modern', 'Default', admin_url( 'css/colors/modern/colors.min.css' ), array( '#1e1e1e', '#3858e9' ), array() );

require ABSPATH . 'wp-includes/sagnis/color-scheme.php';

// Hook registrations.
$admin_init_hooks = $GLOBALS['admin_hooks']['admin_init'] ?? array();
$found_register = false;
foreach ( $admin_init_hooks as $h ) {
	if ( 'sagnis_register_admin_color_scheme' === $h['cb'] && 2 === $h['priority'] ) {
		$found_register = true;
	}
}
admin_test_assert( $found_register, 'Color scheme registration hooked on admin_init priority 2 (after core priority 1).' );

// Registration.
sagnis_register_admin_color_scheme();
admin_test_assert( isset( $GLOBALS['_wp_admin_css_colors']['sagnis'] ), 'sagnis color scheme registered.' );
admin_test_assert( isset( $GLOBALS['_wp_admin_css_colors']['modern'] ) && $GLOBALS['_wp_admin_css_colors']['modern']->url === admin_url( 'css/colors/modern/colors.min.css' ), 'Modern color scheme left untouched.' );
$sagnis_scheme = $GLOBALS['_wp_admin_css_colors']['sagnis'];
admin_test_assert( false !== strpos( $sagnis_scheme->url, '/wp-admin/sagnis/assets/color-scheme/colors.min.css' ), 'sagnis scheme points to local Sagnis stylesheet.' );
admin_test_assert( 4 === count( $sagnis_scheme->colors ), 'sagnis picker swatches use the 4 Sagnis palette colors.' );
admin_test_assert( array( '#F5F1E8', '#FFFFFF', '#FFFFFF' ) === array_values( array_intersect_key( $sagnis_scheme->icon_colors, array_flip( array( 'base', 'focus', 'current' ) ) ) ), 'sagnis menu icon colors use cream base and white active icons.' );

// Default assignment on user_register.
sagnis_default_color_for_new_user( 1, array( 'user_login' => 'admin' ) );
admin_test_assert( 'sagnis' === $GLOBALS['admin_user_options'][1]['admin_color'], 'New user with no explicit choice gets Sagnis color scheme.' );

sagnis_default_color_for_new_user( 2, array( 'admin_color' => 'modern' ) );
admin_test_assert( ! isset( $GLOBALS['admin_user_options'][2]['admin_color'] ), 'Explicit admin_color in user creation payload is respected.' );

admin_test_assert( 'sagnis' === apply_filters( 'get_user_option_admin_color', false, 'admin_color', null ), 'Fallback for empty stored admin_color is sagnis.' );
admin_test_assert( 'modern' === apply_filters( 'get_user_option_admin_color', 'modern', 'admin_color', null ), 'Stored Modern choice is never overridden.' );

// Stylesheet files and CSS variable presence + WCAG AA contrast.
$css_dir = ABSPATH . 'wp-admin/sagnis/assets/color-scheme/';
foreach ( array( 'colors.css', 'colors.min.css', 'colors-rtl.css', 'colors-rtl.min.css' ) as $file ) {
	admin_test_assert( is_file( $css_dir . $file ) && filesize( $css_dir . $file ) > 1000, "Color scheme asset {$file} exists and is non-trivial." );
}

$css = file_get_contents( $css_dir . 'colors.css' );
admin_test_assert( str_contains( $css, 'body.admin-color-sagnis' ), 'CSS targets body.admin-color-sagnis.' );
admin_test_assert( str_contains( $css, '--wp-admin-theme-color: #2F5D3A' ), 'CSS sets --wp-admin-theme-color to Sagnis forest.' );
admin_test_assert( str_contains( $css, '#3D2D22' ) && str_contains( $css, '#5A3E2B' ), 'CSS includes earthy earth-brown and bark tones.' );

function sagnis_contrast_ratio( $hex1, $hex2 ) {
	$lum = static function ( $hex ) {
		$hex = ltrim( $hex, '#' );
		$rgb = array_map(
			static fn( $v ) => $v <= 0.04045 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4,
			array( hexdec( substr( $hex, 0, 2 ) ) / 255, hexdec( substr( $hex, 2, 2 ) ) / 255, hexdec( substr( $hex, 4, 2 ) ) / 255 )
		);
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	};
	$l1 = $lum( $hex1 );
	$l2 = $lum( $hex2 );
	return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
}

$pairs = array(
	array( '#FFFFFF', '#3D2D22', 'Menu text on Earth brown sidebar' ),
	array( '#F5F1E8', '#3D2D22', 'Cream menu icons on Earth brown' ),
	array( '#FFFFFF', '#2F5D3A', 'White text on Forest active menu/buttons' ),
	array( '#FFFFFF', '#5A3E2B', 'White bubble text on Bark notifications' ),
	array( '#E6DCC8', '#2B2018', 'Submenu text on dark Earth flyouts' ),
	array( '#BFE3B5', '#2B2018', 'Submenu focus text on dark Earth flyouts' ),
	array( '#2F5D3A', '#FFFFFF', 'Forest links on white admin surfaces' ),
	array( '#1F4028', '#FFFFFF', 'Forest focus links on white admin surfaces' ),
);

foreach ( $pairs as list( $fg, $bg, $label ) ) {
	$ratio = sagnis_contrast_ratio( $fg, $bg );
	admin_test_assert( $ratio >= 4.5, sprintf( 'Contrast for %s is >= 4.5 (measured %.2f:1)', $label, $ratio ) );
}

add_filter( 'sagnis.default_admin_color_scheme', static function () {
	return 'modern';
} );
admin_test_assert( 'modern' === sagnis_default_admin_color_scheme(), 'sagnis.default_admin_color_scheme filter overrides default scheme (function name unchanged).' );
$GLOBALS['admin_hooks']['sagnis.default_admin_color_scheme'] = array();

echo "Sagnis admin color scheme tests passed ({$GLOBALS['admin_tests_run']} assertions).\n";
