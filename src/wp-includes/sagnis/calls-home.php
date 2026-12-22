<?php
/**
 * Sagnis outbound WordPress.org call-home minimization and request gates.
 *
 * Hooks-first policy for issue #11:
 * - Rewrites User-Agent and strips identifying headers on all wordpress.org requests.
 * - Minimizes plugin/theme update-check payloads to Version + active slugs, en_US locales,
 *   and strips update_stats unless explicitly opted in via filter.
 * - Blocks narrow, non-essential WordPress.org endpoints (checksums, community events,
 *   Serve Happy, Browse Happy, core translations API and core translation packages,
 *   news feeds). Plugin/theme update checks, info APIs, packages, and downloads are
 *   never blocked here (core version-check blocking remains in core-updates.php).
 * - Replaces the Serve Happy remote check with a local, documented PHP version policy.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determines whether a hostname belongs to wordpress.org or a subdomain.
 *
 * @param string $host Hostname.
 * @return bool
 */
function sagnis_calls_home_is_wporg_host( $host ) {
	$host = strtolower( (string) $host );
	return 'wordpress.org' === $host || str_ends_with( $host, '.wordpress.org' );
}

/**
 * Returns the clean Sagnis User-Agent used for WordPress.org requests.
 *
 * Contains no site URL (home_url/site_url) and no visitor browser fingerprint.
 *
 * @return string
 */
function sagnis_calls_home_user_agent() {
	$default = sprintf(
		'Sagnis/%s (WordPress/%s compat)',
		sagnis_version(),
		sagnis_wordpress_compatibility_version()
	);

	$ua = (string) apply_filters( 'sagnis_calls_home_user_agent', $default );
	// Never allow a URL to sneak back into the WordPress.org User-Agent via filters.
	if ( str_contains( $ua, '://' ) ) {
		return $default;
	}

	return $ua;
}

/**
 * Rewrites the default WP_Http User-Agent on WordPress.org requests.
 *
 * Runs on http_headers_useragent after core sets WordPress/<ver>; <home_url>.
 * Non-WordPress.org User-Agents are returned unchanged.
 *
 * @param string $user_agent Default User-Agent.
 * @param string $url        Request URL.
 * @return string
 */
function sagnis_filter_wporg_default_user_agent( $user_agent, $url = '' ) {
	$parts = wp_parse_url( (string) $url );
	$host  = isset( $parts['host'] ) ? (string) $parts['host'] : '';

	if ( sagnis_calls_home_is_wporg_host( $host ) ) {
		return sagnis_calls_home_user_agent();
	}

	return $user_agent;
}

/**
 * Filters translations metadata in update-check bodies down to en_US entries only.
 *
 * Supports both map shapes core produces: textdomain => locale => data and lists
 * of entries with a 'language' key. Everything non-en_US is dropped.
 *
 * @param string $translations_json JSON-encoded translations body field.
 * @return string JSON-encoded en_US-only translations map.
 */
function sagnis_minimize_update_translations( $translations_json ) {
	$decoded = json_decode( (string) $translations_json, true );
	$clean   = array();

	if ( is_array( $decoded ) ) {
		foreach ( $decoded as $key => $value ) {
			if ( 'en_US' === (string) $key ) {
				$clean['en_US'] = $value;
				continue;
			}

			if ( is_array( $value ) ) {
				// Nested textdomain => ( locale => headers | list of language entries ).
				$sub = array();
				foreach ( $value as $sub_key => $sub_value ) {
					if ( 'en_US' === (string) $sub_key ) {
						$sub['en_US'] = $sub_value;
					} elseif ( is_array( $sub_value ) && isset( $sub_value['language'] ) && 'en_US' === (string) $sub_value['language'] ) {
						$sub[] = $sub_value;
					}
				}
				if ( ! empty( $sub ) ) {
					$clean[ $key ] = $sub;
				}
			}
		}
	}

	return wp_json_encode( $clean );
}

