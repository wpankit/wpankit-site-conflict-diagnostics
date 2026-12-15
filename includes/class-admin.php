<?php
/**
 * Admin screen, admin bar status and housekeeping.
 *
 * @package WPAnkit\SiteConflictDiagnostics
 */

namespace WPAnkit\SiteConflictDiagnostics;

defined( 'ABSPATH' ) || exit;

/**
 * Admin integration.
 */
final class Admin {

	const PAGE = 'wpankit-site-conflict-diagnostics';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 1000 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bar_style' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'bar_style' ) );
		add_action( 'wp_logout', array( __CLASS__, 'on_logout' ) );
		add_action( 'admin_init', array( __CLASS__, 'heal_loader' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'plugin_action_links_' . Session_Core::BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability needed for everything here.
	 *
	 * @return string
	 */
	public static function capability() {
		return Session_Core::capability();
	}

	/**
	 * Tools → Site Conflict Diagnostics.
	 */
	public static function menu() {
		add_management_page(
			__( 'Site Conflict Diagnostics', 'wpankit-site-conflict-diagnostics' ),
			__( 'Site Conflict Diagnostics', 'wpankit-site-conflict-diagnostics' ),
			self::capability(),
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Find a conflict', 'wpankit-site-conflict-diagnostics' ) . '</a>' );
		return $links;
	}

	/**
	 * Page shell; the app is drawn by assets/admin.js.
	 */
	public static function render() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		echo '<div class="wrap wpscd-wrap"><h1>' . esc_html__( 'Site Conflict Diagnostics', 'wpankit-site-conflict-diagnostics' ) . '</h1>';
		if ( ! Loader_Installer::is_installed() ) {
			self::manual_loader_help();
		}
		echo '<div id="wpscd-app" aria-live="polite"><p>' . esc_html__( 'Loading…', 'wpankit-site-conflict-diagnostics' ) . '</p></div>';
		echo '<noscript><p>' . esc_html__( 'Site Conflict Diagnostics needs JavaScript to run its checks.', 'wpankit-site-conflict-diagnostics' ) . '</p></noscript></div>';
	}

	/**
	 * Explains how to add the loader by hand when mu-plugins is not writable.
	 */
	private static function manual_loader_help() {
		echo '<div class="notice notice-error inline"><p><strong>' . esc_html__( 'Site Conflict Diagnostics could not add its loader.', 'wpankit-site-conflict-diagnostics' ) . '</strong> '
			. esc_html__( 'Your must-use plugins folder is not writable. Save the code below as this file, then reload this page:', 'wpankit-site-conflict-diagnostics' ) . '</p><p><code>'
			. esc_html( str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( Loader_Installer::target() ) ) ) . '</code></p>'
			. '<p><textarea class="large-text code" rows="12" readonly aria-label="' . esc_attr__( 'Loader code', 'wpankit-site-conflict-diagnostics' ) . '">'
			. esc_textarea( Loader_Installer::contents() ) . '</textarea></p></div>';
	}

	/**
	 * Scripts and data for the app.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'tools_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wpscd-admin', WPSCD_URL . 'assets/admin.css', array(), WPSCD_VERSION );
		wp_enqueue_script( 'wpscd-admin', WPSCD_URL . 'assets/admin.js', array( 'wp-i18n', 'wp-api-fetch' ), WPSCD_VERSION, true );
		wp_set_script_translations( 'wpscd-admin', 'wpankit-site-conflict-diagnostics' );

		$names   = Runner::plugin_names();
		$plugins = array();
		foreach ( Runner::active_plugins() as $basename ) {
			$plugins[] = array(
				'basename' => $basename,
				'name'     => isset( $names[ $basename ] ) ? $names[ $basename ] : $basename,
			);
		}
		$default = Runner::default_theme();
		$theme   = wp_get_theme();

		wp_localize_script(
			'wpscd-admin',
			'wpscdData',
			array(
				'home'         => home_url( '/' ),
				'admin'        => admin_url(),
				'plugins'      => $plugins,
				'theme'        => $theme->get( 'Name' ),
				'defaultTheme' => $default ? wp_get_theme( $default )->get( 'Name' ) : '',
				'rescueUrl'    => add_query_arg( 'wpscd-rescue', (string) get_option( Session_Core::OPTION_RESCUE, '' ), home_url( '/' ) ),
				'exitUrl'      => Runner::exit_url(),
				'loaderOk'     => Loader_Installer::is_installed(),
				'pluginsUrl'   => admin_url( 'plugins.php' ),
			)
		);
	}

	/**
	 * S2: status in the admin bar on every page while a session runs.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar( $bar ) {
		$session = Session_Core::current();
		if ( ! $session || 'report' === $session['mode'] || ! current_user_can( self::capability() ) ) {
			return;
		}
		$title = 'rescue' === $session['mode']
			? __( 'Site Conflict Diagnostics: plugins off for you only', 'wpankit-site-conflict-diagnostics' )
			/* translators: %d: round number. */
			: sprintf( __( 'Site Conflict Diagnostics: round %d, only you see this', 'wpankit-site-conflict-diagnostics' ), (int) $session['round'] );
		$bar->add_node(
			array(
				'id'    => 'wpscd-status',
				'title' => esc_html( $title ),
				'href'  => admin_url( 'tools.php?page=' . self::PAGE ),
				'meta'  => array( 'class' => 'wpscd-bar' ),
			)
		);
		$bar->add_node(
			array(
				'parent' => 'wpscd-status',
				'id'     => 'wpscd-exit',
				'title'  => esc_html__( 'Exit and turn everything back on', 'wpankit-site-conflict-diagnostics' ),
				'href'   => Runner::exit_url(),
			)
		);
	}

	/**
	 * Admin bar colour while a session runs.
	 */
	public static function bar_style() {
		$session = Session_Core::current();
		if ( ! $session || 'report' === $session['mode'] || ! is_admin_bar_showing() ) {
			return;
		}
		wp_register_style( 'wpscd-bar', false, array(), WPSCD_VERSION );
		wp_enqueue_style( 'wpscd-bar' );
		wp_add_inline_style( 'wpscd-bar', '#wpadminbar .wpscd-bar > .ab-item{background:#b32d2e;color:#fff}#wpadminbar .wpscd-bar:hover > .ab-item{background:#8a2424!important;color:#fff!important}' );
	}

	/**
	 * S3: logging out ends the session.
	 */
	public static function on_logout() {
		$session = Session_Core::current();
		if ( $session ) {
			Session_Core::end( $session['id'] );
		}
	}

	/**
	 * Re-adds the loader after an update or if someone deleted it.
	 */
	public static function heal_loader() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		Session_Core::ensure_keys();
		if ( ! Loader_Installer::is_installed() ) {
			Loader_Installer::install();
		}
	}

	/**
	 * Notices on other screens while a session runs.
	 */
	public static function notices() {
		$session = Session_Core::current();
		$screen  = get_current_screen();
		if ( ! $session || 'report' === $session['mode'] || ! $screen || 'tools_page_' . self::PAGE === $screen->id ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>'
			. esc_html__( 'Site Conflict Diagnostics is running: some plugins are switched off for you only. Plugin activation changes are paused until you exit.', 'wpankit-site-conflict-diagnostics' )
			. ' <a href="' . esc_url( Runner::exit_url() ) . '">' . esc_html__( 'Exit now', 'wpankit-site-conflict-diagnostics' ) . '</a></p></div>';
	}
}
