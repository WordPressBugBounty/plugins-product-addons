<?php
/**
 * Request guard for the public REST routes.
 *
 * The analytics route (set_analytics) and the upload route (upload-file) can be called by
 * anyone who can load a product page. This class holds the checks that keep them honest:
 * per-visitor and per-IP limits, a short de-duplication window for analytics events, the
 * product eligibility check, and a site-wide cap on the bytes waiting in the temporary upload
 * folder.
 *
 * Every transient key is built from server-side values hashed with wp_hash(). A request can
 * choose the values that go into the hash, but never the raw key itself.
 *
 * @package PRAD\Includes\Restapi
 */

namespace PRAD\Includes\Restapi;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Request_Guard class.
 */
class Request_Guard {

	/**
	 * Folder, under the uploads directory, where uploads wait until they reach an order.
	 *
	 * @var string
	 */
	const UPLOAD_TEMP_DIR = 'prad_option_files/temp';

	/**
	 * Transient that caches the size of the temporary upload folder.
	 *
	 * @var string
	 */
	const USAGE_KEY = 'prad_upload_temp_usage';

	/**
	 * Seconds a cached folder size is trusted before the folder is scanned again.
	 *
	 * @var int
	 */
	const USAGE_SCAN_INTERVAL = 300;

	/**
	 * Result of this request's upload check, so it is made only once.
	 *
	 * @var true|WP_Error|null
	 */
	private static $upload_checked = null;

