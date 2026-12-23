<?php
/**
 * Standalone unit tests for issue #45 micro-mark favicon and admin bar mark.
 *
 * Run with: php tests/sagnis/issue45-tests.php
 */

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/src/' );

$GLOBALS['tests_run']       = 0;
$GLOBALS['filters']         = array();
$GLOBALS['actions']         = array();
$GLOBALS['options']         = array();
$GLOBALS['attachment_urls'] = array();

error_reporting( E_ALL );
set_error_handler(
	static function ( $severity, $message, $file, $line ) {
		if ( ! ( error_reporting() & $severity ) ) {
			return false;
		}
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

function __t45_assert( $cond, $msg ) {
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

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( $text, $domain = 'default' ) {
	unset( $domain );
	return esc_html( $text );
}

function __( $text, $domain = 'default' ) {
	unset( $domain );
	return (string) $text;
}

function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function home_url( $path = '' ) {
	return 'https://example.test' . ( '' !== $path ? '/' . ltrim( $path, '/' ) : '' );
}

function includes_url( $path = '' ) {
	return 'https://example.test/wp-includes/' . ltrim( $path, '/' );
}

class Fake_45_Admin_Bar {
	public $nodes = array();

	public function get_node( $id ) {
		return $this->nodes[ $id ] ?? null;
	}

	public function add_node( $args ) {
		$existing       = $this->nodes[ $args['id'] ] ?? (object) array();
		$this->nodes[ $args['id'] ] = (object) array_merge( (array) $existing, $args );
	}
}

require ABSPATH . 'wp-includes/sagnis/brand.php';
require ABSPATH . 'wp-includes/sagnis/site-icon.php';
require ABSPATH . 'wp-includes/sagnis/identity.php';

$assets_dir = ABSPATH . 'wp-includes/sagnis/assets/';

// ---------------------------------------------------------------------------
// 1. Hook registrations.
// ---------------------------------------------------------------------------
__t45_assert( in_array( 'sagnis_filter_site_icon_url', array_column( $GLOBALS['filters']['get_site_icon_url'] ?? array(), 'cb' ), true ), 'sagnis_filter_site_icon_url hooked on get_site_icon_url.' );
__t45_assert( in_array( 'sagnis_add_vector_favicon', array_column( $GLOBALS['actions']['wp_head'] ?? array(), 'cb' ), true ), 'sagnis_add_vector_favicon hooked on wp_head.' );
__t45_assert( in_array( 'sagnis_add_vector_favicon', array_column( $GLOBALS['actions']['login_head'] ?? array(), 'cb' ), true ), 'sagnis_add_vector_favicon also hooked on login_head for login tab favicons.' );
__t45_assert( in_array( 'sagnis_filter_admin_bar_show_site_icons', array_column( $GLOBALS['filters']['wp_admin_bar_show_site_icons'] ?? array(), 'cb' ), true ), '#41 wp_admin_bar_show_site_icons filter remains hooked.' );

// ---------------------------------------------------------------------------
// 2. sagnis_site_icon_filename() size mappings.
// ---------------------------------------------------------------------------
$mapping_cases = array(
	0     => 'sagnis-icon-16.png',
	1     => 'sagnis-icon-16.png',
	16    => 'sagnis-icon-16.png',
	17    => 'sagnis-icon-32.png',
	24    => 'sagnis-icon-32.png',
	32    => 'sagnis-icon-32.png',
	33    => 'sagnis-icon-48.png',
	48    => 'sagnis-icon-48.png',
	49    => 'sagnis-icon-64.png',
	64    => 'sagnis-icon-64.png',
	65    => 'sagnis-icon-128.png',
	128   => 'sagnis-icon-128.png',
	129   => 'sagnis-icon-192.png',
	180   => 'sagnis-icon-192.png',
	256   => 'sagnis-icon-192.png',
	257   => 'sagnis-icon-512.png',
	512   => 'sagnis-icon-512.png',
	1024  => 'sagnis-icon-512.png',
);
foreach ( $mapping_cases as $size => $expected ) {
	__t45_assert( $expected === sagnis_site_icon_filename( $size ), "sagnis_site_icon_filename({$size}) returns {$expected}." );
}

// ---------------------------------------------------------------------------
// 3. Fallback vs custom icon URL passthrough in sagnis_filter_site_icon_url.
// ---------------------------------------------------------------------------
$fallback_base = 'https://example.test/wp-includes/images/w-logo-gray-white-bg.svg';
foreach ( array( 16 => 'sagnis-icon-16.png', 32 => 'sagnis-icon-32.png', 48 => 'sagnis-icon-48.png', 64 => 'sagnis-icon-64.png' ) as $size => $file ) {
	$url = sagnis_filter_site_icon_url( $fallback_base, $size, 0 );
	__t45_assert( str_contains( $url, '/sagnis/assets/' . $file ), "Fallback URL at {$size}px resolves to {$file}." );
	__t45_assert( str_contains( get_site_icon_url( $size ), $file ), "Core-style get_site_icon_url({$size}) resolves to {$file} with no custom icon." );
}
$custom_url = 'https://example.test/wp-content/uploads/2026/12/custom-site-icon.png';
foreach ( array( 16, 32, 64, 512 ) as $size ) {
	__t45_assert( $custom_url === sagnis_filter_site_icon_url( $custom_url, $size, 0 ), "Custom uploaded site icon URL is never overridden at {$size}px." );
}
__t45_assert( sagnis_is_fallback_site_icon_url( '' ) && sagnis_is_fallback_site_icon_url( $fallback_base ) && ! sagnis_is_fallback_site_icon_url( $custom_url ), 'sagnis_is_fallback_site_icon_url distinguishes custom vs default URLs.' );

// ---------------------------------------------------------------------------
// 4. sagnis_add_vector_favicon() output and custom icon preservation.
// ---------------------------------------------------------------------------
$GLOBALS['options']         = array();
$GLOBALS['attachment_urls'] = array();

ob_start();
do_action( 'wp_head' );
$head_fallback = ob_get_clean();
__t45_assert( 1 === substr_count( $head_fallback, '<link rel="icon"' ), 'wp_head fallback emits one Sagnis vector favicon link (from our callback).' );
__t45_assert( str_contains( $head_fallback, 'sagnis-favicon.svg' ) && str_contains( $head_fallback, 'type="image/svg+xml"' ), 'wp_head fallback links new micro-mark sagnis-favicon.svg with SVG MIME type.' );
__t45_assert( ! str_contains( $head_fallback, 'sagnis-icon.svg' ) && ! str_contains( $head_fallback, 'sagnis-icon-white.svg' ), 'wp_head fallback does not link the full-detail trace sagnis-icon.svg.' );

ob_start();
do_action( 'login_head' );
$login_fallback = ob_get_clean();
__t45_assert( str_contains( $login_fallback, 'sagnis-favicon.svg' ) && 1 === substr_count( $login_fallback, '<link rel="icon"' ), 'login_head also emits the crisp micro-mark SVG favicon.' );

$GLOBALS['options']['site_icon']   = 42;
$GLOBALS['attachment_urls'][42]   = $custom_url;
ob_start();
sagnis_add_vector_favicon();
__t45_assert( '' === ob_get_clean(), 'sagnis_add_vector_favicon emits nothing when an administrator uploaded a custom site icon.' );
__t45_assert( $custom_url === get_site_icon_url( 32 ), 'Core get_site_icon_url returns custom icon URL at 32px when custom icon is set.' );

// #41 guard still behaves for custom vs fallback site icons in admin bar.
$GLOBALS['options'] = array();
__t45_assert( false === sagnis_filter_admin_bar_show_site_icons( true ), 'Admin bar site icons disabled when no custom site icon exists (#41 regression guard).' );
$GLOBALS['options']['site_icon'] = 42;
__t45_assert( true === sagnis_filter_admin_bar_show_site_icons( true ), 'Admin bar site icons enabled when real custom icon exists (#41 behavior preserved).' );
__t45_assert( false === sagnis_filter_admin_bar_show_site_icons( false ), 'Admin bar filter respects incoming false (#41).' );

$GLOBALS['options'] = array();

// ---------------------------------------------------------------------------
// 5. Asset files, PNG IHDR dimensions, crisp solid fills, SVG validity & contrast.
// ---------------------------------------------------------------------------
foreach ( array( 'sagnis-favicon.svg', 'sagnis-admin-mark.svg' ) as $svg_name ) {
	__t45_assert( is_file( $assets_dir . $svg_name ), "Runtime asset {$svg_name} exists." );
}
foreach ( array( 16, 32, 48, 64 ) as $size ) {
	$file = $assets_dir . 'sagnis-icon-' . $size . '.png';
	__t45_assert( is_file( $file ), "Runtime PNG {$size}px exists." );
	$png  = file_get_contents( $file );
	__t45_assert( hex2bin( '89504e470d0a1a0a' ) === substr( $png, 0, 8 ), "{$size}px PNG has valid signature." );
	__t45_assert( $size === unpack( 'N', substr( $png, 16, 4 ) )[1] && $size === unpack( 'N', substr( $png, 20, 4 ) )[1], "{$size}px PNG IHDR width and height match filename size." );

	if ( 16 === $size || 32 === $size ) {
		// Decode uncompressed IDAT scanlines (filter byte 0 = None) to verify solid high-contrast fills.
		$pos     = 8;
		$idat    = '';
		while ( $pos + 8 <= strlen( $png ) ) {
			$len  = unpack( 'N', substr( $png, $pos, 4 ) )[1];
			$type = substr( $png, $pos + 4, 4 );
			if ( 'IDAT' === $type ) {
				$idat .= substr( $png, $pos + 8, $len );
			}
			$pos += 12 + $len;
		}
		$raw = gzuncompress( $idat );
		__t45_assert( is_string( $raw ) && strlen( $raw ) === $size * ( $size * 4 + 1 ), "{$size}px PNG IDAT decompresses to expected raw scanline size." );
		$forest_px = 0;
		$cream_px  = 0;
		for ( $y = 0; $y < $size; $y++ ) {
			$row = $y * ( $size * 4 + 1 );
			__t45_assert( 0 === ord( $raw[ $row ] ), "{$size}px PNG row {$y} uses filter None." );
			for ( $x = 0; $x < $size; $x++ ) {
				$o = $row + 1 + $x * 4;
				$r = ord( $raw[ $o ] );
				$g = ord( $raw[ $o + 1 ] );
				$b = ord( $raw[ $o + 2 ] );
				$a = ord( $raw[ $o + 3 ] );
				if ( $a > 240 && abs( $r - 47 ) < 12 && abs( $g - 93 ) < 12 && abs( $b - 58 ) < 12 ) {
					++$forest_px;
				}
				if ( $a > 240 && abs( $r - 245 ) < 8 && abs( $g - 241 ) < 8 && abs( $b - 232 ) < 8 ) {
					++$cream_px;
				}
			}
		}
		// Open branching tree has intentional negative space (fewer 100%-opaque core
		// pixels than a solid blob), but must still retain solid core strokes and a
		// dominant crisp cream tile. Thresholds are set above observed values with margin.
		$min_forest = 16 === $size ? 12 : 60;
		__t45_assert( $forest_px >= $min_forest, "{$size}px PNG contains solid forest tree core pixels (found {$forest_px}, expected >= {$min_forest})." );
		__t45_assert( $cream_px >= 70, "{$size}px PNG contains crisp cream tile pixels (found {$cream_px})." );
	}
}

$favicon_svg      = $assets_dir . 'sagnis-favicon.svg';
$admin_svg        = $assets_dir . 'sagnis-admin-mark.svg';
$favicon_xml      = simplexml_load_string( file_get_contents( $favicon_svg ) );
$admin_xml        = simplexml_load_string( file_get_contents( $admin_svg ) );
__t45_assert( false !== $favicon_xml && '0 0 32 32' === (string) $favicon_xml['viewBox'], 'Favicon SVG parses cleanly and has 0 0 32 32 viewBox.' );
__t45_assert( false !== $admin_xml && '0 0 32 32' === (string) $admin_xml['viewBox'], 'Admin mark SVG parses cleanly and has 0 0 32 32 viewBox.' );

$favicon_str = file_get_contents( $favicon_svg );
$admin_str   = file_get_contents( $admin_svg );
__t45_assert( ! str_contains( $favicon_str, '<text' ) && ! str_contains( $admin_str, '<text' ), 'Micro-mark SVGs contain no <text> elements.' );
__t45_assert( str_contains( $favicon_str, 'fill="#F5F1E8"' ) && str_contains( $favicon_str, 'fill="#2F5D3A"' ) && str_contains( $favicon_str, '<rect' ), 'Favicon SVG uses cream backing tile and forest tree palette tokens.' );
__t45_assert( str_contains( $admin_str, 'fill="#FFFFFF"' ) && ! str_contains( $admin_str, '<rect' ), 'Admin mark SVG is white mark on transparent background (no rect).' );

preg_match( '/<path d="([^"]+)"/', $favicon_str, $m );
$micro_d = $m[1] ?? '';
__t45_assert( strlen( $micro_d ) > 1000 && strlen( $micro_d ) < 15000, 'Micro-mark path is simplified (no 43KB trace linework).' );
__t45_assert( ! str_contains( $favicon_str, '<g transform=' ), 'Favicon SVG has no full-detail trace group.' );
$canonical_icon_str = file_get_contents( $assets_dir . 'sagnis-icon.svg' );
__t45_assert( strlen( $canonical_icon_str ) > 30000 && ! str_contains( $canonical_icon_str, '<rect' ), 'Canonical sagnis-icon.svg remains unchanged full-detail transparent trace.' );

function t45_contrast( $hex1, $hex2 ) {
	$lum = static function ( $hex ) {
		$rgb = array_map(
			static fn( $c ) => ( $c = hexdec( $c ) / 255 ) <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4,
			str_split( substr( $hex, 1 ), 2 )
		);
		return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
	};
	$l1 = $lum( $hex1 );
	$l2 = $lum( $hex2 );
	return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
}
__t45_assert( t45_contrast( '#2F5D3A', '#F5F1E8' ) >= 4.5, 'Forest tree on cream tile contrast ratio >= 4.5:1.' );
__t45_assert( t45_contrast( '#FFFFFF', '#3D2D22' ) >= 4.5, 'White admin mark on earth admin bar contrast ratio >= 4.5:1.' );

// ---------------------------------------------------------------------------
// 6. Admin bar logo uses simplified white micro-mark and pairs with home icon cleanly.
// ---------------------------------------------------------------------------
$bar        = new Fake_45_Admin_Bar();
$bar->nodes = array(
	'wp-logo' => (object) array(
		'id'    => 'wp-logo',
		'title' => 'WordPress',
		'href'  => 'https://example.test/wp-admin/about.php',
		'meta'  => array( 'menu_title' => 'About WordPress' ),
	),
);
sagnis_filter_admin_bar_menu( $bar );
$logo_title = $bar->get_node( 'wp-logo' )->title;
__t45_assert( str_contains( $logo_title, 'sagnis-admin-mark.svg' ) && str_contains( $logo_title, 'width="24"' ) && str_contains( $logo_title, 'height="24"' ), 'Admin bar wp-logo uses 24x24 sagnis-admin-mark.svg micro-mark.' );
__t45_assert( ! str_contains( $logo_title, 'sagnis-icon-white.svg' ) && ! str_contains( $logo_title, 'sagnis-icon.svg' ), 'Admin bar wp-logo no longer uses full-detail white trace icon.' );
__t45_assert( str_contains( $logo_title, 'About Sagnis' ), 'Admin bar logo retains accessible screen-reader label.' );

$admin_css = file_get_contents( __DIR__ . '/../../src/wp-admin/sagnis/assets/admin.css' );
__t45_assert( str_contains( $admin_css, '.sagnis-admin-bar-logo' ) && str_contains( $admin_css, 'background-color: #FFFFFF' ), 'admin.css styles logo size and keeps white backing tile for custom site icons (#41).' );

// Package manifest requires new runtime icon files.
$package_sh = file_get_contents( dirname( __DIR__, 2 ) . '/tools/sagnis/package.sh' );
foreach ( array( 'sagnis-favicon.svg', 'sagnis-admin-mark.svg', 'sagnis-icon-16.png', 'sagnis-icon-32.png', 'sagnis-icon-48.png', 'sagnis-icon-64.png' ) as $pkg_asset ) {
	__t45_assert( str_contains( $package_sh, '"wp-includes/sagnis/assets/' . $pkg_asset . '"' ), "package.sh required_files includes {$pkg_asset}." );
}

foreach ( array( 'wp-includes/sagnis/site-icon.php', 'wp-includes/sagnis/identity.php' ) as $rel ) {
	$src = file_get_contents( ABSPATH . $rel );
	__t45_assert( 0 === preg_match( '/\b(?:apply_filters|do_action|add_filter|add_action)\(\s*[\'"]sagnis_/', (string) $src ), "{$rel} adds no legacy sagnis_* custom hook tags." );
}

echo 'Sagnis issue #45 micro-mark icon tests passed (' . $GLOBALS['tests_run'] . " assertions).\n";
