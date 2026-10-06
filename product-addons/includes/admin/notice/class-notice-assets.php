<?php
/**
 * Notice assets.
 *
 * @package PRAD\Notice
 */

namespace PRAD\Includes\Admin\Notice;

defined( 'ABSPATH' ) || exit;

/**
 * The stylesheet and script shared by every notice. Queue them only when a notice will show.
 */
final class Notice_Assets {

	/**
	 * Handle of the stylesheet shared by every notice.
	 */
	const STYLESHEET = 'prad-notice';

	/**
	 * Handle of the countdown script.
	 */
	const COUNTDOWN_SCRIPT = 'prad-notice-countdown';

	/**
	 * Queue assets/css/prad-notice.css.
	 *
	 * @return void
	 */
	public static function enqueue_stylesheet() {
		wp_enqueue_style( self::STYLESHEET, PRAD_URL . 'assets/css/prad-notice.css', array(), PRAD_VER );
	}

	/**
	 * Queue the countdown script in the footer.
	 *
	 * @return void
	 */
	public static function enqueue_countdown_script() {
		wp_enqueue_script( self::COUNTDOWN_SCRIPT, PRAD_URL . 'assets/js/prad-notice-countdown.js', array( 'jquery' ), PRAD_VER, true );
	}
}
