<?php
/**
 * Plugin Name: Site Conflict Diagnostics loader
 * Description: Lets Site Conflict Diagnostics switch plugins off for your own browser session only. Added and removed by Site Conflict Diagnostics; does nothing on its own.
 * Version:     1.0.0
 * Author:      Ankit Panchal
 * License:     GPL-2.0-or-later
 *
 * @package WPAnkit\SiteConflictDiagnostics
 */

defined( 'ABSPATH' ) || exit;

// Filled in when the plugin installs this file, from plugin_dir_path() of the plugin.
$wpscd_loader_core = '__WPSCD_CORE_PATH__';
if ( false === strpos( $wpscd_loader_core, '__WPSCD' ) && is_readable( $wpscd_loader_core ) ) {
	require_once $wpscd_loader_core;
	\WPAnkit\SiteConflictDiagnostics\Session_Core::boot();
}
unset( $wpscd_loader_core );
