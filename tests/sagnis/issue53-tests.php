<?php
/**
 * Standalone tests for SAGNIS_HIDE_BRANDING white-label mode (issue #53).
 *
 * Uses WordPress's real plugin.php / WP_Hook engine and runs each constant state
 * in a separate PHP child process so constant definitions never leak:
 *   php tests/sagnis/issue53-tests.php                # parent runner
 *   php tests/sagnis/issue53-tests.php --child=default
 *   php tests/sagnis/issue53-tests.php --child=falsy
 *   php tests/sagnis/issue53-tests.php --child=hidden
 */

/**
	 * Runs one isolated child process assertion suite.
	 *
	 * @param string $state One of default, falsy, or hidden.
	 */
	function sagnis_issue53_run_child( $state ) {
	define( 'ABSPATH', dirname( __DIR__, 2 ) . '/src/' );
	define( 'WPINC', 'wp-includes' );

	$GLOBALS['wp_version']        = '7.2';
	$GLOBALS['wp_current_filter'] = array();
	$GLOBALS['tests_run']         = 0;
	$GLOBALS['test_site_name']    = 'Test White Label Site';

	if ( 'hidden' === $state ) {
		define( 'SAGNIS_HIDE_BRANDING', true );
	} elseif ( 'falsy' === $state ) {
		define( 'SAGNIS_HIDE_BRANDING', false );
	}

	error_reporting( E_ALL );
	set_error_handler(
		static function ( $severity, $message, $file, $line ) {
			if ( !( error_reporting() & $severity ) ) {
				return false;
			}
			throw new ErrorException( $message, 0, $severity, $file, $line );
		}
	);

	function t53_assert( $cond, $message ) {
		if ( ! $cond ) {
			fwrite( STDERR, '[' . ( defined( 'SAGNIS_HIDE_BRANDING' ) && SAGNIS_HIDE_BRANDING ? 'hidden' : 'default' ) . "] Assertion failed: {$message}\n" );
			exit( 1 );
		}
		++$GLOBALS['tests_run'];
	}

	require ABSPATH . 'wp-includes/plugin.php';

	// Minimal WP runtime stubs for loading Sagnis bootstrap and invoking its callbacks.
	function is_admin() { return true; }
	function is_rtl() { return false; }
	function __( $text, $domain = 'default' ) { unset( $domain ); return $text; }
	function esc_html__( $text, $domain = 'default' ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_html_e( $text, $domain = 'default' ) { echo esc_html__( $text ); }
	function esc_attr_e( $text, $domain = 'default' ) { echo esc_html__( $text ); }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_url( $url ) { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); }
	function wp_kses_post( $html ) { return (string) $html; }
	function admin_url( $path = '' ) { return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' ); }
	function self_admin_url( $path = '' ) { return admin_url( $path ); }
	function home_url( $path = '' ) { return 'https://example.test/' . ltrim( (string) $path, '/' ); }
	function includes_url( $path = '' ) { return 'https://example.test/wp-includes/' . ltrim( (string) $path, '/' ); }
	function get_option( $name, $default_value = false ) {
		if ( 'blogname' === $name ) {
			return $GLOBALS['test_site_name'];
		}
		if ( 'site_icon' === $name ) {
			return 0;
		}
		return $default_value;
	}
	function get_bloginfo( $show = '', $filter = 'raw' ) {
		unset( $filter );
		if ( 'name' === $show ) {
			return $GLOBALS['test_site_name'];
		}
		if ( 'version' === $show ) {
			return $GLOBALS['wp_version'];
		}
		return '';
	}
	function get_site_icon_url( $size = 512, $url = '', $blog_id = 0 ) {
		return apply_filters( 'get_site_icon_url', $url, $size, $blog_id );
	}
	function get_site_option( $name, $default_value = false ) { return $default_value; }
	function update_site_option( $name, $value ) { return true; }
	function update_option( $name, $value, $autoload = null ) { return true; }
	function wp_next_scheduled( $hook ) { return false; }
	function wp_clear_scheduled_hook( $hook ) { return 1; }
	function wp_parse_url( $url ) { return parse_url( (string) $url ); }
	function wp_get_wp_version() { return $GLOBALS['wp_version']; }
	function current_user_can( $cap ) { return 'update_core' === $cap; }
	function remove_meta_box( $id, $screen, $context ) {}
	function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) { $GLOBALS['enqueued_styles'][ $handle ] = compact( 'src', 'deps', 'ver' ); }
	function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) {}
	function wp_add_inline_script( $handle, $data, $position = 'after' ) { return true; }
	function wp_json_encode( $value, $flags = 0, $depth = 512 ) { return json_encode( $value, $flags, $depth ); }
	function wp_admin_css_color( $key, $name, $url, $colors = array(), $icons = array() ) { return true; }
	function wp_add_privacy_policy_content( $plugin, $policy_text ) {}
	function get_site_transient( $name ) {
		return $GLOBALS['fake_site_transients'][ $name ] ?? false;
	}
	function set_site_transient( $name, $value, $expiration = 0 ) { $GLOBALS['fake_site_transients'][ $name ] = $value; return true; }
	function delete_site_transient( $name ) { unset( $GLOBALS['fake_site_transients'][ $name ] ); return true; }
	function wp_remote_get( $url, $args = array() ) {
		$GLOBALS['spy_http_calls']++;
		return new WP_Error( 'no_http_in_tests', 'HTTP disabled in tests' );
	}
	function is_wp_error( $thing ) { return $thing instanceof WP_Error; }

	class WP_Error {
		private $code;
		private $message;
		public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
	}

	class T53_Fake_Admin_Bar {
		public $nodes = array();
		private $supports_remove;

		public function __construct( $supports_remove = true ) {
			$this->supports_remove = $supports_remove;
			$this->nodes = array(
				'wp-logo'        => (object) array( 'id' => 'wp-logo', 'title' => 'WordPress', 'href' => 'about.php', 'meta' => array( 'menu_title' => 'About WordPress' ) ),
				'about'          => (object) array( 'id' => 'about', 'title' => 'About WordPress', 'href' => 'about.php' ),
				'contribute'     => (object) array( 'id' => 'contribute', 'title' => 'Contribute', 'href' => 'contribute.php' ),
				'documentation'  => (object) array( 'id' => 'documentation', 'title' => 'Documentation', 'href' => 'https://wordpress.org/documentation/' ),
				'support-forums' => (object) array( 'id' => 'support-forums', 'title' => 'Support', 'href' => 'https://wordpress.org/support/forums/' ),
				'site-name'      => (object) array( 'id' => 'site-name', 'title' => $GLOBALS['test_site_name'], 'href' => home_url( '/' ) ),
			);
		}
		public function get_node( $id ) { return $this->nodes[ $id ] ?? null; }
		public function add_node( $args ) {
			$existing = $this->nodes[ $args['id'] ] ?? (object) array();
			$this->nodes[ $args['id'] ] = (object) array_merge( (array) $existing, $args );
		}
		public function remove_node( $id ) {
			if ( $this->supports_remove ) {
				unset( $this->nodes[ $id ] );
			}
		}
		public function render() {
			$html = '<ul id="wp-admin-bar-root-default">';
			foreach ( $this->nodes as $id => $node ) {
				$href = isset( $node->href ) ? ' href="' . esc_url( $node->href ) . '"' : '';
				$html .= '<li id="wp-admin-bar-' . esc_attr( $id ) . '"><a class="ab-item"' . $href . '>' . $node->title . '</a></li>';
			}
			return $html . '</ul>';
		}
	}

	class T53_Fake_Screen {
		public $sidebar = '';
		private $tabs = array( 'help-content' => array( 'id' => 'help-content', 'title' => 'Content', 'content' => '<p>Boxes:</p>' ) );
		public function get_help_tab( $id ) { return $this->tabs[ $id ] ?? array(); }
		public function add_help_tab( $args ) { $this->tabs[ $args['id'] ] = $args; }
		public function set_help_sidebar( $html ) { $this->sidebar = $html; }
	}

	function get_current_screen() {
		static $screen = null;
		if ( null === $screen ) {
			$screen = new T53_Fake_Screen();
		}
		return $screen;
	}

	$GLOBALS['pagenow']         = 'index.php';
	$GLOBALS['spy_http_calls']  = 0;
	$GLOBALS['fake_site_transients'] = array();

	require ABSPATH . 'wp-includes/sagnis/bootstrap.php';
	do_action( 'admin_init' );

	// Site name / version constants remain untouched in every state.
	t53_assert( '7.2' === $GLOBALS['wp_version'], '$wp_version stays 7.2.' );
	t53_assert( '7.2' === wp_get_wp_version(), 'wp_get_wp_version() stays 7.2.' );
	t53_assert( '1.0.0-alpha.1' === SAGNIS_VERSION && '1.0.0-alpha.1' === sagnis_version(), 'SAGNIS_VERSION and sagnis_version() stay 1.0.0-alpha.1.' );

	// Update and call-home protections active in BOTH states (especially hidden).
	$core_offers = apply_filters( 'pre_site_transient_update_core', false );
	t53_assert( is_object( $core_offers ) && array() === $core_offers->updates && ! empty( $core_offers->sagnis_manual_only ), 'pre_site_transient_update_core returns empty manual-only offers.' );
	$http_block = apply_filters( 'pre_http_request', false, array(), 'https://api.wordpress.org/core/version-check/1.7/?version=7.2' );
	t53_assert( is_wp_error( $http_block ), 'Core version-check HTTP requests still blocked.' );
	$pkg_block = apply_filters( 'upgrader_pre_download', false, 'https://downloads.wordpress.org/release/wordpress-7.3.zip', null, array() );
	t53_assert( is_wp_error( $pkg_block ), 'Upstream core ZIP downloads still blocked.' );
	t53_assert( false === apply_filters( 'auto_update_core', true ), 'auto_update_core filter stays false.' );
	t53_assert( false === apply_filters( 'allow_major_auto_core_updates', true ) && false === apply_filters( 'allow_minor_auto_core_updates', true ) && false === apply_filters( 'allow_dev_auto_core_updates', true ), 'Core dev/minor/major auto-update filters stay false.' );
	$events_block = apply_filters( 'pre_http_request', false, array(), 'https://api.wordpress.org/events/1.0/' );
	t53_assert( is_wp_error( $events_block ) && 'sagnis_community_events_blocked' === $events_block->get_error_code(), 'Call-home minimization still blocks community events endpoint.' );
	$debug = sagnis_filter_debug_information( array( 'wp-core' => array( 'fields' => array( 'version' => array( 'label' => 'Version', 'value' => '7.2', 'debug' => '7.2' ) ) ) ) );
	t53_assert( isset( $debug['wp-core']['fields']['sagnis_version'] ) && '1.0.0-alpha.1' === $debug['wp-core']['fields']['sagnis_version']['value'], 'Site Health debug_information keeps sagnis_version diagnostic field.' );

	// Filter override works in both states (sagnis. namespace).
	$override_cb = static function ( $hidden ) { return ! $hidden; };
	add_filter( 'sagnis.branding_hidden', $override_cb );
	$flipped = sagnis_branding_hidden();
	remove_filter( 'sagnis.branding_hidden', $override_cb );
	$expected_hidden = ( 'hidden' === $state );
	t53_assert( $expected_hidden !== $flipped, 'sagnis.branding_hidden filter overrides constant state dynamically.' );
	t53_assert( $expected_hidden === sagnis_branding_hidden(), 'sagnis.branding_hidden removal restores constant-derived state.' );

	if ( 'hidden' !== $state ) {
		// Default (undefined or false) behavior must remain 100% Sagnis branded.
		t53_assert( false === sagnis_branding_hidden(), 'sagnis_branding_hidden() is false by default.' );
		t53_assert( 'https://sagnis.org' === apply_filters( 'login_headerurl', '' ), 'Login header URL points to Sagnis home by default.' );
		t53_assert( 'Sagnis' === apply_filters( 'login_headertext', 'WordPress' ), 'Login header text is Sagnis by default.' );
		t53_assert( str_ends_with( apply_filters( 'login_title', 'Log In &lsaquo; Test &#8212; WordPress', 'Log In' ), 'Sagnis' ), 'Login title ends with Sagnis.' );
		$body_classes = apply_filters( 'login_body_class', array( 'login' ), 'login' );
		t53_assert( ! in_array( 'login-white-label', $body_classes, true ), 'No white-label login body class by default.' );
		t53_assert( str_ends_with( apply_filters( 'admin_title', 'Dashboard &lsaquo; Test &#8212; WordPress', 'Dashboard' ), 'Sagnis' ), 'Admin title ends with Sagnis.' );
		t53_assert( str_contains( apply_filters( 'admin_footer_text', '' ), 'sagnis.org' ), 'Admin footer links to sagnis.org by default.' );
		t53_assert( str_contains( apply_filters( 'update_footer', '' ), 'Sagnis 1.0.0-alpha.1' ), 'Update footer shows Sagnis version by default.' );
		t53_assert( str_contains( apply_filters( 'update_right_now_text', '' ), 'Sagnis' ), 'update_right_now_text mentions Sagnis by default.' );
		t53_assert( 'Sagnis' === apply_filters( 'wp_mail_from_name', 'WordPress' ), 'Mail sender is Sagnis by default.' );
		t53_assert( str_contains( apply_filters( 'the_generator', '<meta name="generator" content="WordPress 7.2" />', 'xhtml' ), 'Sagnis 1.0.0-alpha.1' ), 'Generator meta advertises Sagnis by default.' );
		t53_assert( '' !== sagnis_filter_the_generator( '', 'rss2' ), 'RSS generator tag non-empty by default.' );

		$bar = new T53_Fake_Admin_Bar();
		sagnis_filter_admin_bar_menu( $bar );
		$bar_html = $bar->render();
		t53_assert( str_contains( $bar_html, 'sagnis-admin-mark.svg' ) && str_contains( $bar_html, 'SAGNIS.md' ), 'Admin bar renders Sagnis logo and Sagnis links by default.' );

		t53_assert( true === apply_filters( 'sagnis.replace_about_body', false ), 'About replacement enabled by default.' );
		ob_start();
		do_action( 'sagnis.render_about_body' );
		$about_html = ob_get_clean();
		t53_assert( str_contains( $about_html, 'About Sagnis' ) && str_contains( $about_html, 'sagnis.org' ) && str_contains( $about_html, 'sagnis-logo.svg' ), 'Default About page renders Sagnis branded content.' );

		ob_start();
		sagnis_render_welcome_panel();
		$welcome_html = ob_get_clean();
		t53_assert( str_contains( $welcome_html, 'Welcome to Sagnis!' ) && str_contains( $welcome_html, 'sagnis-logo-white.svg' ), 'Default welcome panel renders Sagnis logo and heading.' );

		$GLOBALS['pagenow'] = 'index.php';
		t53_assert( 'Welcome to your Sagnis Dashboard!' === apply_filters( 'gettext', 'Welcome to your WordPress Dashboard!', 'Welcome to your WordPress Dashboard!' ), 'Dashboard help title says Sagnis by default.' );
		sagnis_dashboard_help_hooks();
		t53_assert( str_contains( get_current_screen()->sidebar, 'Sagnis Documentation' ), 'Dashboard help sidebar has Sagnis docs by default.' );

		$GLOBALS['pagenow'] = 'credits.php';
		t53_assert( 'About Sagnis' === sagnis_filter_about_nav_gettext( 'What&#8217;s New', 'What&#8217;s New' ), 'Credits first nav tab says About Sagnis by default.' );

		$GLOBALS['pagenow'] = 'update-core.php';
		ob_start();
		sagnis_core_update_policy_notice();
		$updates_html = ob_get_clean();
		t53_assert( str_contains( $updates_html, 'Sagnis Core Updates' ) && str_contains( $updates_html, 'sagnis.org' ) === false, 'Updates card renders default Sagnis release card.' );
		t53_assert( 'Sagnis Updates' === apply_filters( 'gettext', 'WordPress Updates', 'WordPress Updates' ), 'Updates heading says Sagnis Updates by default.' );

		t53_assert( str_contains( sagnis_filter_site_icon_url( 'https://example.test/wp-includes/images/w-logo-gray-white-bg.svg', 32, 0 ), 'sagnis-icon-32.png' ), 'Fallback favicon returns Sagnis icon by default.' );
		ob_start();
		sagnis_add_vector_favicon();
		t53_assert( str_contains( ob_get_clean(), 'sagnis-favicon.svg' ), 'Vector favicon emitted by default.' );

		echo 'issue53 child [' . $state . '] passed (' . $GLOBALS['tests_run'] . " assertions).\n";
		return;
	}

	// ---------------------------------------------------------------------
	// HIDDEN state assertions: neutral, site-branded surfaces, zero promo links.
	// ---------------------------------------------------------------------
	t53_assert( true === sagnis_branding_hidden(), 'sagnis_branding_hidden() is true when constant is true.' );
	$assert_clean = static function ( $label, $html ) {
		t53_assert( false === stripos( $html, 'sagnis.org' ), "{$label}: no sagnis.org URLs." );
		t53_assert( false === stripos( $html, 'github.com/sagnis' ), "{$label}: no github.com/sagnis URLs." );
		t53_assert( false === stripos( $html, 's.w.org' ), "{$label}: no s.w.org URLs." );
		t53_assert( false === stripos( $html, 'sagnis-logo' ) && false === stripos( $html, 'sagnis-icon' ) && false === stripos( $html, 'sagnis-admin-mark' ) && false === stripos( $html, '<img' ), "{$label}: no Sagnis logo/icon image markup." );
		$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		t53_assert( 0 === preg_match( '/sagnis/i', $text ), "{$label}: no Sagnis word in visible text." );
	};

	// Login.
	$login_url = apply_filters( 'login_headerurl', 'https://sagnis.org' );
	$login_text = apply_filters( 'login_headertext', 'Sagnis' );
	$login_title = apply_filters( 'login_title', 'Log In &lsaquo; Test White Label Site &#8212; WordPress', 'Log In' );
	$login_classes = apply_filters( 'login_body_class', array( 'login', 'login-action-login' ), 'login' );
	t53_assert( 'https://example.test/' === $login_url, 'Login header URL is site home when hidden.' );
	t53_assert( 'Test White Label Site' === $login_text, 'Login header text is site name when hidden.' );
	t53_assert( ! str_contains( $login_title, 'Sagnis' ) && ! str_contains( $login_title, 'WordPress' ) && str_contains( $login_title, 'Test White Label Site' ), 'Login title neutral with site name when hidden.' );
	t53_assert( in_array( 'login-white-label', $login_classes, true ), 'login-white-label body class added when hidden.' );
	$login_html = '<!DOCTYPE html><html><head><title>' . $login_title . '</title></head><body class="' . esc_attr( implode( ' ', $login_classes ) ) . '"><div id="login"><h1 role="presentation" class="wp-login-logo"><a href="' . esc_url( $login_url ) . '">' . esc_html( $login_text ) . '</a></h1></div></body></html>';
	$assert_clean( 'Login markup', $login_html );
	$login_css = file_get_contents( ABSPATH . 'wp-includes/sagnis/assets/login.css' );
	t53_assert( str_contains( $login_css, 'body.login.login-white-label h1 a' ) && preg_match( '/body\.login\.login-white-label h1 a\s*\{[^}]*background-image:\s*none;[^}]*height:\s*auto;[^}]*text-indent:\s*0;/s', $login_css ), 'login.css white-label rule clears logo background-image and restores text flow.' );

	// Favicon: fallback omitted, custom uploaded icon preserved.
	t53_assert( '' === sagnis_filter_site_icon_url( 'https://example.test/wp-includes/images/w-logo-gray-white-bg.svg', 32, 0 ), 'Fallback favicon URL omitted when hidden.' );
	t53_assert( 'https://example.test/uploads/custom.png' === sagnis_filter_site_icon_url( 'https://example.test/uploads/custom.png', 32, 0 ), 'Custom uploaded site icon still returned when hidden.' );
	ob_start();
	sagnis_add_vector_favicon();
	t53_assert( '' === ob_get_clean(), 'Sagnis vector favicon suppressed when hidden.' );

	// Admin bar (both remove_node and fallback without remove_node).
	$bar = new T53_Fake_Admin_Bar( true );
	sagnis_filter_admin_bar_menu( $bar );
	t53_assert( null === $bar->get_node( 'about' ) && null === $bar->get_node( 'contribute' ) && null === $bar->get_node( 'documentation' ), 'Sagnis admin bar submenu nodes removed when hidden.' );
	t53_assert( 'Dashboard' === $bar->get_node( 'wp-logo' )->title && false !== strpos( $bar->get_node( 'wp-logo' )->href, '/wp-admin/' ), 'Admin bar wp-logo node is neutral Dashboard link.' );
	$assert_clean( 'Admin bar (remove_node)', $bar->render() );
	$bar_fallback = new T53_Fake_Admin_Bar( false );
	sagnis_filter_admin_bar_menu( $bar_fallback );
	$assert_clean( 'Admin bar (no remove_node fallback)', $bar_fallback->render() );

	// Browser titles & footer text.
	$admin_title = apply_filters( 'admin_title', 'Dashboard &lsaquo; Test White Label Site &#8212; WordPress', 'Dashboard' );
	t53_assert( ! str_contains( $admin_title, 'Sagnis' ) && str_contains( $admin_title, 'Dashboard' ), 'Admin title neutral without Sagnis.' );
	$assert_clean( 'Admin title', $admin_title );
	$footer_text = apply_filters( 'admin_footer_text', '' );
	t53_assert( str_contains( $footer_text, 'Test White Label Site' ), 'Admin footer shows site name when hidden.' );
	$assert_clean( 'Admin footer text', $footer_text );
	$update_footer = apply_filters( 'update_footer', 'Version 7.2' );
	t53_assert( '' === $update_footer, 'update_footer empty when hidden.' );
	$right_now = sprintf( apply_filters( 'update_right_now_text', '' ), '7.2', 'Twenty Twenty-Nine' );
	t53_assert( str_contains( $right_now, '7.2' ) && str_contains( $right_now, 'Twenty Twenty-Nine' ) && ! str_contains( $right_now, '%' ), 'update_right_now_text substitutes version and theme cleanly.' );
	$assert_clean( 'update_right_now_text', $right_now );

	// Generator meta omitted across formats; sagnis.the_generator still fires.
	$gen_inputs = array(
		array( '<meta name="generator" content="WordPress 7.2">', 'html' ),
		array( '<meta name="generator" content="WordPress 7.2" />', 'xhtml' ),
		array( '<generator>https://wordpress.org/?v=7.2</generator>', '' ),
		array( '<generator uri="https://wordpress.org/" version="7.2">WordPress</generator>', '' ),
		array( '<admin:generatorAgent rdf:resource="https://wordpress.org/?v=7.2" />', '' ),
		array( '<!-- generator="WordPress/7.2" -->', '' ),
	);
	$saw_sagnis_hook = 0;
	$sagnis_gen_cb = static function ( $gen, $type, $core_type ) use ( &$saw_sagnis_hook ) {
		$saw_sagnis_hook++;
		t53_assert( '' === $gen, 'sagnis.the_generator receives empty markup string when hidden.' );
		return $gen;
	};
	add_filter( 'sagnis.the_generator', $sagnis_gen_cb, 10, 3 );
	foreach ( $gen_inputs as $case ) {
		$out = apply_filters( 'the_generator', $case[0], $case[1] );
		t53_assert( '' === $out, 'the_generator pipeline outputs empty string for hidden type ' . $case[1] . '.' );
	}
	remove_filter( 'sagnis.the_generator', $sagnis_gen_cb, 10 );
	t53_assert( count( $gen_inputs ) === $saw_sagnis_hook, 'sagnis.the_generator hook still fires when branding hidden.' );
	t53_assert( 'WXR-ORIG' === sagnis_filter_the_generator( 'WXR-ORIG', 'export' ), 'WXR export generator left intact when hidden.' );

	// Mail sender.
	t53_assert( 'Test White Label Site' === apply_filters( 'wp_mail_from_name', 'WordPress' ), 'wp_mail_from_name uses blogname when hidden.' );

	// About page via registered hooks.
	t53_assert( true === apply_filters( 'sagnis.replace_about_body', false ), 'About body still replaced via sagnis.replace_about_body (never stock upstream body).' );
	ob_start();
	do_action( 'sagnis.render_about_body' );
	$about_html = ob_get_clean();
	$assert_clean( 'About page', $about_html );
	t53_assert( str_contains( $about_html, 'wrap about__container sagnis-about' ) && str_contains( $about_html, '1.0.0-alpha.1' ) && str_contains( $about_html, '7.2' ), 'Neutral About keeps layout wrapper and shows release and compatibility versions.' );
	t53_assert( str_contains( $about_html, 'license.txt' ) && str_contains( $about_html, admin_url( 'credits.php' ) ) && str_contains( $about_html, admin_url( 'freedoms.php' ) ) && str_contains( $about_html, 'General Public License' ), 'Neutral About links to license.txt, Credits, Freedoms and states GPL license.' );
	$GLOBALS['pagenow'] = 'credits.php';
	t53_assert( 'About' === sagnis_filter_about_nav_gettext( 'What&#8217;s New', 'What&#8217;s New' ), 'Credits nav tab label is About when hidden.' );
	$GLOBALS['pagenow'] = 'freedoms.php';
	t53_assert( 'About' === sagnis_filter_about_nav_gettext( 'What&#8217;s New', 'What&#8217;s New' ), 'Freedoms nav tab label is About when hidden.' );

	// Dashboard welcome panel via welcome_panel action.
	ob_start();
	do_action( 'welcome_panel' );
	$welcome_html = ob_get_clean();
	$assert_clean( 'Welcome panel', $welcome_html );
	t53_assert( str_contains( $welcome_html, 'Welcome to Test White Label Site' ) && str_contains( $welcome_html, admin_url( 'post-new.php' ) ) && str_contains( $welcome_html, admin_url( 'update-core.php' ) ), 'Neutral welcome panel shows site name and local admin links.' );

	// Dashboard contextual help and sidebar.
	$GLOBALS['pagenow'] = 'index.php';
	$help_strings = array(
		'Welcome to your WordPress Dashboard!',
		'The Dashboard is the first place you will come to every time you log into your site. It is where you will find all your WordPress tools. If you need help, just click the &#8220;Help&#8221; tab above the screen title.',
		'Links in the Toolbar at the top of the screen connect your dashboard and the front end of your site, and provide access to your profile and helpful WordPress information.',
		'<strong>At a Glance</strong> &mdash; Displays a summary of the content on your site and identifies which theme and version of WordPress you are using.',
	);
	foreach ( $help_strings as $src ) {
		$out = apply_filters( 'gettext', $src, $src );
		t53_assert( $out !== $src || 'Welcome to your WordPress Dashboard!' !== $src, 'Dashboard help string mapped when hidden.' );
		$assert_clean( 'Dashboard help string', $out );
	}
	sagnis_dashboard_help_hooks();
	$assert_clean( 'Dashboard help sidebar', get_current_screen()->sidebar );
	t53_assert( str_contains( get_current_screen()->sidebar, admin_url( 'about.php' ) ), 'Dashboard help sidebar uses local About link.' );

	// Updates screen: notice card and gettext labels.
	$GLOBALS['pagenow'] = 'update-core.php';
	$GLOBALS['fake_site_transients']['sagnis_github_core_releases'] = array( 'ok' => false, 'latest' => null, 'http_code' => 404, 'checked_at' => time() );
	ob_start();
	sagnis_core_update_policy_notice();
	$updates_html = ob_get_clean();
	$assert_clean( 'Updates card (fallback state)', $updates_html );
	t53_assert( str_contains( $updates_html, 'Manual Core Updates' ) && str_contains( $updates_html, '1.0.0-alpha.1' ) && str_contains( $updates_html, '7.2' ), 'Updates card keeps version facts.' );
	t53_assert( false !== stripos( strip_tags( $updates_html ), 'manual' ), 'Updates card explicitly states updates are manual.' );

	// With cached release: functional GitHub Releases download links allowed and neutrally labeled.
	$GLOBALS['fake_site_transients']['sagnis_github_core_releases'] = array(
		'ok'         => true,
		'latest'     => array(
			'version'      => '9.9.9-test',
			'tag'          => 'v9.9.9-test',
			'prerelease'   => true,
			'notes_url'    => 'https://github.com/sagnis/sagnis-dev/releases/tag/v9.9.9-test',
			'zip_url'      => 'https://github.com/sagnis/sagnis-dev/releases/download/v9.9.9-test/sagnis-9.9.9-test.zip',
			'zip_name'     => 'sagnis-9.9.9-test.zip',
			'checksum_url' => 'https://github.com/sagnis/sagnis-dev/releases/download/v9.9.9-test/sagnis-9.9.9-test.zip.sha256',
		),
		'sha256'     => str_repeat( 'ab', 32 ),
		'http_code'  => 200,
		'checked_at' => 1700000000,
	);
	ob_start();
	sagnis_core_update_policy_notice();
	$updates_cached_html = ob_get_clean();
	t53_assert( false === stripos( $updates_cached_html, 'sagnis.org' ) && false === stripos( $updates_cached_html, '<img' ) && 0 === preg_match( '/sagnis/i', html_entity_decode( strip_tags( $updates_cached_html ), ENT_QUOTES, 'UTF-8' ) ), 'Cached Updates card has no sagnis.org links, images, or Sagnis text.' );
	preg_match_all( '/href="([^"]+)"/', $updates_cached_html, $hrefs );
	foreach ( $hrefs[1] as $href ) {
		if ( false !== stripos( $href, 'github.com' ) ) {
			t53_assert( str_starts_with( html_entity_decode( $href, ENT_QUOTES ), 'https://github.com/sagnis/sagnis-dev/releases/download/' ), 'Only direct GitHub Releases download asset URLs retained on Updates card: ' . $href );
		}
	}
	t53_assert( str_contains( $updates_cached_html, '>Download release ZIP</a>' ), 'ZIP download button uses neutral label.' );

	$u_map = array(
		'WordPress Updates',
		'Current version: %s',
		'You have the latest version of WordPress.',
		'This site will not receive automatic updates for new versions of WordPress.',
	);
	foreach ( $u_map as $src ) {
		$out = apply_filters( 'gettext', $src, $src );
		$assert_clean( 'Updates gettext', $out );
	}
	$current_line = apply_filters( 'gettext', 'Current version: %s', 'Current version: %s' );
	t53_assert( 1 === substr_count( $current_line, '%s' ), 'Current version gettext keeps single %s placeholder.' );
	$docs_src = '<a href="https://wordpress.org/documentation/article/dashboard-updates-screen/">Documentation on Updating WordPress</a>';
	$docs_out = apply_filters( 'gettext', $docs_src, $docs_src );
	t53_assert( $docs_src === $docs_out, 'Updates docs link keeps upstream documentation rather than Sagnis docs when hidden.' );

	// Zero outbound HTTP requests triggered by release status fallback reads.
	t53_assert( 0 === $GLOBALS['spy_http_calls'], 'No HTTP calls triggered by update notice rendering in tests.' );

	echo 'issue53 child [hidden] passed (' . $GLOBALS['tests_run'] . " assertions).\n";
}

