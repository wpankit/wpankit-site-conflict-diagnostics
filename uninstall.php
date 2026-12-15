<?php
/**
 * Removes everything Site Conflict Diagnostics stored: options and reports on every site, and the loader.
 *
 * @package WPAnkit\SiteConflictDiagnostics
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the plugin's options on the current site.
 */
function wpscd_uninstall_site() {
	global $wpdb;
	delete_option( 'wpscd_secret' );
	delete_option( 'wpscd_rescue' );
	delete_option( 'wpscd_rescue_pending' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'wpscd_session_' ) . '%', $wpdb->esc_like( 'wpscd_fatal_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own options on uninstall.
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $wpscd_site_id ) {
		switch_to_blog( $wpscd_site_id );
		wpscd_uninstall_site();
		restore_current_blog();
	}
} else {
	wpscd_uninstall_site();
}

// Reports are user options: the key carries each site's table prefix.
global $wpdb;
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", '%' . $wpdb->esc_like( 'wpscd_last_report' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Removing our own data on uninstall.

$wpscd_loader = trailingslashit( WPMU_PLUGIN_DIR ) . 'wpankit-site-conflict-diagnostics-loader.php';
if ( file_exists( $wpscd_loader ) ) {
	wp_delete_file( $wpscd_loader );
}
