<?php
/**
 * Standalone unit tests for issue #13 sample data, multisite mail, and install email identity.
 *
 * Run with: php tests/sagnis/issue13-tests.php
 */

define( 'ABSPATH', dirname( __DIR__, 2 ) . '/src/' );

$GLOBALS['wp_version'] = '7.2';
$GLOBALS['tests_run']  = 0;

function __test_assert( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, "Assertion failed: {$message}\n" );
		exit( 1 );
	}
	++$GLOBALS['tests_run'];
}

function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['registered_filters'][] = array( $tag, $callback, $priority, $accepted_args );
	return true;
}

function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $tag, $callback, $priority, $accepted_args );
}

function apply_filters( $tag, $value, ...$args ) {
	$matching = array();
	foreach ( $GLOBALS['registered_filters'] ?? array() as $entry ) {
		if ( $entry[0] === $tag ) {
			$matching[] = $entry;
		}
	}
	// Stable sort by priority.
	for ( $i = 1; $i < count( $matching ); $i++ ) {
		$cur = $matching[ $i ];
		$j   = $i - 1;
		while ( $j >= 0 && $matching[ $j ][2] > $cur[2] ) {
			$matching[ $j + 1 ] = $matching[ $j ];
			--$j;
		}
		$matching[ $j + 1 ] = $cur;
	}

	foreach ( $matching as $entry ) {
		$accepted  = isset( $entry[3] ) ? $entry[3] : 1;
		$call_args = array_merge( array( $value ), array_slice( $args, 0, max( 0, $accepted - 1 ) ) );
		$value     = call_user_func_array( $entry[1], $call_args );
	}
	return $value;
}

function remove_action( $tag, $callback ) {
	return true;
}

function remove_meta_box( $id, $screen, $context ) {}
function wp_enqueue_style( $handle, $src, $deps = array(), $version = null ) {}
function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}
function includes_url( $path = '' ) {
	return 'https://example.test/wp-includes/' . ltrim( $path, '/' );
}
function network_home_url( $path = '' ) {
	return 'https://example.test/' . ltrim( $path, '/' );
}
function is_multisite() {
	return ! empty( $GLOBALS['is_multisite'] );
}
function wp_installing( $installing = null ) {
	if ( null !== $installing ) {
		$GLOBALS['wp_installing'] = $installing;
	}
	return ! empty( $GLOBALS['wp_installing'] );
}
function __( $text, $domain = 'default' ) {
	unset( $domain );
	return apply_filters( 'gettext', $text, $text );
}
function _x( $text, $context, $domain = 'default' ) {
	unset( $context, $domain );
	return __( $text );
}
function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( __( $text, $domain ), ENT_QUOTES );
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}
function esc_html_e( $text ) {
	echo esc_html( $text );
}
function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}
function esc_attr_e( $text ) {
	echo esc_attr( $text );
}
function self_admin_url( $path = '' ) {
	return admin_url( $path );
}
function is_admin() {
	return true;
}
function wp_login_url() {
	return 'https://example.test/wp-login.php';
}
function update_site_option( $option, $value ) {
	$GLOBALS['site_options'][ $option ] = $value;
	return true;
}
function wp_add_inline_script( $handle, $data, $position = 'after' ) {}
function wp_json_encode( $value ) {
	return json_encode( $value, JSON_UNESCAPED_UNICODE );
}
function current_user_can( $capability ) {
	return false;
}
function wp_parse_url( $url ) {
	return parse_url( $url );
}
function wp_kses_post( $text ) {
	return $text;
}
function wp_next_scheduled( $hook ) {
	return false;
}
function wp_clear_scheduled_hook( $hook ) {}
function wp_get_wp_version() {
	global $wp_version;
	return $wp_version;
}