/**
 * Minimizes the plugin update-check request body.
 *
 * Live API verification (api.wordpress.org/plugins/update-check/1.1/) confirmed that
 * Version-only plugin entries return available updates for BOTH active and inactive
 * plugins, and that sending UpdateURI causes the API to skip a WordPress.org plugin.
 * Custom UpdateURI plugins continue to be handled by core's local update_plugins_{$hostname}
 * filters, which read from core's unmodified local $plugins array.
 *
 * @param array $body HTTP POST body array.
 * @return array Minimized POST body.
 */
function sagnis_minimize_plugin_update_body( $body ) {
	$decoded = json_decode( (string) ( $body['plugins'] ?? '' ), true );
	if ( is_array( $decoded ) ) {
		$plugins = array();
		if ( isset( $decoded['plugins'] ) && is_array( $decoded['plugins'] ) ) {
			foreach ( $decoded['plugins'] as $file => $data ) {
				if ( is_array( $data ) ) {
					$plugins[ (string) $file ] = array(
						'Version' => (string) ( $data['Version'] ?? '' ),
					);
				}
			}
		}

		$payload = array( 'plugins' => $plugins );
		if ( isset( $decoded['active'] ) && is_array( $decoded['active'] ) ) {
			$payload['active'] = array_values( array_map( 'strval', $decoded['active'] ) );
		}
		$body['plugins'] = wp_json_encode( $payload );
	}

	$body['locale']       = wp_json_encode( array( 'en_US' ) );
	$body['translations'] = sagnis_minimize_update_translations( $body['translations'] ?? '' );

	$allow_stats = (bool) apply_filters( 'sagnis_allow_plugin_theme_update_stats', false, 'plugins' );
	if ( ! $allow_stats ) {
		unset( $body['update_stats'] );
	}

	return $body;
}

/**
 * Minimizes the theme update-check request body.
 *
 * Live API verification (api.wordpress.org/themes/update-check/1.1/) confirmed that
 * Version-only theme entries keyed by stylesheet return updates (and custom unknown
 * theme keys do not interfere with other themes).
 *
 * @param array $body HTTP POST body array.
 * @return array Minimized POST body.
 */
function sagnis_minimize_theme_update_body( $body ) {
	$decoded = json_decode( (string) ( $body['themes'] ?? '' ), true );
	if ( is_array( $decoded ) ) {
		$themes = array();
		if ( isset( $decoded['themes'] ) && is_array( $decoded['themes'] ) ) {
			foreach ( $decoded['themes'] as $stylesheet => $data ) {
				if ( is_array( $data ) ) {
					$themes[ (string) $stylesheet ] = array(
						'Version' => (string) ( $data['Version'] ?? '' ),
					);
				}
			}
		}

		$payload = array( 'themes' => $themes );
		if ( isset( $decoded['active'] ) && is_string( $decoded['active'] ) ) {
			$payload['active'] = $decoded['active'];
		}
		$body['themes'] = wp_json_encode( $payload );
	}

	$body['locale']       = wp_json_encode( array( 'en_US' ) );
	$body['translations'] = sagnis_minimize_update_translations( $body['translations'] ?? '' );

	$allow_stats = (bool) apply_filters( 'sagnis_allow_plugin_theme_update_stats', false, 'themes' );
	if ( ! $allow_stats ) {
		unset( $body['update_stats'] );
	}

	return $body;
}

/**
 * Sanitizes HTTP args for WordPress.org requests at priority 20 (after identity.php at 10).
 *
 * - Replaces User-Agent (including 'Sagnis/x; WordPress/y; home_url' from identity.php and
 *   core's WordPress/x; home_url) with a clean non-URL Sagnis User-Agent on *.wordpress.org.
 * - Removes wp_install and wp_blog headers case-insensitively.
 * - Minimizes plugin/theme update-check bodies and translation API locale metadata.
 *
 * @param array  $parsed_args HTTP request arguments.
 * @param string $url         Request URL.
 * @return array
 */
