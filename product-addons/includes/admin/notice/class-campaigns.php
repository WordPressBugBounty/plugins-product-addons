<?php
/**
 * Campaign registry.
 *
 * @package PRAD\Notice
 */

namespace PRAD\Includes\Admin\Notice;

defined( 'ABSPATH' ) || exit;

/**
 * Every dated campaign notice WowAddons can show. This is the only file to edit for a new sale.
 *
 * To add a campaign, copy an entry from the matching list and change it:
 * - Use a new `key` every time. Reusing an old key brings back a dismissal the user made last time.
 * - Write dates as 'YYYY-MM-DD HH:MM Asia/Dhaka'. Start at 00:00, end at 23:59.
 * - Only list the settings that differ from the defaults in the notice class
 *   (Banner_Notice, Content_Notice, Image_Notice).
 *
 * Past campaigns stay here as examples. They have ended, so they never display.
 *
 * When two campaigns are live at once they all show, in this order: banners, content notices, image banners.
 */
final class Campaigns {

	/**
	 * All campaigns, in display order.
	 *
	 * @return Abstract_Campaign_Notice[]
	 */
	public static function all() {
		return array_merge( self::banners(), self::content_notices(), self::image_banners() );
	}

	/**
	 * Hello bar ids the dashboard may dismiss. Every `id` in src/components/hellobar/index.js
	 * must be listed here, or its bar can't be hidden: add the id here when you add a hello bar there.
	 *
	 * @return string[]
	 */
	public static function hellobar_keys() {
		return array(
			'prad_helloBar_regular_sale_2026_v1',
			'prad_helloBar_holiday_sale_2026_v1',
			'prad_helloBar_black_friday_2026_v1',
			'prad_helloBar_flash_sale_2026_v11',
		);
	}

	/**
	 * Sales for the "Upgrade to Pro" link on the Plugins page. The first live one replaces the link's
	 * text and UTM key; outside them it reads "Upgrade to Pro". Dates as for campaigns.
	 *
	 * @return array[]
	 */
	public static function plugin_link_offers() {
		return array(
			array(
				'start'   => '2026-07-06 00:00 Asia/Dhaka',
				'end'     => '2026-08-01 23:59 Asia/Dhaka',
				'text'    => __( 'Summer Sale - Up to 50% OFF', 'product-addons' ),
				'utm_key' => 'summer_sale_meta',
			),
			array(
				'start'   => '2026-10-04 00:00 Asia/Dhaka',
				'end'     => '2026-10-15 23:59 Asia/Dhaka',
				'text'    => __( 'Up to 55% off', 'product-addons' ),
				'utm_key' => 'birthday',
			),
			array(
				'start'   => '2026-11-12 00:00 Asia/Dhaka',
				'end'     => '2026-12-06 23:59 Asia/Dhaka',
				'text'    => __( 'Upgrade to Pro & Save Up to 65% This Black Friday!', 'product-addons' ),
				'utm_key' => 'plugin_meta_bfcm',
			),
			array(
				'start'   => '2026-12-14 00:00 Asia/Dhaka',
				'end'     => '2026-12-21 23:59 Asia/Dhaka',
				'text'    => __( 'Upgrade to Pro - Up to 40% Off', 'product-addons' ),
				'utm_key' => 'plugin_meta_regular',
			),
			array(
				'start'   => '2026-12-22 00:00 Asia/Dhaka',
				'end'     => '2027-01-17 23:59 Asia/Dhaka',
				'text'    => __( 'Upgrade to Pro - Up to 50% Off', 'product-addons' ),
				'utm_key' => 'plugin_meta_holiday',
			),
		);
	}

	/**
	 * Sales for the "Upgrade to Pro" item in the WowAddons menu. The first live one replaces the item's
	 * text; outside them it reads "Upgrade to Pro". Dates as for campaigns.
	 *
	 * @return array[]
	 */
	public static function menu_offers() {
		return array(
			array(
				'start' => '2026-01-01 00:00 Asia/Dhaka',
				'end'   => '2026-02-15 23:59 Asia/Dhaka',
				'text'  => __( 'New Year Offer!', 'product-addons' ),
			),
		);
	}

	/**
	 * Countdown banners. Images come from assets/img/dashboard_banner/{image_dir}/.
	 *
	 * @return Banner_Notice[]
	 */
	private static function banners() {
		return array(
			new Banner_Notice(
				array(
					'key'                => 'prad_countdown_banner_sale_2026_summer_v1',
					'start'              => '2026-06-28 00:00 Asia/Dhaka',
					'end'                => '2026-06-30 23:59 Asia/Dhaka',
					'image_dir'          => 'final_hours_sale', // Folder under assets/img/dashboard_banner/ holding offer.png, btn.png and bg.png.
					'text'               => 'Hurry Before It Ends!',
					'utm_key'            => 'final_hours_content',
					'brand_color'        => '#86a62c',
					'countdown_duration' => 259200, // Seconds; 3 days.
					'countdown_color'    => '#3CF357',
				)
			),
		);
	}

	/**
	 * Text and button notices.
	 *
	 * @return Content_Notice[]
	 */
	private static function content_notices() {
		return array(
			new Content_Notice(
				array(
					'key'                => 'prad_content_banner_sale_2026_summer_v1x',
					'start'              => '2026-10-04 00:00 Asia/Dhaka',
					'end'                => '2026-10-16 23:59 Asia/Dhaka',
					'utm_key'            => 'flash_sale_db',
					'content_heading'    => __( 'Flash Sale:', 'product-addons' ),
					/* translators: %s: discount percentage */
					'content_subheading' => __( 'Enjoy up to %s on WowAddons Pro.', 'product-addons' ),
					'discount_content'   => '  55% OFF',
					'icon'               => PRAD_URL . 'assets/img/dashboard_banner/discount_55.svg',
					'is_discount_logo'   => true,
				)
			),
		);
	}

	/**
	 * Full-image banners.
	 *
	 * @return Image_Notice[]
	 */
	private static function image_banners() {
		return array(
			new Image_Notice(
				array(
					'key'        => 'prad_image_banner_sale_2026_summer_v2',
					'start'      => '2026-08-09 00:00 Asia/Dhaka',
					'end'        => '2026-08-16 23:59 Asia/Dhaka',
					'banner_src' => PRAD_URL . 'assets/img/dashboard_banner/spring_disount.png',
					'utm_key'    => 'sub_menu_offer',
				)
			),
		);
	}
}
