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
	return '<p><strong>Sagnis distribution services.</strong> Sagnis is a downstream distribution of WordPress. Sagnis does not add its own analytics, advertising, or automated telemetry services, and does not send usage data to Sagnis project servers. Visits to <a href="https://sagnis.org/">sagnis.org</a> or the Sagnis GitHub repository from your browser occur when you choose to follow a link to them; your server also contacts GitHub for core release version checks as described below.</p>'
		. '<p><strong>Core software updates (different from standard WordPress).</strong> Automatic WordPress.org core version-check requests and automatic core updates are disabled in Sagnis. Your site does not automatically send core update-check requests to WordPress.org. Instead, Sagnis checks GitHub Releases (api.github.com) for published Sagnis versions when an administrator with update permissions opens the Updates screen (results cached for 12 hours; failed checks or empty results cached for 20 minutes) or uses Check again, and may fetch a small .zip.sha256 checksum file from github.com during that check. These requests send a User-Agent containing only the Sagnis version (SagnisReleaseCheck/<version>), no site URL, plus normal technical connection data such as server IP address under GitHub’s privacy policy; results are used only to display a download card — releases are never installed automatically. Administrators then download a verified Sagnis release ZIP from GitHub Releases and install it manually. Developers can disable GitHub release checks via the sagnis.disable_release_check filter.</p>'
		. '<p><strong>Plugin and theme update checks (minimized).</strong> Plugin and theme update checks and downloads remain enabled and connect to WordPress.org (api.wordpress.org and downloads.wordpress.org), as in standard WordPress, but Sagnis sends only the minimum fields the update-check endpoints require: plugin directory filenames or theme stylesheet slugs mapped only to their installed version numbers. Plugins and themes that declare a non-WordPress.org Update URI are excluded entirely and are not reported to WordPress.org. Sagnis does not send active-plugin lists, locale lists, translation metadata, or post-update statistics in update-check bodies, and the User-Agent sent to WordPress.org is a generic Sagnis string with no site URL. Automatic plugin and theme updates are disabled by default on new Sagnis installations. Plugin and theme installation uses directory info lookups on api.wordpress.org with locale en_US and the WordPress compatibility version, and downloads packages from downloads.wordpress.org.</p>'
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
