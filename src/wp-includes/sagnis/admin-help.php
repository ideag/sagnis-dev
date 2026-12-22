<?php
/**
 * Sagnis help copy and documentation links on Plugins, Themes, Site Health, and Tools screens.
 *
 * Scoped exact-match gettext. External service names such as WordPress Plugin Directory,
 * WordPress Theme Directory, and the WXR format name stay factual.
 *
 * @package Sagnis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filters help strings on non-Settings admin management screens.
 *
 * Plain string values only — no __() inside this gettext callback.
 *
 * @param string $translation Translated text.
 * @param string $text        Original string.
 * @return string
 */
function sagnis_filter_admin_help_gettext( $translation, $text ) {
	if ( ! is_string( $text ) ) {
		return $translation;
	}

	$screens = array( 'plugins.php', 'themes.php', 'site-health.php', 'export.php', 'import.php' );
	if ( ! in_array( sagnis_current_script_basename(), $screens, true ) ) {
		return $translation;
	}

	$docs_url    = sagnis_docs_url();
	$support_url = sagnis_support_url();

	$map = array(
		'Plugins extend and expand the functionality of WordPress. Once a plugin is installed, you may activate it or deactivate it here.' => 'Plugins extend and expand the functionality of Sagnis. Once a plugin is installed, you may activate it or deactivate it here.',
		'Most of the time, plugins play nicely with the core of WordPress and with other plugins. Sometimes, though, a plugin&#8217;s code will get in the way of another plugin, causing compatibility issues. If your site starts doing strange things, this may be the problem. Try deactivating all your plugins and re-activating them in various combinations until you isolate which one(s) caused the issue.' => 'Most of the time, plugins play nicely with Sagnis core and with other plugins. Sometimes, though, a plugin&#8217;s code will get in the way of another plugin, causing compatibility issues. If your site starts doing strange things, this may be the problem. Try deactivating all your plugins and re-activating them in various combinations until you isolate which one(s) caused the issue.',
		'If something goes wrong with a plugin and you cannot use WordPress, delete or rename that file in the %s directory and it will be automatically deactivated.' => 'If something goes wrong with a plugin and you cannot use Sagnis, delete or rename that file in the %s directory and it will be automatically deactivated.',
		'Please note: Third-party themes and plugins, or custom code, may override WordPress scheduling.' => 'Please note: Third-party themes and plugins, or custom code, may override Sagnis scheduling.',
		'This screen is used for managing your installed themes. Aside from the default theme(s) included with your WordPress installation, themes are designed and developed by third parties.' => 'This screen is used for managing your installed themes. Aside from the default theme(s) included with your Sagnis installation, themes are designed and developed by third parties.',
		'<a href="%1$s">Please update WordPress</a>, and then <a href="%2$s">learn more about updating PHP</a>.' => '<a href="%1$s">Please update Sagnis</a>, and then <a href="%2$s">learn more about updating PHP</a>.',
		'<a href="%s">Please update WordPress</a>.' => '<a href="%s">Please update Sagnis</a>.',
		'In the Status tab, you can see critical information about your WordPress configuration, along with anything else that requires your attention.' => 'In the Status tab, you can see critical information about your Sagnis configuration, along with anything else that requires your attention.',
		'In the Info tab, you will find all the details about the configuration of your WordPress site, server, and database. There is also an export feature that allows you to copy all of the information about your site to the clipboard, to help solve problems on your site when obtaining support.' => 'In the Info tab, you will find all the details about the configuration of your Sagnis site, server, and database. There is also an export feature that allows you to copy all of the information about your site to the clipboard, to help solve problems on your site when obtaining support.',
		'The site health check shows information about your WordPress configuration and items that may need your attention.' => 'The site health check shows information about your Sagnis configuration and items that may need your attention.',
		'When you click the button below WordPress will create an XML file for you to save to your computer.' => 'When you click the button below Sagnis will create an XML file for you to save to your computer.',
		'Once you&#8217;ve saved the download file, you can use the Import function in another WordPress installation to import the content from this site.' => 'Once you&#8217;ve saved the download file, you can use the Import function in another Sagnis or WordPress installation to import the content from this site.',
		'If you have posts or comments in another system, WordPress can import those into this site. To get started, choose a system to import from below:' => 'If you have posts or comments in another system, Sagnis can import those into this site. To get started, choose a system to import from below:',
		'In previous versions of WordPress, all importers were built-in. They have been turned into plugins since most people only use them once or infrequently.' => 'In earlier versions of this platform, all importers were built-in. They are now separate plugins since most people only use them once or infrequently.',
		'Install %s now' => 'Install %s importer now',
		'This page can show you every detail about the configuration of your WordPress website. For any improvements that could be made, see the <a href="%s">Site Health Status</a> page.' => 'This page can show you every detail about the configuration of your Sagnis website. For any improvements that could be made, see the <a href="%s">Site Health Status</a> page.',
		'These settings alter where and how parts of WordPress are loaded.' => 'These settings alter where and how parts of Sagnis are loaded.',
		'Shows whether WordPress is able to write to the directories it needs access to.' => 'Shows whether Sagnis is able to write to the directories it needs access to.',
		'Your site is using the dynamic %s file which is generated by WordPress.' => 'Your site is using the dynamic %s file which is generated by Sagnis.',
		'Your site is using a static %s file. WordPress cannot dynamically serve one.' => 'Your site is using a static %s file. Sagnis cannot dynamically serve one.',
		'WordPress cannot dynamically serve a %s file due to a lack of rewrite rule support.' => 'Sagnis cannot dynamically serve a %s file due to a lack of rewrite rule support.',
		'The main WordPress directory' => 'The main Sagnis directory',
		'WordPress Constants' => 'Core Constants',

		'<a href="https://wordpress.org/documentation/article/plugins-themes-auto-updates/">Documentation on Auto-updates</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/manage-plugins/">Documentation on Managing Plugins</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/work-with-themes/">Documentation on Using Themes</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/appearance-themes-screen/">Documentation on Managing Themes</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/site-health-screen/">Documentation on Site Health tool</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/tools-export-screen/">Documentation on Export</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/documentation/article/tools-import-screen/">Documentation on Import</a>' => '<a href="' . esc_url( $docs_url ) . '">Sagnis Documentation</a>',
		'<a href="https://wordpress.org/support/forums/">Support forums</a>' => '<a href="' . esc_url( $support_url ) . '">Sagnis support and issues</a>',
	);

	return isset( $map[ $text ] ) ? $map[ $text ] : $translation;
}

add_filter( 'gettext', 'sagnis_filter_admin_help_gettext', 10, 2 );
