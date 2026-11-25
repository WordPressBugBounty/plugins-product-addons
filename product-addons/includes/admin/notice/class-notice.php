<?php
/**
 * Admin notices: sale campaigns, hello bar config and promo links.
 *
 * @package PRAD\Notice
 */

namespace PRAD\Includes\Admin\Notice;

use PRAD\Includes\Xpo;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/interface-notice-type.php';
require_once __DIR__ . '/class-notice-assets.php';
require_once __DIR__ . '/class-abstract-campaign-notice.php';
require_once __DIR__ . '/types/class-banner-notice.php';
require_once __DIR__ . '/types/class-content-notice.php';
require_once __DIR__ . '/types/class-image-notice.php';
require_once __DIR__ . '/class-promo-links.php';

/**
 * Plugin Notice
 */
class Notice {

	/**
	 * Most stray dismissal rows maybe_remove_stray_dismissals() deletes in one request.
	 */
	const STRAY_BATCH = 500;

	/**
	 * Campaigns showing on this request. Null until first worked out.
	 *
	 * @var Abstract_Campaign_Notice[]|null
	 */
	private $active_campaigns = null;

	/**
	 * Notice Priority
	 *
	 * @var string $plugin_notice_priority
	 */
	private $plugin_notice_priority = 20;

	/**
	 * Notice Priority
	 *
	 * @var string $plugin_notice_priority
	 */
	private $plugin_notice_priority_key = 'wowaddons';

