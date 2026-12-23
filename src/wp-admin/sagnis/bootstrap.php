<?php
/**
 * Sagnis admin-only hooks: welcome panel, admin icon styling, and identity links.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues Sagnis admin identity styles.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 */
function sagnis_admin_enqueue_styles( $hook_suffix ) {
	wp_enqueue_style(
		'sagnis-admin',
		sagnis_admin_asset_url( 'admin.css' ),
		array(),
		sagnis_version()
	);
}

/**
 * Replaces core's default welcome panel action with the Sagnis welcome panel.
 *
 * Runs on admin_init so admin-filters.php has already registered core callbacks.
 */
function sagnis_replace_welcome_panel_hook() {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	add_action( 'welcome_panel', 'sagnis_render_welcome_panel' );
}

/**
 * Renders a rich Sagnis welcome panel using self-contained sagnis-wp-* classes.
 *
 * Avoids core .welcome-panel-column/.welcome-panel-header class collisions that
 * caused narrow headings and low-contrast copy on the initial placeholder panel.
 */
function sagnis_render_welcome_panel() {
	$compat = sagnis_wordpress_compatibility_version();
	?>
	<div class="sagnis-wp-welcome">
		<div class="sagnis-wp-hero">
			<div class="sagnis-wp-hero-logo">
				<img src="<?php echo esc_url( sagnis_asset_url( 'sagnis-logo-white.svg' ) ); ?>" alt="Sagnis" width="230" height="154" />
			</div>
			<div class="sagnis-wp-hero-text">
				<h2><?php esc_html_e( 'Welcome to Sagnis!' ); ?></h2>
				<p>Sagnis is an enhancement layer on top of WordPress Core — quieter background behavior, fewer unnecessary calls home, and controlled manual core updates, fully compatible with the WordPress plugin and theme ecosystem.</p>
				<span class="sagnis-wp-badge">Sagnis <?php echo esc_html( sagnis_version() ); ?> &middot; WordPress <?php echo esc_html( $compat ); ?> compatibility</span>
			</div>
		</div>

		<div class="sagnis-wp-grid">
			<div class="sagnis-wp-card">
				<h3>Get started</h3>
				<ul>
					<li><a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Customize your site</a></li>
					<li><a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">Set up navigation menus</a></li>
					<li><a href="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">Review site settings</a></li>
				</ul>
			</div>
			<div class="sagnis-wp-card">
				<h3>Create content</h3>
				<ul>
					<li><a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">Write a new post</a></li>
					<li><a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>">Add a page</a></li>
					<li><a href="<?php echo esc_url( admin_url( 'edit-comments.php' ) ); ?>">Moderate comments</a></li>
				</ul>
			</div>
			<div class="sagnis-wp-card">
				<h3>Updates &amp; maintenance</h3>
				<p class="sagnis-wp-card-note">Core updates in alpha are installed manually with verified Sagnis release ZIPs.</p>
				<ul>
					<li><a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>">Updates screen</a></li>
					<li><a href="<?php echo esc_url( sagnis_releases_url() ); ?>" target="_blank" rel="noopener noreferrer">Download Sagnis releases</a></li>
				</ul>
			</div>
			<div class="sagnis-wp-card">
				<h3>Sagnis resources</h3>
				<ul>
					<li><a href="<?php echo esc_url( admin_url( 'about.php' ) ); ?>">About Sagnis</a></li>
					<li><a href="<?php echo esc_url( sagnis_docs_url() ); ?>" target="_blank" rel="noopener noreferrer">Documentation</a></li>
					<li><a href="<?php echo esc_url( sagnis_home_url() ); ?>" target="_blank" rel="noopener noreferrer">Sagnis website</a></li>
					<li><a href="<?php echo esc_url( sagnis_support_url() ); ?>" target="_blank" rel="noopener noreferrer">Support and issues</a></li>
				</ul>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Adds a sagnis-admin class to the admin body tag for scoped Sagnis styling.
 *
 * @param string $classes Space-separated admin body classes.
 * @return string
 */
function sagnis_admin_body_class( $classes ) {
	return $classes . ' sagnis-admin';
}

/**
 * Hides the WordPress.org Events and News widget for the English-only MVP.
 *
 * Removes dashboard_primary via the documented dashboard setup action so it
 * also disappears from Screen Options. A Sagnis-specific news module is planned
 * in a follow-up ticket.
 */
function sagnis_hide_wordpress_news_widget() {
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
}

require_once __DIR__ . '/about.php';
require_once __DIR__ . '/privacy.php';
require_once __DIR__ . '/info-pages.php';
require_once __DIR__ . '/calls-home.php';

add_action( 'admin_enqueue_scripts', 'sagnis_admin_enqueue_styles' );
add_action( 'admin_init', 'sagnis_replace_welcome_panel_hook', 5 );
add_action( 'wp_dashboard_setup', 'sagnis_hide_wordpress_news_widget', 99 );
add_filter( 'admin_body_class', 'sagnis_admin_body_class' );