class WP_Error {
	private $code;
	public function __construct( $code = '', $message = '' ) {
		$this->code = $code;
	}
	public function get_error_code() {
		return $this->code;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function get_site_icon_url( $size = 512, $url = '' ) {
	return $url;
}
class Fake_Admin_Bar {}
function get_current_screen() {
	return null;
}

require ABSPATH . 'wp-includes/sagnis/bootstrap.php';

$registered_tags = array_column( $GLOBALS['registered_filters'], 0 );

// 1. Hook registration and argument contracts.
foreach ( array( 'gettext', 'sagnis.sample_comment_email', 'wp_installed_email', 'site_option_site_name', 'wp_mail', 'wp_mail_from_name' ) as $hook ) {
	__test_assert( in_array( $hook, $registered_tags, true ), "Hook {$hook} is registered." );
}
__test_assert( array() === array_intersect( array( 'wp_insert_post', 'save_post', 'wp_update_comment', 'edit_comment', 'after_db_upgrade', 'wp_upgrade' ), $registered_tags ), 'Sample data filters do not hook post/comment mutation or upgrade routines.' );

foreach ( $GLOBALS['registered_filters'] as $entry ) {
	if ( 'sagnis_filter_installed_email' === $entry[1] ) {
		__test_assert( 'wp_installed_email' === $entry[0] && 5 === $entry[3], 'wp_installed_email filter receives all 5 arguments.' );
	}
}

// 2. Sample content strings via simulated __() -> gettext pipeline.
$GLOBALS['pagenow'] = 'install.php';
$starter = __( 'Welcome to WordPress. This is your first post. Edit or delete it, then start writing!' );
__test_assert( 'Welcome to Sagnis. This is your first post. Edit or delete it, then start writing!' === $starter, 'Starter post body rebranded without altering markup/slug context.' );

$commenter = __( 'A WordPress Commenter' );
__test_assert( 'A Sagnis Commenter' === $commenter, 'Default comment author rebranded via __().' );

$comment_email = apply_filters( 'sagnis.sample_comment_email', 'wapuu@wordpress.example' );
__test_assert( 'commenter@sagnis.dev' === $comment_email && ! str_contains( $comment_email, 'wordpress' ), 'Sample comment email uses commenter@sagnis.dev.' );

$comment_url = esc_url( __( 'https://wordpress.org/' ) );
__test_assert( 'https://sagnis.dev/' === $comment_url, 'Sample comment URL uses https://sagnis.dev/ on install screen.' );

$page_tail = sprintf(
	__( 'As a new WordPress user, you should go to <a href="%s">your dashboard</a> to delete this page and create new pages for your content. Have fun!' ),
	admin_url()
);
__test_assert( str_starts_with( $page_tail, 'As a new Sagnis user,' ) && str_contains( $page_tail, '<a href="https://example.test/wp-admin/">your dashboard</a>' ), 'Sample Page body mentions Sagnis and keeps %s dashboard link.' );

// Multisite defaults branch uses 'Welcome to %s...' with network link, not 'Welcome to WordPress.'.
$ms_starter = sprintf( __( 'Welcome to %s. This is your first post. Edit or delete it, then start writing!' ), '<a href="https://example.test/">My Network</a>' );
__test_assert( ! str_contains( $ms_starter, 'WordPress' ) && str_contains( $ms_starter, '<a href="https://example.test/">My Network</a>' ), 'Multisite first post string uses network link and is WordPress-free.' );

// Outside installation, https://wordpress.org/ remains unchanged for non-install contexts.
$GLOBALS['pagenow'] = 'index.php';
__test_assert( 'https://wordpress.org/' === __( 'https://wordpress.org/' ), 'Exact https://wordpress.org/ URL is not changed on normal requests.' );
// wp_installing() context (e.g. multisite wpmu_create_blog) also scopes the URL without relying on pagenow.
$GLOBALS['wp_installing'] = true;
__test_assert( 'https://sagnis.dev/' === __( 'https://wordpress.org/' ), 'Sample comment URL switches during wp_installing() even on non-install.php scripts.' );
$GLOBALS['wp_installing'] = false;

// Unrelated strings and technical strings pass through unchanged.
__test_assert( 'WordPress compatibility 7.2' === sagnis_filter_sample_data_gettext( 'WordPress compatibility 7.2', 'WordPress compatibility 7.2' ), 'Technical compatibility strings are untouched by sample-data gettext.' );
__test_assert( 'Keep plugins WordPress-compatible' === sagnis_filter_sample_data_gettext( 'Keep plugins WordPress-compatible', 'Keep plugins WordPress-compatible' ), 'Arbitrary strings mentioning WordPress are not blanket-replaced.' );

// 3. wp_installed_email end-to-end filter output.
$core_email = array(
	'to'      => 'admin@example.test',
	'subject' => 'New WordPress Site',
	'message' => "Your new WordPress site has been successfully set up...\n--The WordPress Team\nhttps://wordpress.org/\n",
	'headers' => '',
);
$admin_user = (object) array( 'user_login' => 'admin', 'user_email' => 'admin@example.test' );
$email      = apply_filters( 'wp_installed_email', $core_email, $admin_user, 'My Site', 'https://example.test', 'secret' );
__test_assert( 'New Sagnis Site' === $email['subject'], 'Installation email subject is New Sagnis Site.' );
__test_assert( str_starts_with( $email['message'], 'Your new Sagnis site has been successfully set up at:' ), 'Installation email body begins with Your new Sagnis site.' );
__test_assert( str_contains( $email['message'], "--The Sagnis Team\nhttps://sagnis.org/" ), 'Installation email is signed --The Sagnis Team with https://sagnis.org/.' );
__test_assert( ! str_contains( $email['message'], 'WordPress' ) && ! str_contains( $email['subject'], 'WordPress' ), 'Installation email subject/body contain no WordPress branding.' );
__test_assert( str_contains( $email['message'], 'Username: admin' ) && str_contains( $email['message'], 'Password: secret' ) && str_contains( $email['message'], 'Log in here: https://example.test/wp-login.php' ), 'Installation email preserves credentials and login URL placeholders.' );
__test_assert( 'admin@example.test' === $email['to'] && '' === $email['headers'], 'Recipient and headers keys remain intact.' );

// Hook contract: custom plugin wp_installed_email filter at priority 30 can still filter after Sagnis (priority 20).
add_filter(
	'wp_installed_email',
	static function ( $mail ) {
		$mail['headers'] = 'X-Plugin: kept';
		return $mail;
	},
	30,
	1
);
$email_after_plugins = apply_filters( 'wp_installed_email', $core_email, $admin_user, 'My Site', 'https://example.test', 'secret' );
__test_assert( 'X-Plugin: kept' === $email_after_plugins['headers'] && 'New Sagnis Site' === $email_after_plugins['subject'], 'Plugin wp_installed_email filters at later priorities continue to run.' );

// 4. Multisite network site_name fallback and From header normalization.
__test_assert( 'Sagnis' === apply_filters( 'site_option_site_name', '', 'site_name', 1 ), 'Empty network site_name falls back to Sagnis instead of WordPress.' );
__test_assert( 'My Custom Network' === apply_filters( 'site_option_site_name', 'My Custom Network', 'site_name', 1 ), 'Non-empty network site_name is preserved.' );
__test_assert( false === apply_filters( 'site_option_site_name', false, 'site_name', 1 ), 'Non-string network option values are untouched.' );

$ms_headers = "From: \"WordPress\" <admin@example.test>\n" . 'Content-Type: text/plain; charset="UTF-8"' . "\n";
$atts       = apply_filters(
	'wp_mail',
	array(
		'to'      => 'newuser@example.test',
		'subject' => 'New Sagnis Site: Sub',
		'message' => 'Welcome',
		'headers' => $ms_headers,
	)
);
__test_assert( str_contains( $atts['headers'], "From: Sagnis <admin@example.test>\n" ), 'Multisite quoted From: "WordPress" header becomes From: Sagnis while keeping address.' );
__test_assert( str_contains( $atts['headers'], 'Content-Type: text/plain; charset="UTF-8"' ), 'Other headers such as Content-Type are preserved.' );
__test_assert( ! str_contains( $atts['headers'], 'WordPress' ), 'Normalized From header has no WordPress display name.' );

$unquoted = sagnis_filter_wp_mail_args( array( 'headers' => "Reply-To: a@b.test\r\nFrom: WordPress <x@y.test>\r\n" ) );
__test_assert( str_contains( $unquoted['headers'], 'From: Sagnis <x@y.test>' ) && str_contains( $unquoted['headers'], 'Reply-To: a@b.test' ), 'Unquoted From: WordPress and CRLF line endings handled.' );

$custom_from = array( 'headers' => "From: \"My Network\" <admin@example.test>\nFrom: \"Site Admin\" <admin@example.test>" );
__test_assert( $custom_from['headers'] === sagnis_filter_wp_mail_args( $custom_from )['headers'], 'Custom network and Site Admin From display names are left untouched.' );

$array_headers = sagnis_filter_wp_mail_args( array( 'headers' => array( 'From: "WordPress" <a@b.test>', 'X-Custom: 1' ) ) );
__test_assert( array( 'From: Sagnis <a@b.test>', 'X-Custom: 1' ) === $array_headers['headers'], 'Array-form headers are sanitized element-by-element.' );
__test_assert( array( 'headers' => '' ) === sagnis_filter_wp_mail_args( array( 'headers' => '' ) ), 'Empty headers string is handled cleanly.' );
__test_assert( array( 'to' => 'a@b.test' ) === sagnis_filter_wp_mail_args( array( 'to' => 'a@b.test' ) ), 'Missing headers key is handled cleanly.' );

__test_assert( 'Sagnis' === apply_filters( 'wp_mail_from_name', 'WordPress' ), 'wp_mail_from_name filter globally returns Sagnis.' );
__test_assert( 'Sagnis' === apply_filters( 'wp_mail_from_name', 'My Network' ), 'wp_mail_from_name normalizes multisite header-derived From name to Sagnis.' );

// Simulate core ms-functions.php From header construction when network site_name option is empty.
$stored_site_name = '';
$filtered_site_name = apply_filters( 'site_option_site_name', $stored_site_name, 'site_name', 1 );
$from_name = ( '' !== $filtered_site_name ) ? esc_html( $filtered_site_name ) : 'WordPress';
$core_ms_mail = apply_filters(
	'wp_mail',
	array(
		'to'      => 'newuser@example.test',
		'subject' => 'Welcome',
		'message' => 'Body',
		'headers' => "From: \"{$from_name}\" <admin@example.test>\nContent-Type: text/plain; charset=\"UTF-8\"\n",
	)
);
__test_assert( str_contains( $core_ms_mail['headers'], 'From: "Sagnis" <admin@example.test>' ) && ! str_contains( $core_ms_mail['headers'], 'WordPress' ), 'End-to-end ms-functions From header construction uses Sagnis when network site_name is empty.' );

echo 'Sagnis issue #13 tests passed (' . $GLOBALS['tests_run'] . " assertions).\n";