	/**
	 * Returns the visitor IP used by the rate limits.
	 *
	 * REMOTE_ADDR is used by default. Behind a reverse proxy or CDN that address is the proxy's,
	 * so all visitors share one limit. Only return a forwarded address from the prad_client_ip
	 * filter when the proxy sets it and is trusted.
	 *
	 * @return string A valid IP address.
	 */
	public function client_ip(): string {
		// WooCommerce is required, and its own rate limits use this same lookup. It reads the forwarded
		// address behind a proxy or CDN; REMOTE_ADDR alone would put every visitor in one bucket there.
		if ( class_exists( 'WC_Geolocation' ) ) {
			$ip = (string) \WC_Geolocation::get_ip_address();
		} else {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		}

		/**
		 * Filters the visitor IP used for the public REST rate limits.
		 *
		 * @param string $ip The visitor address.
		 */
		$ip = (string) apply_filters( 'prad_client_ip', $ip );

		return false !== filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Checks one analytics event (a view or a click) and records it when it is allowed.
	 *
	 * The checks run in this order, so the cheap ones come first:
	 * 1. Per-IP request ceiling. Every call counts, valid or not.
	 * 2. De-duplication: the same visitor counts once per option, product and type within the window.
	 * 3. Eligibility: the option set is published and the product page shows it.
	 *
	 * @param int    $option_id  Option set ID, already checked by RequestApi::get_option_set_id().
	 * @param int    $product_id Product ID the option set was shown on.
	 * @param string $type       'impression_count' or 'click_count'.
	 * @return string 'recorded', 'duplicate', 'limited' or 'ineligible'.
	 */
	public function analytics_event( int $option_id, int $product_id, string $type ): string {
		$limit  = (int) apply_filters( 'prad_analytics_rate_limit', 120 );
		$window = (int) apply_filters( 'prad_analytics_rate_window', MINUTE_IN_SECONDS );

		if ( ! $this->take_slot( $this->key( 'rl_an', array( $this->client_ip() ) ), $limit, $window ) ) {
			return 'limited';
		}

		// A client that changes its user agent gets a new de-duplication key each time, so one address
		// is also limited per option set and event.
		$per_option = (int) apply_filters( 'prad_analytics_option_limit', 30 );
		if ( ! $this->take_slot( $this->key( 'rl_ano', array( $this->client_ip(), $option_id, $type ) ), $per_option, HOUR_IN_SECONDS ) ) {
			return 'limited';
		}

		$dedupe_key = $this->key( 'an', array( $option_id, $product_id, $type, $this->visitor_id( true ) ) );

		if ( false !== get_transient( $dedupe_key ) ) {
			return 'duplicate';
		}

		if ( ! $this->is_displayable( $option_id, $product_id ) ) {
			return 'ineligible';
		}

		/**
		 * Filters how long one visitor's analytics event is de-duplicated.
		 *
		 * @param int    $ttl       Seconds. Default one hour.
		 * @param string $type      'impression_count' or 'click_count'.
		 * @param int    $option_id Option set ID.
		 */
		$ttl = (int) apply_filters( 'prad_analytics_dedupe_ttl', HOUR_IN_SECONDS, $type, $option_id );
		set_transient( $dedupe_key, 1, max( 1, $ttl ) );

		return 'recorded';
	}

	/**
	 * Checks an upload request before any file is read or stored.
	 *
	 * The per-visitor limit counts every attempt, including ones that fail validation, so a
	 * flood of bad files is limited as well. The option and product checks run only when the
	 * request carries them, so an older page without those fields still uploads.
	 *
	 * @param int $files_in_request Number of file parts in the request.
	 * @param int $option_id        Option set ID from the request, or 0.
	 * @param int $product_id       Product ID from the request, or 0.
	 * @return true|WP_Error
	 */
	public function check_upload_request( int $files_in_request, int $option_id, int $product_id ) {
		// Once per request: the check can run from the route filter and again from the callback
		// (free's or Pro's), and an upload must use up one slot, not two.
		if ( null !== self::$upload_checked ) {
			return self::$upload_checked;
		}

		self::$upload_checked = $this->run_upload_checks( $files_in_request, $option_id, $product_id );

		return self::$upload_checked;
	}

	/**
	 * Registers the check on the upload route itself.
	 *
	 * Pro registers its own callback for the same route and replaces free's, so a check inside free's
	 * callback alone would not run for it. This filter runs before whichever callback is used.
	 *
	 * @return void
	 */
	public static function register_route_filter(): void {
		add_filter( 'rest_request_before_callbacks', array( new self(), 'guard_upload_route' ), 10, 3 );
	}

	/**
	 * Applies the upload checks to POST /prad/upload-file, whichever plugin handles it.
	 *
	 * @param mixed            $response Response so far, or an error.
	 * @param array            $handler  The matched route handler.
	 * @param \WP_REST_Request $request  The request.
	 * @return mixed The response unchanged, or a WP_Error to stop the request.
	 */
	public function guard_upload_route( $response, $handler, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature set by the filter.
		if ( is_wp_error( $response ) || ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() || '/prad/upload-file' !== $request->get_route() ) {
			return $response;
		}

		$files = 0;
		foreach ( $request->get_file_params() as $part ) {
			$files += is_array( $part['name'] ?? null ) ? count( $part['name'] ) : 1;
		}

		$option_id  = absint( $request->get_param( 'optionId' ) );
		$product_id = absint( $request->get_param( 'productId' ) );
		if ( $option_id && 'prad_option' !== get_post_type( $option_id ) ) {
			$option_id = 0;
		}

		$result = $this->check_upload_request( $files, $option_id, $product_id );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => (int) $result->get_error_data() ? (int) $result->get_error_data() : 400 ) );
		}

		return $response;
	}

	/**
	 * Runs the upload checks. See check_upload_request().
	 *
	 * @param int $files_in_request Number of file parts in the request.
	 * @param int $option_id        Option set ID from the request, or 0.
	 * @param int $product_id       Product ID from the request, or 0.
	 * @return true|WP_Error
	 */
	private function run_upload_checks( int $files_in_request, int $option_id, int $product_id ) {
		$max_files = (int) apply_filters( 'prad_upload_max_files_per_request', 1 );

		if ( $max_files > 0 && $files_in_request > $max_files ) {
			return new WP_Error(
				'prad_upload_too_many_files',
				sprintf(
					/* translators: %d: maximum number of files per request. */
					_n( 'Please upload only %d file at a time.', 'Please upload up to %d files at a time.', $max_files, 'product-addons' ),
					$max_files
				),
				400
			);
		}

		$limit  = (int) apply_filters( 'prad_upload_rate_limit', 30 );
		$window = (int) apply_filters( 'prad_upload_rate_window', 10 * MINUTE_IN_SECONDS );

		if ( ! $this->take_slot( $this->key( 'rl_up', array( $this->visitor_id( false ) ) ), $limit, $window ) ) {
			return new WP_Error(
				'prad_upload_rate_limited',
				__( 'You have sent too many files in a short time. Please wait a few minutes and try again. If this keeps happening, contact the store.', 'product-addons' ),
				429
			);
		}

		if ( $option_id && $product_id && ! $this->is_displayable( $option_id, $product_id ) ) {
			return new WP_Error(
				'prad_upload_not_available',
				__( 'This upload is not available for this product. Please contact the store.', 'product-addons' ),
				400
			);
		}

		return true;
	}

	/**
	 * Checks that a file of the given size fits under the site-wide cap on the temporary upload folder.
	 *
	 * @param int $bytes Size of the file about to be stored.
	 * @return true|WP_Error
	 */
	public function check_upload_capacity( int $bytes ) {
		/**
		 * Filters the total bytes the temporary upload folder may hold. Set to 0 to turn the cap off.
		 *
		 * @param int $max_bytes Default 5 GB.
		 */
		$max = (int) apply_filters( 'prad_upload_temp_max_bytes', 5 * 1024 * 1024 * 1024 );

		if ( ! $this->take_bytes( $bytes ) ) {
			return new WP_Error(
				'prad_upload_data_limit',
				__( 'You have uploaded a lot of data in a short time. Please wait a while and try again. If this keeps happening, contact the store.', 'product-addons' ),
				429
			);
		}

		if ( $max < 1 ) {
			return true;
		}

		if ( $this->temp_bytes() + $bytes > $max ) {
			return new WP_Error(
				'prad_upload_storage_full',
				__( 'File uploads are temporarily unavailable because the temporary upload space of the store is full. Please contact the store.', 'product-addons' ),
				503
			);
		}

		return true;
	}

	/**
	 * Adds a stored upload to the cached size of the temporary folder.
	 *
	 * Only the cached value changes here. The next scan after USAGE_SCAN_INTERVAL corrects it,
	 * including files the cleanup cron has since removed.
	 *
	 * @param int $bytes Size of the file that was stored.
	 * @return void
	 */
	public function record_upload( int $bytes ): void {
		$usage = get_transient( self::USAGE_KEY );

		if ( is_array( $usage ) && isset( $usage['bytes'] ) ) {
			$usage['bytes'] = (int) $usage['bytes'] + $bytes;
			set_transient( self::USAGE_KEY, $usage, DAY_IN_SECONDS );
		}
	}

	/**
	 * Returns the bytes in the temporary upload folder, from the cache when it is fresh enough.
	 *
	 * @return int
	 */
	private function temp_bytes(): int {
		$usage = get_transient( self::USAGE_KEY );

		/**
		 * Filters how long the size of the temporary upload folder is cached, in seconds.
		 *
		 * @param int $seconds Default 300.
		 */
		$interval = (int) apply_filters( 'prad_upload_usage_cache_ttl', self::USAGE_SCAN_INTERVAL );

		if ( is_array( $usage ) && isset( $usage['bytes'], $usage['scanned'] ) && time() - (int) $usage['scanned'] < $interval ) {
			return (int) $usage['bytes'];
		}

		$usage = array(
			'bytes'   => $this->scan_temp_dir(),
			'scanned' => time(),
		);
		set_transient( self::USAGE_KEY, $usage, DAY_IN_SECONDS );

		return (int) $usage['bytes'];
	}

	/**
	 * Adds up the files in the temporary upload folder. The folder is not searched recursively.
	 *
	 * @return int Bytes.
	 */
	private function scan_temp_dir(): int {
		$dir = $this->temp_dir();

		if ( '' === $dir ) {
			return 0;
		}

		$total = 0;
		$files = glob( trailingslashit( $dir ) . '*', GLOB_NOSORT );

		foreach ( is_array( $files ) ? $files : array() as $file ) {
			if ( is_file( $file ) && 'index.php' !== wp_basename( $file ) ) {
				$total += (int) filesize( $file );
			}
		}

		return $total;
	}

	/**
	 * Returns the real path of the temporary upload folder, but only when it sits inside the uploads directory.
	 *
	 * @return string The path, or an empty string when the folder does not exist or is outside the uploads directory.
	 */
	private function temp_dir(): string {
		$upload = wp_upload_dir( null, false );
		$base   = realpath( (string) $upload['basedir'] );
		$dir    = realpath( trailingslashit( (string) $upload['basedir'] ) . self::UPLOAD_TEMP_DIR );

		if ( false === $base || false === $dir || 0 !== strpos( $dir, trailingslashit( $base ) ) ) {
			return '';
		}

		return $dir;
	}

	/**
	 * Checks whether an option set is published and shown on the product.
	 *
	 * Uses the same list the product page renders from (get_product_option_ids()), so a
	 * filter that adds or removes options for a product is respected here too.
	 *
	 * @param int $option_id  Option set ID.
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	private function is_displayable( int $option_id, int $product_id ): bool {
		if ( $option_id < 1 || 'publish' !== get_post_status( $option_id ) ) {
			return false;
		}

		// A product page cached before this check existed, with the older script, sends no product.
		// Its events still count when the option set is published; the rate limit and the one-per-hour
		// de-duplication apply the same.
		if ( $product_id < 1 ) {
			return true;
		}

		if ( 'product' !== get_post_type( $product_id ) ) {
			return false;
		}

		$option_ids = array_map( 'absint', (array) \product_addons()->get_product_option_ids( $product_id ) );

		return in_array( $option_id, $option_ids, true );
	}

	/**
	 * Fixed-window counter. Returns false, without writing, once the limit is reached.
	 *
	 * @param string $key    Transient key from key().
	 * @param int    $limit  Requests allowed per window. Below 1 turns the limit off.
	 * @param int    $window Window length in seconds.
	 * @return bool True when the request may go on.
	 */
	private function take_slot( string $key, int $limit, int $window ): bool {
		if ( $limit < 1 ) {
			return true;
		}

		$window = max( 1, $window );
		$now    = time();
		$data   = get_transient( $key );

		if ( ! is_array( $data ) || ! isset( $data['start'], $data['count'] ) || $now - (int) $data['start'] >= $window ) {
			$data = array(
				'start' => $now,
				'count' => 0,
			);
		}

		if ( (int) $data['count'] >= $limit ) {
			return false;
		}

		++$data['count'];
		set_transient( $key, $data, $window - ( $now - (int) $data['start'] ) );

		return true;
	}

	/**
	 * Adds a file's size to the visitor's upload total for the current window.
	 *
	 * @param int $bytes Size of the file about to be stored.
	 * @return bool False, without counting the file, once it would take the visitor over the limit.
	 */
	private function take_bytes( int $bytes ): bool {
		/**
		 * Filters how many bytes one visitor may upload per window. Set to 0 to turn the limit off.
		 *
		 * @param int $max_bytes Default 300 MB.
		 */
		$limit = (int) apply_filters( 'prad_upload_visitor_max_bytes', 300 * 1024 * 1024 );

		if ( $limit < 1 ) {
			return true;
		}

		$window = max( 1, (int) apply_filters( 'prad_upload_visitor_window', HOUR_IN_SECONDS ) );
		$key    = $this->key( 'rl_upb', array( $this->visitor_id( false ) ) );
		$now    = time();
		$data   = get_transient( $key );

		if ( ! is_array( $data ) || ! isset( $data['start'], $data['bytes'] ) || $now - (int) $data['start'] >= $window ) {
			$data = array(
				'start' => $now,
				'bytes' => 0,
			);
		}

		if ( (int) $data['bytes'] + $bytes > $limit ) {
			return false;
		}

		$data['bytes'] += $bytes;
		set_transient( $key, $data, $window - ( $now - (int) $data['start'] ) );

		return true;
	}

	/**
	 * Identifies the visitor, without storing anything that identifies them.
	 *
	 * Logged-in users are identified by their user ID. Guests are identified by IP address,
	 * and for analytics also by the user agent, so the key stays specific to the visitor.
	 *
	 * @param bool $with_agent Whether a guest's user agent is part of the identity.
	 * @return string
	 */
	private function visitor_id( bool $with_agent ): string {
		$user_id = get_current_user_id();

		if ( $user_id ) {
			return 'user:' . $user_id;
		}

		$agent = '';
		if ( $with_agent && isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		}

		return 'ip:' . $this->client_ip() . '|' . $agent;
	}

	/**
	 * Builds a transient name from a prefix and hashed parts.
	 *
	 * @param string $name  Short prefix that says what the key is for.
	 * @param array  $parts Values to hash, all set by the server or validated as integers or enums.
	 * @return string Within WordPress's 172-character limit for transient names.
	 */
	private function key( string $name, array $parts ): string {
		return 'prad_' . $name . '_' . substr( wp_hash( implode( '|', $parts ) ), 0, 32 );
	}
}
