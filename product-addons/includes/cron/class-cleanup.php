<?php // phpcs:ignore
/**
 * Cleanup old files from prad_option_files folders.
 *
 * @package PRAD
 */
namespace PRAD\Includes\Cron;

use PRAD\Includes\Xpo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cleanup
 *
 * Handles scheduled cleanup of old files in prad_option_files folders.
 *
 * @package PRAD
 */
class Cleanup {
	/**
	 * Constructor.
	 * Adds the cleanup action. The cron event itself is scheduled on plugin
	 * activation (see product-addons.php) rather than here, since this class
	 * is only reachable via the plugins_loaded-deferred init chain.
	 */
	public function __construct() {
		add_action( 'prad_cleanup_upload_files', array( $this, 'cleanup_old_files_callback' ) );
	}

	/**
	 * Days after which uploads that never reached an order are deleted, while the
	 * "Files that are uploaded but not placed in order" setting has never been saved.
	 */
	const DEFAULT_TEMP_DAYS = 365;

	/**
	 * Delete files older than the configured number of days from prad_option_files subfolders.
	 *
	 * Order files are kept until the store owner sets a number of days. Uploads that never
	 * reached an order are deleted after DEFAULT_TEMP_DAYS unless the setting says otherwise;
	 * saving it as 0 keeps them.
	 *
	 * @return void
	 */
	public function cleanup_old_files_callback() {
		$upload_dir = wp_upload_dir();
		$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'prad_option_files/';
		$now        = time();

		$temp_days_raw            = Xpo::get_prad_settings_item( 'uploadTempRemove', '' );
		$temp_days_raw            = '' === $temp_days_raw || null === $temp_days_raw ? self::DEFAULT_TEMP_DAYS : $temp_days_raw;
		$order_placed_days_raw    = Xpo::get_prad_settings_item( 'uploadOrderPlacedRemove', '' );
		$order_completed_days_raw = Xpo::get_prad_settings_item( 'uploadOrderCompletedRemove', '' );

		$folders = array(
			'temp'            => $temp_days_raw,
			'order_placed'    => $order_placed_days_raw,
			'order_completed' => $order_completed_days_raw,
		);

		foreach ( $folders as $folder => $days_raw ) {
			if ( empty( $days_raw ) || absint( $days_raw ) <= 0 ) {
				continue;
			}
			$days = absint( $days_raw );
			$dir  = $base_dir . $folder;
			if ( is_dir( $dir ) ) {
				$files = glob( $dir . '/*' );
				if ( ! empty( $files ) ) {
					foreach ( $files as $file ) {
						if ( 'index.php' === wp_basename( $file ) ) {
							continue; // Keeps the folder from being listed; see Functions::prevent_upload_dir_listing().
						}
						if ( is_file( $file ) && ( $now - filemtime( $file ) ) > ( $days * DAY_IN_SECONDS ) ) {
							wp_delete_file( $file );
						}
					}
				}
			}
		}
	}
}
