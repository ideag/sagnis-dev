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
 * Renders a Sagnis welcome panel using the original markup wrapper IDs.
 */
function sagnis_render_welcome_panel() {
	?>
	<div class="welcome-panel-content sagnis-welcome-panel">
		<div class="welcome-panel-header">
			<img src="<?php echo esc_url( sagnis_asset_url( 'sagnis-logo.svg' ) ); ?>" width="180" height="120" alt="Sagnis" class="sagnis-welcome-logo" />
			<div class="welcome-panel-header-text">
				<h2><?php esc_html_e( 'Welcome to Sagnis!', 'sagnis' ); ?></h2>
				<p class="about-description"><?php esc_html_e( 'Your Sagnis site is ready. Explore the dashboard or follow these next steps to get started.', 'sagnis' ); ?></p>
			</div>
		</div>
		<div class="welcome-panel-column-container">
			<div class="welcome-panel-column">
				<h3><?php esc_html_e( 'Get started', 'sagnis' ); ?></h3>
				<ul>
					<li><a class="welcome-icon welcome-customize-page" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Customize Your Site', 'sagnis' ); ?></a></li>
					<li><a class="welcome-icon welcome-widgets-menus" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Menus', 'sagnis' ); ?></a></li>
				</ul>
			</div>
			<div class="welcome-panel-column">
				<h3><?php esc_html_e( 'Next steps', 'sagnis' ); ?></h3>
				<ul>
					<li><a class="welcome-icon welcome-write-blog" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>"><?php esc_html_e( 'Write your first post', 'sagnis' ); ?></a></li>
					<li><a class="welcome-icon welcome-edit-page" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Add an About page', 'sagnis' ); ?></a></li>
				</ul>
			</div>
			<div class="welcome-panel-column welcome-panel-last">
				<h3><?php esc_html_e( 'Sagnis resources', 'sagnis' ); ?></h3>
				<ul>
					<li><a class="welcome-icon welcome-learn-more" href="<?php echo esc_url( sagnis_docs_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Sagnis documentation', 'sagnis' ); ?></a></li>
					<li><a class="welcome-icon welcome-learn-more" href="<?php echo esc_url( sagnis_support_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support and issues', 'sagnis' ); ?></a></li>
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
 * Hides the WordPress.org Events and News widget for the English-only beta MVP.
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

add_action( 'admin_enqueue_scripts', 'sagnis_admin_enqueue_styles' );
add_action( 'admin_init', 'sagnis_replace_welcome_panel_hook', 5 );
add_action( 'wp_dashboard_setup', 'sagnis_hide_wordpress_news_widget', 99 );
add_filter( 'admin_body_class', 'sagnis_admin_body_class' );
