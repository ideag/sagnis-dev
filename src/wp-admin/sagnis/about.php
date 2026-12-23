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

	if ( sagnis_branding_hidden() ) {
		sagnis_render_neutral_about_body( $sagnis_version, $wp_compat );
		return;
	}
	?>
	<div class="wrap about__container sagnis-about">
		<div class="about__header">
			<div class="about__header-title">
				<h1><?php echo esc_html__( 'About Sagnis' ); ?></h1>
			</div>
			<p class="sagnis-about-tagline"><?php esc_html_e( 'An enhancement layer on top of WordPress Core.' ); ?></p>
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
					<?php esc_html_e( 'Sagnis is an enhancement layer on top of WordPress Core, shipped as a complete, tested WordPress-compatible release — not just a skin and not a divergent fork.' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Hooks and filters are used wherever they suffice; a small number of reviewed patches cover only what plugins cannot cleanly reach. That lets Sagnis improve WordPress from installation and login onward while staying compatible with the broader WordPress ecosystem.' ); ?>
				</p>
				<p>
					<?php
					printf(
						/* translators: 1: Sagnis release version, 2: WordPress compatibility version. */
						esc_html__( 'Version %1$s is free software under the GPL, built on WordPress %2$s compatibility.' ),
						esc_html( $sagnis_version ),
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
				<h3><?php esc_html_e( 'Removal is an enhancement' ); ?></h3>
				<p>
					<?php esc_html_e( 'Removing clutter makes room for future Sagnis features and cuts background work, page overhead, and cron requests. Today Sagnis ships without:' ); ?>
				</p>
				<ul>
					<li><?php esc_html_e( 'The dashboard Events and News widget and its WordPress.org RSS fetches.' ); ?></li>
					<li><?php esc_html_e( 'Browser-nag notices and remote Serve Happy PHP pings (replaced by a local check).' ); ?></li>
					<li><?php esc_html_e( 'Hello Dolly and background core checksum lookups.' ); ?></li>
				</ul>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Fewer unnecessary calls home' ); ?></h3>
				<p>
					<?php esc_html_e( 'Sagnis reduces outbound data sharing with WordPress.org by design:' ); ?>
				</p>
				<ul>
					<li><?php esc_html_e( 'No site URL in WordPress.org User-Agent strings and no community-events IP or location lookups.' ); ?></li>
					<li><?php esc_html_e( 'Minimized plugin and theme update checks: Version numbers only, with no active-plugin list or stats telemetry.' ); ?></li>
					<li><?php esc_html_e( 'Plugins and themes with a non-WordPress.org Update URI are never reported to WordPress.org.' ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'To be clear: plugin and theme update checks and downloads still connect to WordPress.org by design so ecosystem updates keep working.' ); ?>
				</p>
			</div>
		</div>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Controlled core updates and clear versions' ); ?></h3>
				<p>
					<?php esc_html_e( 'Sagnis reports its own release version separately from its WordPress compatibility version. Automatic core updates and WordPress.org core version checks are disabled so an upstream package cannot overwrite Sagnis with stock WordPress.' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'In alpha and beta, core updates are manual verified ZIPs from GitHub Releases, checked against published SHA-256 checksums. The Updates screen shows a Sagnis release card with download and checksum links, and falls back to manual release links if GitHub is unreachable.' ); ?>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( sagnis_releases_url() ); ?>"><?php esc_html_e( 'Sagnis Releases' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Updates Screen' ); ?></a>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Core bug fixes ahead of upstream' ); ?></h3>
				<p>
					<?php esc_html_e( 'Sagnis can ship fixes for stalled or unsolved WordPress core bugs ahead of upstream release cycles, provided plugin and theme APIs and hooks stay compatible. Fixes and upstream Trac links are tracked under the upstream label.' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'In this build: response guards prevent a fatal error in wp_update_plugins() when a minimized WordPress.org update-check response omits no_update.' ); ?>
				</p>
				<p>
					<a href="<?php echo esc_url( 'https://github.com/sagnis/sagnis-dev/issues?q=label%3Aupstream' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View tracked upstream issues' ); ?></a>
					|
					<a href="<?php echo esc_url( admin_url( 'privacy.php' ) ); ?>"><?php esc_html_e( 'Sagnis Privacy details' ); ?></a>
				</p>
			</div>
		</div>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Built to stay compatible' ); ?></h3>
				<p>
					<?php esc_html_e( 'Plugins, themes, blocks, standard hooks and APIs, and WXR imports keep working as in WordPress. Bundled WordPress themes are unmodified, and the package currently bundles zero plugins. Plugins and themes from WordPress.org keep their own names, branding, and attribution, and manual plugin and theme updates work normally.' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'A note on appearance: Sagnis has its own name, logo, and default color scheme simply because it ships as its own release package. Modern and the other standard admin color schemes remain selectable in your profile.' ); ?>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Current alpha boundaries' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: %s: Sagnis release version. */
						esc_html__( 'Sagnis %s is an early alpha. These are fast-track MVP limits, not permanent product traits:' ),
						esc_html( $sagnis_version )
					);
					?>
				</p>
				<ul>
					<li><?php esc_html_e( 'English-only (en_US) admin UI: core WordPress UI language packs are temporarily disabled for MVP.' ); ?></li>
					<li><?php esc_html_e( 'Single-site installs by default: WordPress multisite is not yet the underlying platform.' ); ?></li>
					<li><?php esc_html_e( 'Manual core updates: Sagnis core is updated from verified release ZIPs rather than automatic background updates.' ); ?></li>
				</ul>
			</div>
		</div>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Roadmap direction on the way to 1.0' ); ?></h3>
				<p>
					<?php esc_html_e( 'The following directions describe where Sagnis is headed — roadmap plans, not shipped in this alpha:' ); ?>
				</p>
				<ul>
					<li><?php esc_html_e( 'Multisite under the hood (#48): every Sagnis site runs on WordPress multisite underneath as its platform foundation, even when presenting as one site.' ); ?></li>
					<li><?php esc_html_e( 'Native multilingual content (#49): multiple languages for posts and pages, linked translations, and language URLs built on that multisite foundation — without requiring a multilingual plugin.' ); ?></li>
					<li><?php esc_html_e( 'Prompt core freshness (#28): policy to rebase onto the latest stable WordPress core releases as soon as possible, including security and maintenance releases.' ); ?></li>
					<li><?php esc_html_e( 'Ongoing security hardening: for example, a planned Site Health check for hidden administrator accounts or filtered plugin lists (#29, targeted for 1.0).' ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'Separately, restoring stock WordPress core UI language packs (targeted for beta.1, #7) restores a native WordPress capability we paused for MVP — it is a limitation being removed, not a new Sagnis feature.' ); ?>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Built on WordPress' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: %s: WordPress.org URL. */
						wp_kses_post( __( 'Sagnis is an independent downstream project built on <a href="%s">WordPress</a>. WordPress is free software under the GPL, and upstream contributor credits and license terms remain attributed to their original authors.' ) ),
						esc_url( 'https://wordpress.org/' )
					);
					?>
				</p>
				<p>
					<?php esc_html_e( 'WordPress is a registered trademark of the WordPress Foundation. Sagnis is not endorsed by or affiliated with the WordPress Foundation.' ); ?>
				</p>
				<p>
					<a href="<?php echo esc_url( admin_url( 'credits.php' ) ); ?>"><?php esc_html_e( 'View Contributors' ); ?></a>
					|
					<a href="<?php echo esc_url( admin_url( 'freedoms.php' ) ); ?>"><?php esc_html_e( 'Freedoms and License' ); ?></a>
				</p>
				<p>
					<?php esc_html_e( 'Governance direction (future plan, not active voting rules in alpha): once Sagnis gains traction and a contributor community, we plan contribution-rooted governance — making or influencing decisions will require a track record of being net-positive to the project.' ); ?>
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

