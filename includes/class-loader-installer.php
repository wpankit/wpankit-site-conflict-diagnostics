<?php
/**
 * Installs and removes the must-use loader, and the site secrets.
 *
 * @package WPAnkit\SiteConflictDiagnostics
 */

namespace WPAnkit\SiteConflictDiagnostics;

defined( 'ABSPATH' ) || exit;

/**
 * Loader file management.
 */
final class Loader_Installer {

	const FILE = 'wpankit-site-conflict-diagnostics-loader.php';

	/**
	 * Activation: secrets + loader. Other sites of a network get their keys on first use.
	 */
	public static function activate() {
		Session_Core::ensure_keys();
		self::install();
	}

	/**
	 * Deactivation: end the sessions, and remove the loader unless another site of the
	 * network still uses the plugin.
	 *
	 * @param bool $network_wide Whether the plugin is being network-deactivated.
	 */
	public static function deactivate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( $site_id );
				self::delete_sessions();
				restore_current_blog();
			}
			self::remove();
			return;
		}
		self::delete_sessions();
		if ( ! self::active_elsewhere() ) {
			self::remove();
		}
	}

	/**
	 * Whether the plugin stays active somewhere else on the network.
	 *
	 * @return bool
	 */
	private static function active_elsewhere() {
		if ( ! is_multisite() ) {
			return false;
		}
		$network = (array) get_site_option( 'active_sitewide_plugins', array() );
		if ( isset( $network[ Session_Core::BASENAME ] ) ) {
			return true;
		}
		$current = get_current_blog_id();
		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			if ( (int) $site_id !== $current && in_array( Session_Core::BASENAME, (array) get_blog_option( $site_id, 'active_plugins', array() ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Path of the installed loader.
	 *
	 * @return string
	 */
	public static function target() {
		return trailingslashit( WPMU_PLUGIN_DIR ) . self::FILE;
	}

	/**
	 * Path of the loader template that ships with the plugin.
	 *
	 * @return string
	 */
	public static function source() {
		return WPSCD_DIR . 'mu-loader/' . self::FILE;
	}

	/**
	 * The loader file as it should be installed: the template with the path of this
	 * plugin's session code (from plugin_dir_path()) filled in.
	 *
	 * @return string
	 */
	public static function contents() {
		$template = (string) file_get_contents( self::source() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the plugin.
		$core     = wp_normalize_path( WPSCD_DIR . 'includes/class-session-core.php' );
		return str_replace( "'__WPSCD_CORE_PATH__'", var_export( $core, true ), $template ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export -- Writes a safely quoted PHP string literal.
	}

	/**
	 * Whether the installed loader is present and current.
	 *
	 * @return bool
	 */
	public static function is_installed() {
		$target = self::target();
		return is_readable( $target ) && file_get_contents( $target ) === self::contents(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file.
	}

	/**
	 * Writes the loader into mu-plugins. Returns false when the folder is not writable.
	 *
	 * @return bool
	 */
	public static function install() {
		if ( self::is_installed() ) {
			return true;
		}
		$fs = self::filesystem();
		if ( ! $fs ) {
			return false;
		}
		if ( ! $fs->is_dir( WPMU_PLUGIN_DIR ) && ! $fs->mkdir( WPMU_PLUGIN_DIR, FS_CHMOD_DIR ) ) {
			return false;
		}
		return (bool) $fs->put_contents( self::target(), self::contents(), FS_CHMOD_FILE ) && self::is_installed();
	}

	/**
	 * Removes the loader.
	 */
	public static function remove() {
		$fs = self::filesystem();
		if ( $fs && $fs->exists( self::target() ) ) {
			$fs->delete( self::target() );
		}
	}

	/**
	 * Deletes every stored session and captured error.
	 */
	public static function delete_sessions() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( Session_Core::OPTION_PREFIX ) . '%', $wpdb->esc_like( Session_Core::FATAL_PREFIX ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Bulk delete of our own options.
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Direct filesystem access, or null when WordPress would need FTP credentials.
	 *
	 * @return \WP_Filesystem_Base|null
	 */
	private static function filesystem() {
		global $wp_filesystem;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		// Ask about the folder the loader is written to (or its parent while it does not exist yet).
		$context = is_dir( WPMU_PLUGIN_DIR ) ? WPMU_PLUGIN_DIR : dirname( WPMU_PLUGIN_DIR );
		if ( 'direct' !== get_filesystem_method( array(), $context ) ) {
			return null;
		}
		if ( ! WP_Filesystem( false, $context ) ) {
			return null;
		}
		return $wp_filesystem;
	}
}
