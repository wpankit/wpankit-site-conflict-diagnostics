<?php
/**
 * Plugin Name:       Site Conflict Diagnostics – Find Plugin Conflicts, Critical Errors & White Screen
 * Description:       Find which plugin broke your site, automatically. Plugins are switched off only for you while it tests, so visitors see the normal site.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Ankit Panchal
 * Author URI:        https://wpankit.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpankit-site-conflict-diagnostics
 *
 * @package WPAnkit\SiteConflictDiagnostics
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSCD_VERSION', '1.0.0' );
define( 'WPSCD_FILE', __FILE__ );
define( 'WPSCD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSCD_URL', plugin_dir_url( __FILE__ ) );

require_once WPSCD_DIR . 'includes/class-session-core.php';
require_once WPSCD_DIR . 'includes/class-need-test.php';
require_once WPSCD_DIR . 'includes/class-bisector.php';
require_once WPSCD_DIR . 'includes/class-loader-installer.php';
require_once WPSCD_DIR . 'includes/class-runner.php';
require_once WPSCD_DIR . 'includes/class-rest.php';
require_once WPSCD_DIR . 'includes/class-admin.php';

register_activation_hook( __FILE__, array( 'WPAnkit\SiteConflictDiagnostics\Loader_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPAnkit\SiteConflictDiagnostics\Loader_Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'WPAnkit\SiteConflictDiagnostics\Admin', 'init' ) );
add_action( 'rest_api_init', array( 'WPAnkit\SiteConflictDiagnostics\Rest', 'register' ) );
