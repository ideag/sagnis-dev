<?php
/**
 * Sagnis About admin screen, attached through patches/core/0002-brand-about-page-hook.patch.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the default WordPress release page body on about.php.
 *
 * The filter is applied only in about.php via patches/core/0002.
 *
 * @param bool $replaced Whether the default About content is replaced.
 * @return bool
 */
function sagnis_should_replace_about_body( $replaced ) {
	unset( $replaced );
	return true;
}

/**
 * Renders the Sagnis About page content while reusing core About layout classes.
 */
function sagnis_render_about_body() {
	$sagnis_version = sagnis_version();
	$wp_compat      = sagnis_wordpress_compatibility_version();
	?>
	<div class="wrap about__container sagnis-about">
		<div class="about__header">
			<div class="about__header-title">
				<h1><?php echo esc_html__( 'About Sagnis' ); ?></h1>
			</div>
			<p class="sagnis-about-tagline"><?php esc_html_e( 'An open-source publishing platform built on WordPress.' ); ?></p>
		</div>

		<nav class="about__header-navigation nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'Secondary menu' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'about.php' ) ); ?>" class="nav-tab nav-tab-active" aria-current="page"><?php esc_html_e( 'About Sagnis' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'credits.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Credits' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'freedoms.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Freedoms' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'privacy.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Privacy' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'contribute.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Get Involved' ); ?></a>
		</nav>

		<div class="about__section sagnis-about-hero has-2-columns">
			<div class="column is-vertically-aligned-center is-left-padding-zero">
				<h2><?php echo esc_html( sprintf( 'Welcome to Sagnis %s', $sagnis_version ) ); ?></h2>
				<p class="is-subheading">
					<?php esc_html_e( 'Sagnis brings a calm, earthy identity to your publishing dashboard while staying compatible with the WordPress ecosystem.' ); ?>
				</p>
				<p>
					<?php
					printf(
						/* translators: %s: WordPress compatibility version. */
						esc_html__( 'This beta release runs on WordPress %s compatibility and is published under the GPL, with full upstream licensing and contributor attribution preserved.' ),
						esc_html( $wp_compat )
					);
					?>
				</p>
			</div>
			<div class="column is-vertically-aligned-center is-right-padding-zero">
				<div class="sagnis-about-logo-card">
					<img src="<?php echo esc_url( sagnis_asset_url( 'sagnis-logo.svg' ) ); ?>" width="280" height="187" alt="Sagnis" />
				</div>
			</div>
		</div>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Sagnis identity, familiar tools' ); ?></h3>
				<p>
					<?php esc_html_e( 'Login, installation, admin branding, icons, and dashboard identity use Sagnis marks and an earthy green and brown palette. Hooks, REST routes, APIs, and admin capabilities keep their standard names so your plugins and themes continue to work.' ); ?>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Built to stay compatible' ); ?></h3>
				<p>
					<?php esc_html_e( 'Sagnis is built on WordPress core and supports the same plugin, theme, block, and developer APIs. Bundled plugins and themes keep their upstream names, content, screenshots, and independent updates.' ); ?>
				</p>
			</div>
		</div>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Manual core updates for beta' ); ?></h3>
				<p>
					<?php esc_html_e( 'During the beta, automatic and WordPress.org core replacement updates are disabled so upstream packages cannot overwrite Sagnis. Update core manually by installing a verified Sagnis release ZIP.' ); ?>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( sagnis_releases_url() ); ?>"><?php esc_html_e( 'Sagnis Releases' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Updates Screen' ); ?></a>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Built on WordPress' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: %s: WordPress.org URL. */
						wp_kses_post( __( 'Sagnis is a downstream distribution of <a href="%s">WordPress</a>. Credits and license terms remain attributed to their original contributors; see the Credits and Freedoms tabs for upstream details.' ) ),
						esc_url( 'https://wordpress.org/' )
					);
					?>
				</p>
				<p>
					<a href="<?php echo esc_url( admin_url( 'credits.php' ) ); ?>"><?php esc_html_e( 'View Contributors' ); ?></a>
					|
					<a href="<?php echo esc_url( admin_url( 'freedoms.php' ) ); ?>"><?php esc_html_e( 'Freedoms and License' ); ?></a>
				</p>
			</div>
		</div>

		<div class="about__section has-subtle-background-color is-feature sagnis-about-resources">
			<h3 class="is-section-header"><?php esc_html_e( 'Sagnis resources' ); ?></h3>
			<div class="sagnis-about-links">
				<ul>
					<li><a href="<?php echo esc_url( sagnis_home_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Sagnis website' ); ?></a></li>
					<li><a href="<?php echo esc_url( sagnis_repository_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Source code and project repository' ); ?></a></li>
					<li><a href="<?php echo esc_url( sagnis_docs_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation' ); ?></a></li>
				</ul>
				<ul>
					<li><a href="<?php echo esc_url( sagnis_support_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support and report issues' ); ?></a></li>
					<li><a href="<?php echo esc_url( sagnis_releases_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Release downloads and notes' ); ?></a></li>
				</ul>
			</div>
		</div>

		<div class="return-to-dashboard">
			<a href="<?php echo esc_url( self_admin_url() ); ?>"><?php esc_html_e( 'Go to Dashboard' ); ?></a>
		</div>
	</div>
	<?php
}

add_filter( 'sagnis_replace_about_body', 'sagnis_should_replace_about_body' );
add_action( 'sagnis_render_about_body', 'sagnis_render_about_body' );