/**
 * Renders the self-contained neutral About summary used in white-label mode.
 *
 * Never loads stock upstream About markup (no external s.w.org images or promo
 * links) and contains no Sagnis logos or external Sagnis project links.
 *
 * @param string $release_version Installed release version.
 * @param string $wp_compat       WordPress compatibility version.
 */
function sagnis_render_neutral_about_body( $release_version, $wp_compat ) {
	$license_url = function_exists( 'home_url' ) ? home_url( '/license.txt' ) : '../license.txt';
	?>
	<div class="wrap about__container sagnis-about sagnis-about-neutral">
		<div class="about__header">
			<div class="about__header-title">
				<h1><?php esc_html_e( 'About' ); ?></h1>
			</div>
			<p class="sagnis-about-tagline"><?php echo esc_html( sagnis_branding_site_name() ); ?></p>
		</div>

		<nav class="about__header-navigation nav-tab-wrapper wp-clearfix" aria-label="<?php esc_attr_e( 'Secondary menu' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'about.php' ) ); ?>" class="nav-tab nav-tab-active" aria-current="page"><?php esc_html_e( 'About' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'credits.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Credits' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'freedoms.php' ) ); ?>" class="nav-tab"><?php esc_html_e( 'Freedoms' ); ?></a>
		</nav>

		<div class="about__section has-2-columns">
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'Version overview' ); ?></h3>
				<ul>
					<li><?php echo esc_html( sprintf( 'Installed release version: %s', $release_version ) ); ?></li>
					<li><?php echo esc_html( sprintf( 'WordPress compatibility version: %s', $wp_compat ) ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'Core updates are installed manually. Automatic core updates and upstream WordPress.org core replacement checks are disabled so upstream packages cannot overwrite this installation.' ); ?>
				</p>
				<p>
					<a class="button" href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Updates Screen' ); ?></a>
				</p>
			</div>
			<div class="column has-subtle-background-color">
				<h3><?php esc_html_e( 'License and attribution' ); ?></h3>
				<p>
					<?php
					printf(
						/* translators: %s: WordPress.org URL. */
						wp_kses_post( __( 'Built on <a href="%s">WordPress</a>, free software released under the terms of the GNU General Public License (GPL), version 2 or (at your option) any later version. WordPress is a registered trademark of the WordPress Foundation.' ) ),
						esc_url( 'https://wordpress.org/' )
					);
					?>
				</p>
				<p>
					<?php esc_html_e( 'Upstream contributor credits, copyright notices, and license terms remain attributed to their original authors.' ); ?>
				</p>
				<p>
					<a href="<?php echo esc_url( $license_url ); ?>"><?php esc_html_e( 'license.txt' ); ?></a>
					|
					<a href="<?php echo esc_url( admin_url( 'credits.php' ) ); ?>"><?php esc_html_e( 'Credits' ); ?></a>
					|
					<a href="<?php echo esc_url( admin_url( 'freedoms.php' ) ); ?>"><?php esc_html_e( 'Freedoms and License' ); ?></a>
				</p>
			</div>
		</div>

		<div class="return-to-dashboard">
			<a href="<?php echo esc_url( self_admin_url() ); ?>"><?php esc_html_e( 'Go to Dashboard' ); ?></a>
		</div>
	</div>
	<?php
}

/**
 * Aligns the first About-nav tab label on Credits and Freedoms with About Sagnis.
 *
 * Core labels its link to about.php "What's New" on those two screens, while
 * Sagnis labels that page "About Sagnis". Scoped to the tab string only so page
 * headings and other strings stay untouched.
 *
 * Never call translation functions inside this gettext callback.
 *
 * @param string $translation Translated text.
 * @param string $text        Original text passed to translation functions.
 * @return string
 */
function sagnis_filter_about_nav_gettext( $translation, $text ) {
	if ( ! is_string( $text ) || 'What&#8217;s New' !== $text ) {
		return $translation;
	}

	if ( in_array( sagnis_current_script_basename(), array( 'credits.php', 'freedoms.php' ), true ) ) {
		return sagnis_branding_hidden() ? 'About' : 'About Sagnis';
	}

	return $translation;
}

add_filter( 'sagnis.replace_about_body', 'sagnis_should_replace_about_body' );
add_action( 'sagnis.render_about_body', 'sagnis_render_about_body' );
add_filter( 'gettext', 'sagnis_filter_about_nav_gettext', 10, 2 );
