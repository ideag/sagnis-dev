<?php
/**
 * Sagnis suggested privacy policy content, shown next to core's WordPress section.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns suggested privacy policy text specific to Sagnis distribution behavior.
 *
 * Reflects what Sagnis actually does differently from stock WordPress:
 * - No WordPress.org core update checks (manual GitHub release downloads instead).
 * - Plugin/theme update checks still contact WordPress.org.
 * - No Sagnis-run telemetry or analytics.
 * - Inherited visitor-facing services (Gravatar, embeds, pings) noted clearly.
 *
 * @return string HTML policy text.
 */
function sagnis_privacy_policy_text() {
	return '<p><strong>Sagnis distribution services.</strong> Sagnis is a downstream distribution of WordPress. Sagnis does not add its own analytics, advertising, or automated telemetry services, and does not send usage data to Sagnis project servers. Visits to <a href="https://sagnis.org/">sagnis.org</a> or the Sagnis GitHub repository occur only when you choose to follow a link to them.</p>'
		. '<p><strong>Core software updates (different from standard WordPress).</strong> Automatic WordPress.org core version-check requests and automatic core updates are disabled in Sagnis. Your site does not automatically send core update-check requests to WordPress.org. Instead, an administrator updates Sagnis manually by downloading a verified Sagnis release ZIP from GitHub Releases. Downloading release files connects to GitHub (github.com and GitHub content delivery hosts), which processes technical connection data such as your IP address under GitHub’s own privacy policy.</p>'
		. '<p><strong>Plugin and theme update checks (minimized).</strong> Plugin and theme update checks and downloads remain enabled and connect to WordPress.org (api.wordpress.org and downloads.wordpress.org), as in standard WordPress, but Sagnis minimizes the data sent. Update-check requests send installed plugin and theme directory slugs, their version numbers, the active plugin/theme list, and an en_US locale only; they do not send your site address in the User-Agent or request body, and identifying wp_install/wp_blog headers and extra usage statistics (update_stats) are stripped. The User-Agent sent to WordPress.org is a generic Sagnis version string with no site URL. Automatic plugin and theme updates are disabled by default on new Sagnis installations, but manual update checks still run when an administrator visits Dashboard or Updates screens (and via scheduled update cron checks). Plugin and theme installation looks up directory details via api.wordpress.org/plugins/info and themes/info with a locale and compatibility version, and downloads packages from downloads.wordpress.org.</p>'
		. '<p><strong>Visitor-facing third-party features.</strong> Features provided by WordPress core remain unchanged unless configured otherwise by a site administrator: Gravatar avatar lookups hash commenter email addresses and may contact gravatar.com when avatars are enabled; embedded content from other websites loads from those external providers; and, where enabled in Settings, comments may notify Update Services or allow pingbacks and trackbacks. Review Settings &rarr; Discussion and Settings &rarr; Writing to match these features to your policy.</p>';
}

/**
 * Registers the Sagnis section immediately after core's WordPress section.
 *
 * Core registers its section on admin_init priority 1; using priority 2 places
 * Sagnis next to it in both the Privacy Policy Guide and the page editor's
 * Suggested Privacy Policy Content metabox.
 */
function sagnis_add_privacy_policy_section() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'Sagnis', sagnis_privacy_policy_text() );
	}
}

add_action( 'admin_init', 'sagnis_add_privacy_policy_section', 2 );