function sagnis_filter_wporg_http_request_args( $parsed_args, $url ) {
	if ( ! is_array( $parsed_args ) ) {
		return $parsed_args;
	}

	$parts = wp_parse_url( (string) $url );
	$host  = strtolower( isset( $parts['host'] ) ? (string) $parts['host'] : '' );
	$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '';

	if ( ! sagnis_calls_home_is_wporg_host( $host ) ) {
		return $parsed_args;
	}

	$clean_ua                       = sagnis_calls_home_user_agent();
	$parsed_args['user-agent']      = $clean_ua;

	if ( isset( $parsed_args['headers'] ) && is_array( $parsed_args['headers'] ) ) {
		foreach ( array_keys( $parsed_args['headers'] ) as $header_key ) {
			$lower = strtolower( (string) $header_key );
			if ( 'wp_install' === $lower || 'wp_blog' === $lower ) {
				unset( $parsed_args['headers'][ $header_key ] );
			} elseif ( 'user-agent' === $lower ) {
				$parsed_args['headers'][ $header_key ] = $clean_ua;
			}
		}
	}

	if ( 'api.wordpress.org' === $host && isset( $parsed_args['body'] ) && is_array( $parsed_args['body'] ) ) {
		if ( str_starts_with( $path, '/plugins/update-check/' ) ) {
			$parsed_args['body'] = sagnis_minimize_plugin_update_body( $parsed_args['body'] );
		} elseif ( str_starts_with( $path, '/themes/update-check/' ) ) {
			$parsed_args['body'] = sagnis_minimize_theme_update_body( $parsed_args['body'] );
		} elseif ( preg_match( '#^/translations/(?:plugins|themes)/1\.0/#', $path ) ) {
			$clean_body = array( 'locale' => 'en_US' );
			foreach ( array( 'wp_version', 'version', 'slug' ) as $key ) {
				if ( isset( $parsed_args['body'][ $key ] ) && is_scalar( $parsed_args['body'][ $key ] ) ) {
					$clean_body[ $key ] = (string) $parsed_args['body'][ $key ];
				}
			}
			$parsed_args['body'] = $clean_body;
		}
	}

	return $parsed_args;
}

/**
 * Determines whether the current request is an administrator viewing Import.
 *
 * Used to allow core/importers/1.1 only on the Import screen and never on cron,
 * AJAX, or background page loads.
 *
 * @return bool
 */
function sagnis_calls_home_is_import_screen_request() {
	if ( function_exists( 'is_admin' ) && ! is_admin() ) {
		return false;
	}

	if ( ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return false;
	}

	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return false;
	}

	if ( function_exists( 'sagnis_current_script_basename' ) ) {
		$script = sagnis_current_script_basename();
	} else {
		global $pagenow;
		$script = isset( $pagenow ) ? (string) $pagenow : '';
	}

	if ( 'import.php' !== $script ) {
		return false;
	}

	if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'import' ) ) {
		return false;
	}

	return true;
}

/**
 * Blocks narrow non-essential WordPress.org HTTP endpoints.
 *
 * Registered at priority 20 so it never conflicts with core-updates.php (priority 10,
 * which handles /core/version-check). Never blocks /plugins/update-check,
 * /themes/update-check, /plugins/info, /themes/info, or package downloads on
 * downloads.wordpress.org (only /translation/core/ paths are blocked).
 *
 * @param false|array|WP_Error $pre         Preemptive HTTP response.
 * @param array                $parsed_args HTTP request arguments.
 * @param string               $url         Request URL.
 * @return false|array|WP_Error
 */