if ( PHP_SAPI === 'cli' && isset( $argv[1] ) && str_starts_with( $argv[1], '--child=' ) ) {
	sagnis_issue53_run_child( substr( $argv[1], strlen( '--child=' ) ) );
	exit( 0 );
}

// Parent runner: spawn isolated child processes for each constant state.
$php_bin = PHP_BINARY;
$script  = __FILE__;
$total   = 0;
$failed  = false;

foreach ( array( 'default', 'falsy', 'hidden' ) as $state ) {
	$cmd = escapeshellarg( $php_bin ) . ' ' . escapeshellarg( $script ) . ' --child=' . escapeshellarg( $state );
	$output    = array();
	$exit_code = 0;
	exec( $cmd . ' 2>&1', $output, $exit_code );
	$text = implode( "\n", $output );
	echo $text . "\n";
	if ( 0 !== $exit_code || ! preg_match( '/passed \((\d+) assertions\)/', $text, $m ) ) {
		fwrite( STDERR, "Child state '{$state}' failed (exit {$exit_code}).\n" );
		$failed = true;
	} else {
		$total += (int) $m[1];
	}
}

if ( $failed ) {
	exit( 1 );
}

echo 'Sagnis issue #53 white-label tests passed (' . $total . " total assertions across default, falsy, and hidden child processes).\n";