	/**
	 * Notice Constructor
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'admin_notices_callback' ) );
		add_action( 'admin_init', array( $this, 'set_dismiss_notice_callback' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_remove_stray_dismissals' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// REST API routes.
		add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );

		add_filter( 'xpo_active_notice_lists', array( $this, 'handle_xpo_active_notice_lists' ), 99, 1 );

		// Upgrade link on the Plugins page and upgrade item in the WowAddons menu.
		new Promo_Links();
	}

	/**
	 * Registers REST API endpoints.
	 *
	 * @return void
	 */
	public function register_rest_route() {
		$routes = array(
			// Hello Bar.
			array(
				'endpoint'            => 'hello_bar',
				'methods'             => 'POST',
				'callback'            => array( $this, 'hello_bar_callback' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'type' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'hello_bar' ),
					),
					'id'   => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => self::get_hellobar_keys(),
					),
				),
			),
		);

		foreach ( $routes as $route ) {
			register_rest_route(
				'prad',
				$route['endpoint'],
				array(
					array(
						'methods'             => $route['methods'],
						'callback'            => $route['callback'],
						'permission_callback' => $route['permission_callback'],
						'args'                => isset( $route['args'] ) ? $route['args'] : array(),
					),
				)
			);
		}
	}

	/**
	 * Hellobar config
	 *
	 * @return array
	 */
	public static function get_hellobar_config() {
		$config = array();
		foreach ( self::get_hellobar_keys() as $key ) {
			$config[ $key ] = get_transient( Xpo::prefix_transient_name( $key ) );
		}
		return $config;
	}

	/**
	 * Hello bar ids the dashboard may dismiss, from Campaigns::hellobar_keys().
	 *
	 * The file class-campaigns.php is edited for every sale, so it is loaded inside a try: a mistake
	 * in it empties this list (hello bars can't be closed until it's fixed) instead of breaking wp-admin.
	 *
	 * @return string[]
	 */
	private static function get_hellobar_keys() {
		try {
			require_once __DIR__ . '/class-campaigns.php';
			$keys = Campaigns::hellobar_keys();
		} catch ( \Throwable $e ) {
			return array();
		}
		return is_array( $keys ) ? array_values( array_filter( $keys, 'is_string' ) ) : array();
	}

	/**
	 * Handles Hello Bar dismissal action via REST API .
	 *
	 * @param \WP_REST_Request $request REST request object .
	 * @return \WP_REST_Response
	 */
	public function hello_bar_callback( \WP_REST_Request $request ) {
		$type = $request->get_param( 'type' );
		$id   = $request->get_param( 'id' );

		// The route's args already reject unknown ids; check again in case this is called directly.
		if ( 'hello_bar' === $type && is_string( $id ) && in_array( $id, self::get_hellobar_keys(), true ) ) {
			set_transient( Xpo::prefix_transient_name( $id ), 'hide', 1296000 );
		}

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Hello Bar Action performed', 'product-addons' ),
			),
			200
		);
	}

	/**
	 * Dismiss a campaign notice from its close link.
	 *
	 * Runs on admin_init, which also fires for logged-out admin-ajax.php requests, so the
	 * request must carry the notice's own nonce, come from a user who may see campaigns, and
	 * name a campaign that exists. Only then is one dismissal stored for that campaign.
	 *
	 * @return void
	 */
	public function set_dismiss_notice_callback() {
		if ( ! isset( $_GET['prad_notice'] ) || ! self::can_see_campaigns() ) {
			return;
		}

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wpnonce'] ?? '' ) ), Abstract_Campaign_Notice::DISMISS_NONCE ) ) {
			return;
		}

		$campaign = self::find_campaign( sanitize_text_field( wp_unslash( $_GET['prad_notice'] ) ) );
		if ( $campaign ) {
			$campaign->dismiss();
		}
	}

	/**
	 * Delete, once, the dismissal rows that no campaign uses.
	 *
	 * Up to 1.8.5 the close-link handler stored any `prad_install_key` or `prad_notice`
	 * value it was sent, as an autoloaded option. Install notices no longer exist, and only
	 * the keys in the campaign registry can be dismissed now, so every other row is removed.
	 *
	 * Deletes at most STRAY_BATCH rows per request and finishes on a later one, so a site
	 * with many such rows isn't held up.
	 *
	 * @return void
	 */
	public static function maybe_remove_stray_dismissals() {
		// admin_init also fires for logged-out admin-ajax.php requests, so only a store admin runs this.
		if ( get_option( 'prad_stray_dismissals_removed' ) || ! self::can_see_campaigns() ) {
			return;
		}

		$campaigns = self::get_campaigns();
		if ( empty( $campaigns ) ) {
			return; // Registry unreadable: try again on a later request rather than delete real dismissals.
		}

		$keep = array();
		foreach ( $campaigns as $campaign ) {
			if ( $campaign instanceof Abstract_Campaign_Notice ) {
				$keep[] = '_transient_' . Abstract_Campaign_Notice::DISMISS_PREFIX . $campaign->get_key();
				$keep[] = '_transient_timeout_' . Abstract_Campaign_Notice::DISMISS_PREFIX . $campaign->get_key();
			}
		}

		global $wpdb;

		// No options API finds options by name prefix.
		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time cleanup; see above.
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_prad_install_notice_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_prad_install_notice_' ) . '%',
				$wpdb->esc_like( '_transient_' . Abstract_Campaign_Notice::DISMISS_PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . Abstract_Campaign_Notice::DISMISS_PREFIX ) . '%'
			)
		);

		$stray = array_diff( (array) $names, $keep );
		foreach ( array_slice( $stray, 0, self::STRAY_BATCH ) as $name ) {
			delete_option( $name );
		}

		if ( count( $stray ) <= self::STRAY_BATCH ) {
			update_option( 'prad_stray_dismissals_removed', 1, true );
		}
	}

	/**
	 * Whether the current user may see, and so dismiss, campaign notices.
	 *
	 * @return bool
	 */
	private static function can_see_campaigns() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * The admin screen that shows campaign notices: the Plugins page, where the plugin is listed.
	 *
	 * Other admin screens, the WordPress Dashboard included, show none.
	 *
	 * @return bool
	 */
	private static function is_campaign_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'plugins' === $screen->id;
	}

	/**
	 * Find a campaign by its key.
	 *
	 * @param string $key Campaign key.
	 * @return Abstract_Campaign_Notice|null Null when no campaign has this key.
	 */
	private static function find_campaign( $key ) {
		if ( '' === $key ) {
			return null;
		}
		foreach ( self::get_campaigns() as $campaign ) {
			if ( $campaign instanceof Abstract_Campaign_Notice && $campaign->get_key() === $key ) {
				return $campaign;
			}
		}
		return null;
	}

	/**
	 * Every registered campaign, live or not.
	 *
	 * The registry is the file edited for every sale. It is loaded here, not at the top, so a
	 * mistake in it (even a syntax error) hides the campaigns instead of breaking wp-admin.
	 *
	 * @return array
	 */
	private static function get_campaigns() {
		try {
			require_once __DIR__ . '/class-campaigns.php';
			$campaigns = Campaigns::all();
		} catch ( \Throwable $e ) {
			self::log_error( $e );
			return array();
		}
		return is_array( $campaigns ) ? $campaigns : array();
	}

	/**
	 * Admin Notices Callback
	 *
	 * @return void
	 */
	public function admin_notices_callback() {
		$this->prad_dashboard_notice_callback();
	}

	/**
	 * Admin Dashboard Notice Callback
	 *
	 * @return void
	 */
	public function prad_dashboard_notice_callback() {
		if ( $this->is_available_for_notice() ) {
			$this->prad_dashboard_banner_notice();
			$this->prad_dashboard_content_notice();
			$this->prad_dashboard_image_banner_notice();

		}
	}

	/**
	 * Dashboard Banner Notice
	 *
	 * @param bool $return_bool True to only report whether a banner would show.
	 * @return bool|void
	 */
	public function prad_dashboard_banner_notice( $return_bool = false ) {
		return $this->render_campaigns( Banner_Notice::class, $return_bool );
	}

	/**
	 * Queue the stylesheets and scripts for the notices that will show on this page.
	 *
	 * Runs on admin_enqueue_scripts, before admin_notices, so the styles load in <head>.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( $this->is_available_for_notice() ) {
			foreach ( $this->get_active_campaigns() as $campaign ) {
				$campaign->enqueue_assets();
			}
		}
	}

	/**
	 * Banner JS
	 *
	 * @deprecated The countdown script is now the file assets/js/prad-notice-countdown.js. This queues it.
	 *
	 * @return void
	 */
	public function prad_banner_notice_js() {
		Notice_Assets::enqueue_countdown_script();
	}

	/**
	 * Dashboard Content Notice
	 *
	 * @param bool $return_bool True to only report whether a content notice would show.
	 * @return bool|void
	 */
	public function prad_dashboard_content_notice( $return_bool = false ) {
		return $this->render_campaigns( Content_Notice::class, $return_bool );
	}

	/**
	 * Handle Plugin Notice for all plugins
	 *
	 * @param array $active_lists Lists of all active plugin notice.
	 * @return array
	 */
	public function handle_xpo_active_notice_lists( $active_lists ) {
		if ( ! empty( $this->get_active_campaigns() ) ) {
			$active_lists[ $this->plugin_notice_priority_key ] = $this->plugin_notice_priority;
		}
		return $active_lists;
	}

	/**
	 * Handle Plugin Notice for all plugins
	 *
	 * @return bool
	 */
	public function is_available_for_notice() {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared on purpose: every WPXPO plugin adds its notice priority here, so only one plugin's notice shows at a time.
		$active_notices = apply_filters( 'xpo_active_notice_lists', array() );
		if ( empty( $active_notices ) ) {
			return true;
		}
		asort( $active_notices );
		return array_key_first( $active_notices ) === $this->plugin_notice_priority_key;
	}

	/**
	 * Dashboard Image Banner Notice
	 *
	 * @param bool $return_bool True to only report whether an image banner would show.
	 * @return bool|void
	 */
	public function prad_dashboard_image_banner_notice( $return_bool = false ) {
		return $this->render_campaigns( Image_Notice::class, $return_bool );
	}

	/**
	 * Campaigns that should show on this request, in display order.
	 *
	 * Worked out once per request: the xpo_active_notice_lists filter and the render pass both need it,
	 * and each campaign's dismissal check is an uncached database read.
	 *
	 * @param string $type Optional class name to keep only one kind of campaign.
	 * @return Abstract_Campaign_Notice[]
	 */
	private function get_active_campaigns( $type = '' ) {
		if ( null === $this->active_campaigns ) {
			$this->active_campaigns = array();

			$campaigns = self::can_see_campaigns() && self::is_campaign_screen() ? self::get_campaigns() : array();

			foreach ( $campaigns as $campaign ) {
				try {
					if ( $campaign instanceof Abstract_Campaign_Notice && $campaign->should_display() ) {
						$this->active_campaigns[] = $campaign;
					}
				} catch ( \Throwable $e ) {
					self::log_error( $e );
				}
			}
		}

		if ( '' === $type ) {
			return $this->active_campaigns;
		}
		return array_values(
			array_filter(
				$this->active_campaigns,
				function ( $campaign ) use ( $type ) {
					return $campaign instanceof $type;
				}
			)
		);
	}

	/**
	 * Print every live campaign of one kind, or report whether there is one.
	 *
	 * @param string $type        Campaign class name.
	 * @param bool   $return_bool True to only report whether one would show.
	 * @return bool|void
	 */
	private function render_campaigns( $type, $return_bool ) {
		$campaigns = $this->get_active_campaigns( $type );

		if ( $return_bool ) { // Early return for Other plugin notice.
			return ! empty( $campaigns );
		}

		foreach ( $campaigns as $campaign ) {
			$this->render_safely( $campaign );
		}
	}

	/**
	 * Print one notice. It's buffered, so a notice that fails halfway leaves no broken markup behind.
	 *
	 * @param Notice_Type $notice Notice to print.
	 * @return void
	 */
	private function render_safely( Notice_Type $notice ) {
		ob_start();
		try {
			$notice->render();
			ob_end_flush();
		} catch ( \Throwable $e ) {
			ob_end_clean();
			self::log_error( $e );
		}
	}

	/**
	 * Record a notice failure when debugging. Notices are never worth breaking wp-admin for.
	 *
	 * @param \Throwable $e What went wrong.
	 * @return void
	 */
	private static function log_error( \Throwable $e ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'WowAddons notice: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only.
		}
	}
}