function sagnis_block_unnecessary_wporg_http_requests( $pre, $parsed_args, $url ) {
	unset( $parsed_args );

	if ( false !== $pre || ! is_string( $url ) || '' === $url ) {
		return $pre;
	}

	$parts = wp_parse_url( $url );
	$host  = strtolower( isset( $parts['host'] ) ? (string) $parts['host'] : '' );
	$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '';

	if ( ! sagnis_calls_home_is_wporg_host( $host ) ) {
		return $pre;
	}

	if ( 'api.wordpress.org' === $host ) {
		if ( str_starts_with( $path, '/core/checksums' ) ) {
			return new WP_Error( 'sagnis_core_checksums_blocked', 'Upstream core checksums are disabled on Sagnis.' );
		}

		if ( str_starts_with( $path, '/events/' ) || '/events' === $path ) {
			return new WP_Error( 'sagnis_community_events_blocked', 'WordPress.org community events lookups are disabled on Sagnis.' );
		}

		if ( str_starts_with( $path, '/core/serve-happy' ) ) {
			return new WP_Error( 'sagnis_serve_happy_blocked', 'Sagnis uses a local PHP version policy instead of Serve Happy.' );
		}

		if ( str_starts_with( $path, '/core/browse-happy' ) ) {
			return new WP_Error( 'sagnis_browse_happy_blocked', 'Browse Happy browser checks are disabled on Sagnis.' );
		}

		if ( str_starts_with( $path, '/translations/core/' ) || '/translations/core' === $path ) {
			return new WP_Error( 'sagnis_core_translations_blocked', 'Upstream core language packs are disabled on Sagnis.' );
		}

		if ( ( str_starts_with( $path, '/core/importers/' ) || '/core/importers' === $path ) && ! sagnis_calls_home_is_import_screen_request() ) {
			return new WP_Error( 'sagnis_importers_api_restricted', 'Core importers are only fetched on the admin Import screen.' );
		}
	}

	// Dashboard RSS news feeds (wordpress.org/news and planet.wordpress.org).
	if ( in_array( $host, array( 'wordpress.org', 'www.wordpress.org' ), true ) && str_starts_with( $path, '/news/feed' ) ) {
		return new WP_Error( 'sagnis_news_feed_blocked', 'WordPress.org news feeds are disabled on Sagnis.' );
	}

	if ( 'planet.wordpress.org' === $host && str_starts_with( $path, '/feed' ) ) {
		return new WP_Error( 'sagnis_planet_feed_blocked', 'Planet WordPress feeds are disabled on Sagnis.' );
	}

	// Core language pack ZIPs only; plugin and theme packages/translations stay enabled.
	if ( 'downloads.wordpress.org' === $host && str_starts_with( $path, '/translation/core/' ) ) {
		return new WP_Error( 'sagnis_core_translation_package_blocked', 'Upstream core language pack packages are disabled on Sagnis.' );
	}

	return $pre;
}

/**
 * Blocks core language pack package downloads via the upgrader pre-download hook.
 *
 * Narrowly matches downloads.wordpress.org/translation/core/ only; plugin and theme
 * packages (and plugin/theme translation packages) pass through untouched.
 *
 * @param false|mixed $reply    Preemptive download response.
 * @param string      $package  Package URL.
 * @return false|mixed|WP_Error
 */
function sagnis_block_core_translation_package_download( $reply, $package ) {
	if ( false !== $reply || ! is_string( $package ) || '' === $package ) {
		return $reply;
	}

	$parts = wp_parse_url( $package );
	$host  = strtolower( isset( $parts['host'] ) ? (string) $parts['host'] : '' );
	$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '';

	if ( 'downloads.wordpress.org' === $host && str_starts_with( $path, '/translation/core/' ) ) {
		return new WP_Error( 'sagnis_core_translation_package_blocked', 'Upstream core language pack packages are disabled on Sagnis.' );
	}

	return $reply;
}

