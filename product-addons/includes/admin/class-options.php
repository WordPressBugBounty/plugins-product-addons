<?php //phpcs:ignore
/**
 * Options Action.
 *
 * @package PRAD\Options
 * @since v.1.0.0
 */

namespace PRAD\Includes\Admin;

defined( 'ABSPATH' ) || exit;

use PRAD\Includes\Xpo;

/**
 * Options class.
 */
class Options {

	/**
	 * Setup class.
	 *
	 * @since v.1.0.0
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'handle_external_redirects' ) );
		add_action( 'admin_menu', array( $this, 'menu_page_callback' ) );
		add_action( 'in_admin_header', array( $this, 'remove_all_notices' ) );

		add_filter( 'plugin_action_links_' . PRAD_BASE, array( $this, 'plugin_action_links_callback' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_settings_meta' ), 10, 2 );
	}

	/**
	 * Adds quick action links below the plugin name.
	 *
	 * @param array $links Default plugin action links.
	 * @return array Modified plugin action links.
	 */
	public function plugin_action_links_callback( $links ) {

		$setting_link = array(
			'prad_options' => '<a href="' . esc_url( admin_url( 'admin.php?page=prad-dashboard#lists' ) ) . '">' . esc_html__( 'Options', 'product-addons' ) . '</a>',
		);

		return array_merge( $setting_link, $links );
	}

	/**
	 * Adds extra links to the plugin row meta on the plugins page.
	 *
	 * @param array  $links Existing plugin meta links.
	 * @param string $file  Plugin file path.
	 * @return array Modified plugin meta links.
	 */
	public function plugin_settings_meta( $links, $file ) {
		if ( strpos( $file, 'product-addons.php' ) !== false ) {
			$new_links = array(
				'prad_docs'    => '<a href="https://wpxpo.com/docs/wowaddons/?utm_source=db-wowaddons-plugin&utm_medium=doc&utm_campaign=wowaddons-dashboard" target="_blank">' . esc_html__( 'Docs', 'product-addons' ) . '</a>',
				'prad_support' => '<a href="https://account.wpxpo.com/contact/" target="_blank">' . esc_html__( 'Support', 'product-addons' ) . '</a>',
			);
			$links     = array_merge( $links, $new_links );
		}
		return $links;
	}

	/**
	 * Admin Menu Option Page
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public static function menu_page_callback() {
		$menupage_cap = Xpo::prad_old_view_permisson_handler();

		add_menu_page(
			__( 'WowAddons', 'product-addons' ),
			__( 'WowAddons', 'product-addons' ),
			$menupage_cap,
			'prad-dashboard',
			array( self::class, 'tab_page_content' ),
			PRAD_URL . '/assets/img/wowaddons-icon-black-white.svg',
			58.5
		);

		add_submenu_page(
			'prad-dashboard',
			__( 'WowAddons Dashboard', 'product-addons' ),
			__( 'Dashboard', 'product-addons' ),
			$menupage_cap,
			'prad-dashboard'
		);

		$menu_lists              = array();
		$menu_lists['lists']     = esc_html__( 'Option Set', 'product-addons' );
		$menu_lists['analytics'] = esc_html__( 'Analytics', 'product-addons' );
		$menu_lists['settings']  = esc_html__( 'Settings', 'product-addons' );

		// A plain link to the dashboard: with no callback, WordPress uses the slug as the URL.
		add_submenu_page(
			'edit.php?post_type=product',
			__( 'WowAddons', 'product-addons' ),
			__( 'WowAddons', 'product-addons' ),
			$menupage_cap,
			'admin.php?page=prad-dashboard#dashboard'
		);

		$menu_lists = array_merge( $menu_lists, apply_filters( 'prad_pro_menu_lists', array() ) );

		foreach ( $menu_lists as $key => $val ) {
			add_submenu_page(
				'prad-dashboard',
				$val,
				$val,
				$menupage_cap,
				'prad-dashboard#' . $key,
				array( __CLASS__, 'tab_page_content' )
			);
		}
	}

	/**
	 * Go to Pro URL Redirect
	 *
	 * Handles the legacy `go_prad_pro` link and the "Upgrade to Pro" submenu slug (`prad-pro`),
	 * so opening either URL directly lands on the pricing page. It is static because it is also
	 * registered as that submenu's page callback from a static context, and PHP 8 cannot call a
	 * non-static method statically.
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public static function handle_external_redirects() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing parameter.
		if ( ! in_array( $page, array( 'go_prad_pro', 'prad-pro' ), true ) ) {
			return;
		}

		// wp_safe_redirect() only allows the site's own host, so permit the destination for this one redirect.
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) {
				$hosts[] = 'www.wpxpo.com';
				return $hosts;
			}
		);
		wp_safe_redirect( 'https://www.wpxpo.com/product/wowaddons/' );
		exit;
	}

	/**
	 * Initial Plugin Setting
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public static function tab_page_content() {
		echo wp_kses( '<div id="prad-dashboard-wrap"></div>', apply_filters( 'prad_allowed_html_tags', array() ) );
	}

	/**
	 * Remove other plugins' admin notices from this plugin's own main dashboard.
	 *
	 * The 'prad-dashboard' screen (WowAddons > Dashboard) is the main screen of this plugin: a
	 * full-page React app that builds and manages option sets. Notices and header content that
	 * other plugins print above or inside the app root break its layout, so they are not printed
	 * on this one screen.
	 *
	 * Scope and limits:
	 * - It runs only when page=prad-dashboard. It never touches the WordPress dashboard, the
	 *   Plugins screen, or any other screen, where all notices show as usual.
	 * - Nothing is removed for good. The notices are only not printed on this one request.
	 * - This plugin shows no notice, banner or upsell of its own on this screen.
	 *
	 * Do not widen this to other screens.
	 *
	 * @since v.1.0.0
	 * @return void
	 */
	public static function remove_all_notices() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing parameter.
		if ( 'prad-dashboard' === $page ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
			remove_all_actions( 'in_admin_header' );
		}
	}
}