/**
 * Preempts the Serve Happy site transient with a local Sagnis PHP version policy.
 *
 * Because core's wp_check_php_version() checks get_site_transient( 'php_check_' . md5( PHP_VERSION ) )
 * before making any HTTP request, returning an array from pre_site_transient_php_check_<hash>
 * prevents the Serve Happy network request entirely.
 *
 * Policy defaults (both filterable):
 * - Minimum required PHP: $required_php_version from version.php (7.4 for WP 7.2 compat), filter sagnis_minimum_php_version.
 * - Recommended PHP: 8.2, filter sagnis_recommended_php_version.
 * - is_supported / is_acceptable: PHP_VERSION >= minimum required.
 * - is_secure: PHP_VERSION >= 8.0 (aligned with core's local future-minimum threshold of 8.0).
 *
 * @param mixed  $pre       Preemptive transient value (false when no earlier filter matched).
 * @param string $transient Transient name.
 * @return array
 */
function sagnis_local_php_version_policy( $pre = false, $transient = '' ) {
	unset( $pre, $transient );

	global $required_php_version;
	$default_min = isset( $required_php_version ) && is_string( $required_php_version ) && '' !== $required_php_version ? $required_php_version : '7.4';

	$min_version         = (string) apply_filters( 'sagnis_minimum_php_version', $default_min );
	$recommended_version = (string) apply_filters( 'sagnis_recommended_php_version', '8.2' );

	$is_acceptable = version_compare( PHP_VERSION, $min_version, '>=' );

	$policy = array(
		'current_version'     => PHP_VERSION,
		'recommended_version' => $recommended_version,
		'is_supported'        => $is_acceptable,
		'is_secure'           => version_compare( PHP_VERSION, '8.0', '>=' ),
		'is_acceptable'       => $is_acceptable,
	);

	return (array) apply_filters( 'sagnis_php_version_policy', $policy, PHP_VERSION );
}

/**
 * Restricts plugin/theme update-check locale filter values to en_US.
 *
 * @param array $locales Locales list.
 * @return array
 */
function sagnis_en_us_update_locales( $locales ) {
	unset( $locales );
	return array( 'en_US' );
}

/**
 * Forces en_US locale on plugins_api_args and themes_api_args objects/arrays.
 *
 * @param object|array $args API arguments.
 * @return object|array
 */
function sagnis_en_us_info_api_args( $args ) {
	if ( is_object( $args ) ) {
		$args->locale = 'en_US';
	} elseif ( is_array( $args ) ) {
		$args['locale'] = 'en_US';
	}

	return $args;
}

/**
 * Short-circuits the core translations API lookup while leaving plugins/themes intact.
 *
 * @param false|array|WP_Error $res  Default false (let core perform HTTP request).
 * @param string               $type Translation type: core, plugins, or themes.
 * @param object               $args Request arguments.
 * @return false|array
 */
function sagnis_block_core_translations_api_filter( $res, $type, $args ) {
	unset( $args );

	if ( 'core' === $type ) {
		return array( 'translations' => array() );
	}

	return $res;
}

add_filter( 'http_headers_useragent', 'sagnis_filter_wporg_default_user_agent', 20, 2 );
add_filter( 'http_request_args', 'sagnis_filter_wporg_http_request_args', 20, 2 );
add_filter( 'pre_http_request', 'sagnis_block_unnecessary_wporg_http_requests', 20, 3 );
add_filter( 'upgrader_pre_download', 'sagnis_block_core_translation_package_download', 20, 2 );
add_filter( 'pre_site_transient_php_check_' . md5( PHP_VERSION ), 'sagnis_local_php_version_policy', 10, 2 );
add_filter( 'plugins_update_check_locales', 'sagnis_en_us_update_locales' );
add_filter( 'themes_update_check_locales', 'sagnis_en_us_update_locales' );
add_filter( 'plugins_api_args', 'sagnis_en_us_info_api_args' );
add_filter( 'themes_api_args', 'sagnis_en_us_info_api_args' );
add_filter( 'translations_api', 'sagnis_block_core_translations_api_filter', 10, 3 );
