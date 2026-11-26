<?php	// phpcs:ignore
/**
 * RequestAPI Action.
 *
 * @package PRAD\Options
 * @since 1.0.0
 */

namespace PRAD\Includes\Restapi;

use PRAD\Includes\Analytics;
use PRAD\Includes\Common\Hooks;
use PRAD\Includes\Xpo;
use WP_REST_Response;
use WC_Data_Store;

defined( 'ABSPATH' ) || exit;
/**
 * RequestAPI class to handle API requests.
 *
 * @since 1.0.0
 */
class RequestApi {

	/**
	 * Initialize the RequestAPI class
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
		Request_Guard::register_route_filter();
	}

	/**
	 * Register hook
	 *
	 * @since 1.0.0
	 */
	public function register_route() {
		$routes = array(
			// Single Product Page file upload.
			array(
				'endpoint'            => 'upload-file',
				'methods'             => 'POST',
				'callback'            => array( $this, 'upload_files_callback' ),
				'permission_callback' => '__return_true',
			),
			array(
				'endpoint'            => 'set_analytics',
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_analytics_data_callback' ),
				'permission_callback' => '__return_true',
			),

			// Get Analytics Data.
			array(
				'endpoint'            => 'get_analytics',
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_analytics_data_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),

			// Backend Option Listing.
			array(
				'endpoint'            => 'option_list',
				'methods'             => 'POST',
				'callback'            => array( $this, 'option_listing_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Duplicate List.
			array(
				'endpoint'            => 'list_duplicate',
				'methods'             => 'POST',
				'callback'            => array( $this, 'list_duplicate_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Import List.
			array(
				'endpoint'            => 'list_import',
				'methods'             => 'POST',
				'callback'            => array( $this, 'list_import_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Delete List.
			array(
				'endpoint'            => 'list_delete',
				'methods'             => 'POST',
				'callback'            => array( $this, 'list_delete_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Update List.
			array(
				'endpoint'            => 'list_update',
				'methods'             => 'POST',
				'callback'            => array( $this, 'list_update_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Get Option Edit Page Data.
			array(
				'endpoint'            => 'get_option',
				'methods'             => 'POST',
				'callback'            => array( $this, 'get_option_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Save Option Edit Page Data.
			array(
				'endpoint'            => 'set_option',
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_option_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Option Assign Search Products.
			array(
				'endpoint'            => 'assign_search',
				'methods'             => 'POST',
				'callback'            => array( $this, 'assign_search_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Get Assign Data.
			array(
				'endpoint'            => 'get_assign',
				'methods'             => 'POST',
				'callback'            => array( $this, 'get_assign_product_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Set Assign Data.
			array(
				'endpoint'            => 'set_assign',
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_assign_product_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			// Get Global Settings.
			array(
				'endpoint'            => 'get_global',
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_global_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Set Global Settings.
			array(
				'endpoint'            => 'set_global',
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_global_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),

			// Get Global Settings.
			array(
				'endpoint'            => 'get_settings',
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_settings_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
			),
			// Set Global Settings.
			array(
				'endpoint'            => 'set_settings',
				'methods'             => 'POST',
				'callback'            => array( $this, 'set_settings_callback' ),
				'permission_callback' => array( $this, 'prad_get_admin_permissions' ),
			),
			array(
				'endpoint'            => 'product_link',
				'methods'             => 'POST',
				'callback'            => array( $this, 'get_product_link_callback' ),
				'permission_callback' => array( $this, 'prad_get_view_only_permissions' ),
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
					),
				)
			);
		}
	}

	/**
	 * Check permissions for endpoint.
	 *
	 * @return bool
	 */
	public function prad_get_view_only_permissions() {
		return current_user_can( Xpo::prad_old_view_permisson_handler() );
	}
	/**
	 * Check permissions for Edit, Update endpoint.
	 *
	 * @return bool
	 */
	public function prad_get_admin_permissions() {
		return current_user_can( Xpo::prad_manage_admin_permisson_handler() );
	}

	/**
	 * Returns the ID as an integer when it belongs to an option set, or 0 otherwise.
	 *
	 * Every endpoint that reads or writes a post by ID checks it here first, so a
	 * request can't reach a page, product or any other post type.
	 *
	 * @param mixed $id The requested ID.
	 * @return int The option set ID, or 0 when it isn't one.
	 */
	private function get_option_set_id( $id ) {
		$id = absint( $id );
		return ( $id && 'prad_option' === get_post_type( $id ) ) ? $id : 0;
	}

	/**
	 * Retrieves option data for a given post ID.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response containing option data or an error message.
	 */
	public function get_option_callback( \WP_REST_Request $request ) {
		$params = $request->get_params();
		$id     = $this->get_option_set_id( isset( $params['id'] ) ? sanitize_text_field( $params['id'] ) : 0 );
		$post   = $id ? get_post( $id ) : null;

		if ( ! $post ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Post not found.', 'product-addons' ),
				),
				404
			);
		}

		// Prepare the response data.
		$data = array(
			'id'      => $post->ID,
			'title'   => $post->post_title,
			'status'  => $post->post_status,
			'content' => $this->get_option_set_blocks( $id ),
			'error'   => json_last_error_msg(),
		);

		// Return the success response with the post data.
		return new WP_REST_Response(
			array(
				'success' => true,
				'post'    => $data,
			),
			200
		);
	}

	/**
	 * Returns the saved blocks of an option set.
	 *
	 * When the stored value can't be unserialized (a string length no longer matches after a
	 * migration or an emoji change), the lengths are recalculated and the blocks are read again.
	 *
	 * @since 1.0.0
	 *
	 * @param int $id The option set ID.
	 * @return mixed The blocks, or false when they can't be read.
	 */
	private function get_option_set_blocks( $id ) {
		$content = get_post_meta( $id, 'prad_addons_blocks', true );

		if ( false !== $content || ! metadata_exists( 'post', $id, 'prad_addons_blocks' ) ) {
			return $content;
		}

		global $wpdb;
		$raw = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = 'prad_addons_blocks' LIMIT 1", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		if ( ! is_string( $raw ) || ! is_serialized( $raw ) ) {
			return false;
		}

		$fixed = preg_replace_callback(
			'/s:\d+:"(.*?)";(?=[a-z]:|\})/s',
			function ( $m ) {
				return 's:' . strlen( $m[1] ) . ':"' . $m[1] . '";';
			},
			$raw
		);

		$blocks = is_string( $fixed ) ? @unserialize( $fixed, array( 'allowed_classes' => false ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
		return is_array( $blocks ) ? Hooks::decode_emoji( $blocks ) : false;
	}
	/**
	 * Updates or creates option data.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure.
	 */
	public function set_option_callback( \WP_REST_Request $request ) {
		// Retrieve and sanitize request parameters.
		$params          = $request->get_params();
		$id              = isset( $params['id'] ) ? sanitize_text_field( $params['id'] ) : '';
		$title           = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : 'Untitled';
		$status          = isset( $params['status'] ) && 'publish' === $params['status'] ? 'publish' : 'draft';
		$content         = isset( $params['content'] ) && is_array( $params['content'] ) ? product_addons()->sanitize_rest_params( $params['content'] ) : '';
		$required_fields = isset( $params['required_fields'] ) && is_array( $params['required_fields'] ) ? product_addons()->sanitize_rest_params( $params['required_fields'] ) : '';
		// A 'css' parameter sent by older builders is ignored. Styles are generated on the server from the saved settings.
		$nonce = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		// Prepare the attributes for the post.
		$attr    = array(
			'post_title'   => $title,
			'post_status'  => $status,
			'post_content' => $title,
			'post_type'    => 'prad_option',
		);
		$message = 'publish' === $status
				? __( 'Option set updated & published.', 'product-addons' )
				: __( 'Option set updated & saved as a draft.', 'product-addons' );
		if ( 'new' === $id ) {
			$id = wp_insert_post( $attr );
			if ( is_wp_error( $id ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => __( 'Failed to create a new option.', 'product-addons' ),
					),
					400
				);
			}

			update_option( 'prad_first_option_created', 'yes' );
			update_post_meta( $id, 'prad_addons_blocks', $content );
			$required_options = $required_fields ? $required_fields : array();
			update_post_meta( $id, 'prad_required_options', $required_options );
			do_action( 'prad_handle_cache_on_save' );

			return new WP_REST_Response(
				array(
					'success' => true,
					'message' => $message,
					'id'      => $id,
				),
				200
			);
		} else {
			$id = $this->get_option_set_id( $id );
			if ( ! $id ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => __( 'Option set not found.', 'product-addons' ),
					),
					404
				);
			}

			$attr['ID'] = $id;
			$update     = wp_update_post( $attr, true );

			if ( is_wp_error( $update ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => __( 'Failed to update the option.', 'product-addons' ),
					),
					400
				);
			}

			update_post_meta( $id, 'prad_addons_blocks', $content );
			$required_options = $required_fields ? $required_fields : array();
			update_post_meta( $id, 'prad_required_options', $required_options );
			do_action( 'prad_handle_cache_on_save' );

			return new WP_REST_Response(
				array(
					'success' => true,
					'content' => $content,
					'message' => $message,
				),
				200
			);
		}
	}

	/**
	 * Updates the status of multiple options based on provided IDs.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure of the update.
	 */
	public function list_update_callback( \WP_REST_Request $request ) {
		$params = $request->get_params();
		$ids    = isset( $params['ids'] ) ? sanitize_text_field( $params['ids'] ) : '';
		$status = isset( $params['status'] ) ? sanitize_text_field( $params['status'] ) : '';
		$nonce  = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( empty( $ids ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No IDs provided.', 'product-addons' ),
				),
				400
			);
		}

		// Convert IDs to an array and update each option set; other IDs are skipped.
		$ids_array = array_filter( array_map( array( $this, 'get_option_set_id' ), explode( ',', $ids ) ) );
		if ( empty( $ids_array ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No option sets found for the given IDs.', 'product-addons' ),
				),
				404
			);
		}

		foreach ( $ids_array as $id ) {
			$attr = array(
				'ID'          => $id,
				'post_status' => ( 'active' === $status ) ? 'publish' : 'draft',
			);

			$update = wp_update_post( $attr, true );

			if ( is_wp_error( $update ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => sprintf(
							/* translators: %1s - Post Id, %2s - Error Message */
							__( 'Failed to update post ID: %1$s. Error: %2$s', 'product-addons' ),
							$id,
							$update->get_error_message()
						),
					),
					400
				);
			}
		}

		do_action( 'prad_handle_cache_on_save' );
		// Return success response.
		return new WP_REST_Response(
			array(
				'success' => true,
				'status'  => $status,
				'message' => __( 'Items updated successfully.', 'product-addons' ),
			),
			200
		);
	}

	/**
	 * Deletes multiple options based on provided IDs.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure of the deletion.
	 */
	public function list_delete_callback( \WP_REST_Request $request ) {
		// Retrieve and sanitize request parameters.
		$params = $request->get_params();
		$ids    = isset( $params['ids'] ) ? sanitize_text_field( $params['ids'] ) : '';
		$nonce  = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( empty( $ids ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No IDs provided.', 'product-addons' ),
				),
				400
			);
		}

		// Convert IDs to an array and delete each option set; other IDs are skipped.
		$ids_array = array_filter( array_map( array( $this, 'get_option_set_id' ), explode( ',', $ids ) ) );
		if ( empty( $ids_array ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No option sets found for the given IDs.', 'product-addons' ),
				),
				404
			);
		}

		foreach ( $ids_array as $id ) {
			/**
			 * Fires before deleting a post with a specific ID.
			 *
			 * @param int $id The ID of the post to be deleted.
			 */
			do_action( 'prad_delete_option_product_meta', $id );

			wp_delete_post( $id, true );
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Items deleted successfully.', 'product-addons' ),
			),
			200
		);
	}


	/**
	 * Duplicates an option based on the provided ID.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure of the duplication.
	 */
	public function list_duplicate_callback( \WP_REST_Request $request ) {
		// Retrieve and sanitize the request parameter.
		$params  = $request->get_params();
		$id      = isset( $params['id'] ) ? sanitize_text_field( $params['id'] ) : '';
		$content = isset( $params['content'] ) && is_array( $params['content'] ) ? product_addons()->sanitize_rest_params( $params['content'] ) : array();
		$nonce   = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( empty( $id ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'No ID provided.', 'product-addons' ),
				),
				400
			);
		}

		// Retrieve the option set and proceed with duplication.
		$id   = $this->get_option_set_id( $id );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Post not found.', 'product-addons' ),
				),
				404
			);
		}

		// Set up the arguments for duplicating the post.
		$args = array(
			'post_author'  => $post->post_author,
			'post_content' => $post->post_content,
			'post_name'    => $post->post_name,
			'post_status'  => 'draft',
			'post_title'   => $post->post_title . ' Copy',
			'post_type'    => $post->post_type,
		);

		// Insert the new post (duplicate).
		$new_id = wp_insert_post( $args );

		if ( is_wp_error( $new_id ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => sprintf(
						/* translators: %1s - Post Id */
						__( 'Failed to duplicate post ID: %s.', 'product-addons' ),
						$id
					),
				),
				400
			);
		}

		// Copy the custom meta data.
		update_option( 'prad_first_option_created', 'yes' );
		$blocks = $content ? $content : get_post_meta( $id, 'prad_addons_blocks', true );
		update_post_meta( $new_id, 'prad_addons_blocks', $blocks );

		/**
		 * Fires after an option set is duplicated, for data kept outside its blocks.
		 *
		 * @param int $new_id The copy's ID.
		 * @param int $id     The original's ID.
		 */
		do_action( 'prad_option_set_duplicated', $new_id, $id );

		// Return success response.
		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Item duplicated successfully.', 'product-addons' ),
				'new_id'  => $new_id,
			),
			200
		);
	}
	/**
	 * Import List
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure of the duplication.
	 */
	public function list_import_callback( \WP_REST_Request $request ) {
		$params  = $request->get_params();
		$title   = isset( $params['title'] ) ? sanitize_text_field( $params['title'] ) : '';
		$content = isset( $params['content'] ) && is_array( $params['content'] ) ? product_addons()->sanitize_rest_params( $params['content'] ) : array();
		$nonce   = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		$args = array(
			'post_status' => 'draft',
			'post_title'  => $title . ' Imported',
			'post_type'   => 'prad_option',
		);

		$new_id = wp_insert_post( $args );
		update_option( 'prad_first_option_created', 'yes' );
		update_post_meta( $new_id, 'prad_addons_blocks', $content );

		/**
		 * Fires after an option set is imported, for data kept outside its blocks.
		 *
		 * @param int   $new_id The new option set's ID.
		 * @param array $extras What `prad_option_set_export_extras` added to the export file. Not sanitized here: each callback must sanitize the data it stores.
		 */
		do_action( 'prad_option_set_imported', $new_id, isset( $params['extras'] ) && is_array( $params['extras'] ) ? $params['extras'] : array() );

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Imported successfully.', 'product-addons' ),
				'new_id'  => $new_id,
			),
			200
		);
	}

	/**
	 * Retrieves a list of options with search and pagination functionality.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response containing the list of options and pagination info.
	 */
	public function option_listing_callback( \WP_REST_Request $request ) {
		$params     = $request->get_params();
		$search     = isset( $params['search'] ) ? sanitize_text_field( $params['search'] ) : '';
		$paged      = isset( $params['page'] ) ? sanitize_text_field( $params['page'] ) : 1;
		$per_page   = isset( $params['per_page'] ) ? sanitize_text_field( $params['per_page'] ) : 3;
		$order      = isset( $params['order'] ) ? sanitize_text_field( $params['order'] ) : 'DESC';
		$product_id = isset( $params['product_id'] ) ? absint( $params['product_id'] ) : 0;
		$nonce      = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		$args = array(
			'post_type'      => 'prad_option',
			'posts_per_page' => $per_page,
			'order'          => $order,
			'orderby'        => 'ID',
			'post_status'    => array( 'publish', 'draft' ),
			'paged'          => $paged,
		);

		if ( $product_id ) {
			$args['post__in'] = product_addons()->get_product_option_ids( $product_id );
			$args['post__in'] = ! empty( $args['post__in'] ) ? $args['post__in'] : array( 0 );
		}

		$id_search_filter = null;

		if ( ! empty( $search ) ) {
			if ( 1 === preg_match( '/^[0-9]+$/', $search ) ) {
				$id_search_filter = function ( $where ) use ( $search ) {
					global $wpdb;
					return $where . $wpdb->prepare( " AND {$wpdb->posts}.ID LIKE %s", '%' . $wpdb->esc_like( $search ) . '%' );
				};
				add_filter( 'posts_where', $id_search_filter );
			} else {
				$args['s'] = $search;
			}
		}

		$query = new \WP_Query( $args );

		if ( $id_search_filter ) {
			remove_filter( 'posts_where', $id_search_filter );
		}
		$data       = array();
		$all_blocks = array();
		$extras     = array();
		$page_num   = 0;

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$id                = get_the_ID();
				$blocks            = get_post_meta( $id, 'prad_addons_blocks', true );
				$all_blocks[ $id ] = $blocks;

				/**
				 * Filters the data kept outside an option set's blocks that its export file carries.
				 *
				 * @param array $data The data, keyed by name.
				 * @param int   $id   The option set ID.
				 */
				$extras[ $id ] = apply_filters( 'prad_option_set_export_extras', array(), $id );
				$data[]        = array(
					'id'       => $id,
					'title'    => get_the_title(),
					'status'   => get_post_status() === 'publish',
					'options'  => is_string( $blocks ) ? substr_count( $blocks, 'blockid' ) : substr_count( wp_json_encode( $blocks ), 'blockid' ),
					'assigned' => product_addons()->get_assigned_product_data( $id ),
				);
			}
			$page_num = $query->max_num_pages;

			wp_reset_postdata();
		}

		return new WP_REST_Response(
			array(
				'success'    => true,
				'page'       => $page_num,
				'posts'      => $data,
				'all_blocks' => $all_blocks,
				'extras'     => (object) $extras,
			),
			200
		);
	}

	/**
	 * Searches for products or categories based on the provided keyword and trigger type.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response containing the search results.
	 */
	public function assign_search_callback( \WP_REST_Request $request ) {
		$params           = $request->get_params();
		$trigger_type     = isset( $params['type'] ) ? sanitize_text_field( $params['type'] ) : 'products';
		$search_keyword   = isset( $params['term'] ) ? sanitize_text_field( $params['term'] ) : '';
		$limit            = isset( $params['limit'] ) ? absint( $params['limit'] ) : 60;
		$tax_type         = isset( $params['tax_type'] ) ? sanitize_text_field( $params['tax_type'] ) : '';
		$tax_term_ids_raw = isset( $params['tax_term_ids'] ) && is_array( $params['tax_term_ids'] ) ? $params['tax_term_ids'] : array();
		$tax_term_ids     = array_map( 'absint', $tax_term_ids_raw );
		$taxonomy_map     = product_addons()->get_assign_trigger_taxonomies();

		$response_data = array();
		switch ( $trigger_type ) {
			case 'products':
				$tax_filter = array();
				if ( $tax_term_ids && isset( $taxonomy_map[ $tax_type ] ) ) {
					$tax_filter = array(
						'taxonomy' => $taxonomy_map[ $tax_type ],
						'term_ids' => $tax_term_ids,
					);
				}
				$response_data = product_addons()->get_searched_products( $search_keyword, false, $limit, array(), $tax_filter );
				break;
			default:
				if ( isset( $taxonomy_map[ $trigger_type ] ) ) {
					$response_data = product_addons()->get_searched_categories(
						array(
							'term'         => $search_keyword,
							'limit'        => $limit,
							'includes'     => '',
							'trigger_type' => $trigger_type,
						)
					);
				}
				break;
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $response_data,
			),
			200
		);
	}

	/**
	 * Get product link callback - Returns the first available product link based on assignment data.
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return \WP_REST_Response Response containing product link and success status.
	 */
	public function get_product_link_callback( \WP_REST_Request $request ) {
		$params        = $request->get_params();
		$assigned_data = isset( $params['assignedData'] ) && is_array( $params['assignedData'] ) ? product_addons()->sanitize_rest_params( $params['assignedData'] ) : array();
		$option_id     = isset( $params['optionId'] ) ? sanitize_text_field( $params['optionId'] ) : '';

		// Validate assigned data.
		if ( empty( $assigned_data ) || ! isset( $assigned_data['aType'] ) ) {
			return new WP_REST_Response(
				array(
					'success'   => false,
					'published' => false,
					'message'   => __( 'Invalid assigned data.', 'product-addons' ),
				),
				400
			);
		}
		$option_id    = $this->get_option_set_id( $option_id );
		$is_published = $option_id && 'publish' === get_post_status( $option_id );

		$assign_type = $assigned_data['aType'];

		$product_link = '';
		if ( 'specific_product' !== $assign_type && $is_published ) {
			$product_link = $this->get_first_product_link( $assigned_data );
		}

		return new WP_REST_Response(
			array(
				'success'     => true,
				'published'   => $is_published,
				'productLink' => $product_link,
			),
			200
		);
	}

	/**
	 * Get the first available product link based on assignment type.
	 *
	 * @param array $assigned_data Assignment data containing type and includes/excludes.
	 * @return string Product permalink or empty string if no product found.
	 */
	private function get_first_product_link( $assigned_data ) {
		$exclude_ids = $this->parse_exclude_ids( $assigned_data );

		switch ( $assigned_data['aType'] ) {
			case 'all_product':
				return $this->get_first_simple_product_link( $exclude_ids );
			default:
				return isset( product_addons()->get_assign_taxonomies()[ $assigned_data['aType'] ] )
					? $this->get_first_taxonomy_product_link( $assigned_data, $exclude_ids )
					: '';
		}
	}

	/**
	 * Parse exclude IDs from assigned data, handling both new object format and legacy format.
	 *
	 * @param array $assigned_data Assignment data.
	 * @return array Array of exclude product IDs.
	 */
	private function parse_exclude_ids( $assigned_data ) {
		$exclude_ids = array();

		if ( empty( $assigned_data['excludes'] ) || ! is_array( $assigned_data['excludes'] ) ) {
			return $exclude_ids;
		}

		foreach ( $assigned_data['excludes'] as $exclude_item ) {
			if ( is_array( $exclude_item ) && isset( $exclude_item['item_id'] ) ) {
				$exclude_ids[] = absint( $exclude_item['item_id'] );
			} elseif ( is_numeric( $exclude_item ) ) {
				// Fallback for legacy format.
				$exclude_ids[] = absint( $exclude_item );
			}
		}

		return array_filter( $exclude_ids );
	}

	/**
	 * Get the first simple product link, excluding specified products.
	 *
	 * @param array $exclude_ids Product IDs to exclude.
	 * @return string Product permalink or empty string.
	 */
	private function get_first_simple_product_link( $exclude_ids ) {
		$data_store  = WC_Data_Store::load( 'product' );
		$product_ids = $data_store->search_products( '', '', true, false, 99, array(), $exclude_ids );

		foreach ( $product_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product && $product->get_type() !== 'variation' && $product->get_status() === 'publish' ) {
				return get_permalink( $product_id );
			}
		}

		return '';
	}

	/**
	 * Get the first product link from taxonomy terms.
	 *
	 * @param array $assigned_data Assignment data.
	 * @param array $exclude_ids   Product IDs to exclude.
	 * @return string Product permalink or empty string.
	 */
	private function get_first_taxonomy_product_link( $assigned_data, $exclude_ids ) {
		if ( empty( $assigned_data['includes'] ) || ! is_array( $assigned_data['includes'] ) ) {
			return '';
		}

		$taxonomy = product_addons()->get_assign_taxonomies()[ $assigned_data['aType'] ] ?? '';
		if ( ! $taxonomy ) {
			return '';
		}

		// Parse term IDs and get products in one optimized flow.
		$all_product_ids = array();

		foreach ( $assigned_data['includes'] as $include_item ) {
			$term_id = 0;
			if ( is_array( $include_item ) && isset( $include_item['item_id'] ) ) {
				$term_id = absint( $include_item['item_id'] );
			} elseif ( is_numeric( $include_item ) ) {
				$term_id = absint( $include_item );
			}

			if ( $term_id ) {
				$term_products = get_objects_in_term( $term_id, $taxonomy );
				if ( ! empty( $term_products ) ) {
					$all_product_ids = array_merge( $all_product_ids, $term_products );
				}
			}
		}

		// Process and find first valid product.
		if ( ! empty( $all_product_ids ) ) {
			$unique_products   = array_unique( array_map( 'absint', $all_product_ids ) );
			$filtered_products = ! empty( $exclude_ids ) ? array_diff( $unique_products, $exclude_ids ) : $unique_products;

			foreach ( $filtered_products as $product_id ) {
				$product = wc_get_product( $product_id );
				if ( $product && $product->get_type() !== 'variation' && $product->get_status() === 'publish' ) {
					return get_permalink( $product_id );
				}
			}
		}

		return '';
	}

	/**
	 * Retrieves assigned product data based on the provided option ID.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST request object containing the option ID.
	 *
	 * @return \WP_REST_Response The REST response containing the assigned data or an error message.
	 */
	public function get_assign_product_callback( \WP_REST_Request $request ) {
		$request_params = $request->get_params();
		$option_id      = $this->get_option_set_id( ! empty( $request_params['option_id'] ) ? sanitize_text_field( $request_params['option_id'] ) : 0 );

		if ( $option_id ) {
			return new WP_REST_Response(
				array(
					'success'  => true,
					'assigned' => product_addons()->get_assigned_product_data( $option_id ),
				),
				200
			);
		}

		// If option_id is missing, return a message indicating the issue.
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => 'Option ID Missing',
			),
			400
		);
	}


	/**
	 * Set assigned product data for a given option.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST request object containing the option ID and assignment data.
	 *
	 * @return \WP_REST_Response The REST response containing the success message or an error response.
	 */
	public function set_assign_product_callback( \WP_REST_Request $request ) {
		$params    = $request->get_params();
		$option_id = $this->get_option_set_id( ! empty( $params['option_id'] ) ? sanitize_text_field( $params['option_id'] ) : 0 );
		$nonce     = isset( $params['wpnonce'] ) ? sanitize_text_field( $params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( empty( $option_id ) ) {
			return new WP_REST_Response(
				array(
					'success'  => false,
					'response' => array(
						'message' => __( 'No ID found', 'product-addons' ),
					),
				),
				400
			);
		}

		$raw_data = isset( $params['raw_data'] ) ? product_addons()->sanitize_rest_params( $params['raw_data'] ) : array();

		// Only the assignment types this install supports are accepted; more are added through prad_assign_taxonomies.
		$assign_taxonomies = product_addons()->get_assign_taxonomies();
		$assign_type       = isset( $raw_data['aType'] ) ? $raw_data['aType'] : '';
		if ( ! in_array( $assign_type, array( 'specific_product', 'all_product' ), true ) && ! isset( $assign_taxonomies[ $assign_type ] ) ) {
			return new WP_REST_Response(
				array(
					'success'  => false,
					'response' => array(
						'message' => __( 'Invalid assignment type.', 'product-addons' ),
					),
				),
				400
			);
		}

		/**
		 * Fires when an option set's assignment is being saved, with everything the builder sent,
		 * so another plugin can save what its own fields need next to the assignment.
		 *
		 * @since 1.9.0
		 *
		 * @param int   $option_id The option set ID.
		 * @param array $params    The request's parameters.
		 */
		do_action( 'prad_set_assign_request', $option_id, $params );

		/* First Remove existing assign include / excludes meta */
		$this->handle_existing_assign_meta( $option_id );

		// Update Option Data Both Option Data and Product/Term Data.
		if ( 'specific_product' === $raw_data['aType'] ) {  // Update meta for Specific Product.
			if ( is_array( $raw_data['includes'] ) && ! empty( $raw_data['includes'] ) ) {
				foreach ( $raw_data['includes'] as $include ) {
					$meta_inc = json_decode( product_addons()->safe_stripslashes( get_post_meta( $include, 'prad_product_assigned_meta_inc', true ) ), true );
					$meta_inc = is_array( $meta_inc ) ? $meta_inc : array();

					if ( ! in_array( (string) $option_id, array_map( 'strval', $meta_inc ), true ) ) {
						$meta_inc[] = $option_id;
					}
					update_post_meta( $include, 'prad_product_assigned_meta_inc', wp_json_encode( $meta_inc ) );
				}
			}
		} elseif ( isset( $assign_taxonomies[ $raw_data['aType'] ] ) ) {  /* Update meta for Terms */
			if ( is_array( $raw_data['includes'] ) && ! empty( $raw_data['includes'] ) ) {
				foreach ( $raw_data['includes'] as $include ) {
					$meta_inc = json_decode( product_addons()->safe_stripslashes( get_term_meta( $include, 'prad_term_assigned_meta_inc', true ) ), true );
					$meta_inc = is_array( $meta_inc ) ? $meta_inc : array();

					if ( ! in_array( (string) $option_id, array_map( 'strval', $meta_inc ), true ) ) {
						$meta_inc[] = $option_id;
					}
					update_term_meta( $include, 'prad_term_assigned_meta_inc', wp_json_encode( $meta_inc ) );
				}
			}
		} elseif ( 'all_product' === $raw_data['aType'] ) {        // Update meta for All Products.
			$option_settings = json_decode( product_addons()->safe_stripslashes( get_option( 'prad_option_assign_all', '[]' ) ), true );
			$option_settings = is_array( $option_settings ) ? $option_settings : array();

			if ( ! in_array( (string) $option_id, array_map( 'strval', $option_settings ), true ) ) {
				$option_settings[] = $option_id;
			}
			update_option( 'prad_option_assign_all', wp_json_encode( $option_settings ) );
		}

		// Update Meta for Excludes Products.
		if ( is_array( $raw_data['excludes'] ) && count( $raw_data['excludes'] ) > 0 ) {
			foreach ( $raw_data['excludes'] as $exclude ) {
				$meta_exc = json_decode( product_addons()->safe_stripslashes( get_post_meta( $exclude, 'prad_product_assigned_meta_exc', true ) ), true );
				$meta_exc = is_array( $meta_exc ) ? $meta_exc : array();

				if ( ! in_array( (string) $option_id, array_map( 'strval', $meta_exc ), true ) ) {
					$meta_exc[] = $option_id;
				}
				update_post_meta( $exclude, 'prad_product_assigned_meta_exc', wp_json_encode( $meta_exc ) );
			}
		}

		// Update the option meta with the assigned data.
		update_post_meta( $option_id, 'prad_base_assigned_data', wp_json_encode( $raw_data ) );

		/**
		 * Fires after an option set's assignment is saved, so extensions can store their own
		 * assignment settings.
		 *
		 * @since 1.8.3
		 *
		 * @param int   $option_id Option set ID.
		 * @param array $raw_data  The saved assignment data.
		 */
		do_action( 'prad_option_assignment_saved', $option_id, $raw_data );

		return new WP_REST_Response(
			array(
				'success'  => true,
				'response' => array(
					'option_id' => $option_id,
					'message'   => __( 'Option Assigned Updated successfully', 'product-addons' ),
					'newData'   => json_decode( product_addons()->safe_stripslashes( get_post_meta( $option_id, 'prad_base_assigned_data', true ) ), true ),
				),
			),
			200
		);
	}

	/**
	 * Handle Existing Assign Data
	 *
	 * @since 1.0.0
	 * @param int $option_id The ID of the option to retrieve assigned data for.
	 *
	 * @return void
	 */
	public function handle_existing_assign_meta( $option_id ) {
		$assigned_data = json_decode( product_addons()->safe_stripslashes( get_post_meta( $option_id, 'prad_base_assigned_data', true ) ), true );
		if ( isset( $assigned_data['aType'] ) && 'all_product' === $assigned_data['aType'] ) {
			$option_settings = json_decode( product_addons()->safe_stripslashes( get_option( 'prad_option_assign_all', '[]' ) ), true );
			$option_settings = is_array( $option_settings ) ? $option_settings : array();

			if ( in_array( (string) $option_id, array_map( 'strval', $option_settings ), true ) ) {
				$option_settings = array_values( array_diff( $option_settings, array( $option_id ) ) );
			}
			update_option( 'prad_option_assign_all', wp_json_encode( $option_settings ) );
		} elseif ( isset( $assigned_data['aType'] ) && 'specific_product' === $assigned_data['aType'] ) {
			if ( is_array( $assigned_data['includes'] ) && ! empty( $assigned_data['includes'] ) ) {
				foreach ( $assigned_data['includes'] as $include ) {
					$meta_inc = json_decode( product_addons()->safe_stripslashes( get_post_meta( $include, 'prad_product_assigned_meta_inc', true ) ), true );
					$meta_inc = is_array( $meta_inc ) ? $meta_inc : array();

					if ( in_array( (string) $option_id, array_map( 'strval', $meta_inc ), true ) ) {
						$meta_inc = array_values( array_diff( $meta_inc, array( $option_id ) ) );
					}
					if ( empty( $meta_inc ) ) {
						delete_post_meta( $include, 'prad_product_assigned_meta_inc' );
					} else {
						update_post_meta( $include, 'prad_product_assigned_meta_inc', wp_json_encode( $meta_inc ) );
					}
				}
			}
		} elseif ( isset( $assigned_data['aType'] ) && 0 === strpos( (string) $assigned_data['aType'], 'specific_' ) ) {
			// Clean up every term type ("specific_*", including ones no longer assignable), so no stale meta is left behind.
			if ( is_array( $assigned_data['includes'] ) && ! empty( $assigned_data['includes'] ) ) {
				foreach ( $assigned_data['includes'] as $include ) {
					$meta_inc = json_decode( product_addons()->safe_stripslashes( get_term_meta( $include, 'prad_term_assigned_meta_inc', true ) ), true );
					$meta_inc = is_array( $meta_inc ) ? $meta_inc : array();

					if ( in_array( (string) $option_id, array_map( 'strval', $meta_inc ), true ) ) {
						$meta_inc = array_values( array_diff( $meta_inc, array( $option_id ) ) );
					}
					update_term_meta( $include, 'prad_term_assigned_meta_inc', wp_json_encode( $meta_inc ) );
				}
			}
		}
		if ( isset( $assigned_data['excludes'] ) && is_array( $assigned_data['excludes'] ) && count( $assigned_data['excludes'] ) > 0 ) {
			foreach ( $assigned_data['excludes'] as $exclude ) {
				$meta_exc = json_decode( product_addons()->safe_stripslashes( get_post_meta( $exclude, 'prad_product_assigned_meta_exc', true ) ), true );
				$meta_exc = is_array( $meta_exc ) ? $meta_exc : array();

				if ( in_array( (string) $option_id, array_map( 'strval', $meta_exc ), true ) ) {
					$meta_exc = array_values( array_diff( $meta_exc, array( $option_id ) ) );
				}
				if ( empty( $meta_exc ) ) {
					delete_post_meta( $exclude, 'prad_product_assigned_meta_exc' );
				} else {
					update_post_meta( $exclude, 'prad_product_assigned_meta_exc', wp_json_encode( $meta_exc ) );
				}
			}
		}

		if ( is_array( $assigned_data ) ) {
			/**
			 * Fires when an option set's assignment is removed (before it is saved again, or when the
			 * option set is deleted), so extensions can remove their own assignment settings.
			 *
			 * @since 1.8.3
			 *
			 * @param int   $option_id     Option set ID.
			 * @param array $assigned_data The assignment data being removed.
			 */
			do_action( 'prad_option_assignment_removed', $option_id, $assigned_data );
		}
	}

	/**
	 * Get global data.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_REST_Response The REST response containing the global data.
	 */
	public function get_global_callback() {
		return new WP_REST_Response(
			array(
				'success'  => true,
				'response' => array(
					'globalStyle'   => get_option( 'prad_global_style', '' ),
					'thematicStyle' => get_option( 'prad_global_style_thematic', '' ),
				),
			),
			200
		);
	}
	/**
	 * Set global data.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The request object containing the data.
	 *
	 * @return \WP_REST_Response The REST response with success or error message.
	 */
	public function set_global_callback( \WP_REST_Request $request ) {
		$request_params = $request->get_params();
		// A 'css' parameter sent by older builders is ignored. The stylesheet is generated from the saved style.
		$style       = isset( $request_params['style'] ) ? product_addons()->sanitize_rest_params( $request_params['style'] ) : '';
		$is_themetic = isset( $request_params['isThemetic'] ) ? sanitize_textarea_field( $request_params['isThemetic'] ) : 'no';
		$nonce       = isset( $request_params['wpnonce'] ) ? sanitize_text_field( $request_params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( 'yes' === $is_themetic ) {
			if ( $style ) {
				update_option( 'prad_global_style_thematic', $style );
			}
		} elseif ( $style ) {
			update_option( 'prad_global_style', $style );
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Style saved successfully.', 'product-addons' ),
			),
			200
		);
	}

	/**
	 * Get global data.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_REST_Response The REST response containing the global data.
	 */
	public function get_settings_callback() {
		return new WP_REST_Response(
			array(
				'success'  => true,
				'response' => get_option( 'prad_settings', '' ),
			),
			200
		);
	}
	/**
	 * Set global data.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The request object containing the data.
	 *
	 * @return \WP_REST_Response The REST response with success or error message.
	 */
	public function set_settings_callback( \WP_REST_Request $request ) {
		$request_params = $request->get_params();
		$settings       = isset( $request_params['settings'] ) ? product_addons()->sanitize_rest_params( $request_params['settings'] ) : '';
		$nonce          = isset( $request_params['wpnonce'] ) ? sanitize_text_field( $request_params['wpnonce'] ) : '';

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'prad-nonce' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid or missing nonce.', 'product-addons' ),
				),
				403
			);
		}

		if ( $settings ) {
			update_option( 'prad_settings', $settings );
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Settings saved successfully.', 'product-addons' ),
			),
			200
		);
	}

	/**
	 * The free plugin's hardcoded allowed upload types — jpg/jpeg/png only.
	 *
	 * No filter, no extension points: this endpoint only ever needs to accept
	 * these three image types, so the list is a fixed constant rather than a
	 * pro-extensible one.
	 *
	 * @return array
	 */
	private function get_allowed_upload_mime_types(): array {
		return array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
		);
	}

	/**
	 * Retrieve and validate uploaded file.
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return array|\WP_Error
	 */
	protected function get_uploaded_file( \WP_REST_Request $request ) {

		// Nonce verification before processing the file.
		if ( ! wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new \WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'product-addons' ) );
		}

		if ( empty( $_FILES['prad_file'] ) ||
			empty( $_FILES['prad_file']['name'] )
		) {
			return new \WP_Error( 'no_file', __( 'No file found.', 'product-addons' ) );
		}

		// Sanitize the uploaded file entry field by field.
		$file = array(
			'name'     => isset( $_FILES['prad_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['prad_file']['name'] ) ) : '',
			'type'     => isset( $_FILES['prad_file']['type'] ) ? sanitize_mime_type( wp_unslash( $_FILES['prad_file']['type'] ) ) : '',
			'tmp_name' => isset( $_FILES['prad_file']['tmp_name'] ) ? sanitize_text_field( $_FILES['prad_file']['tmp_name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Server-generated temp path; unslashing would break Windows paths. Validated with is_uploaded_file() below.
			'error'    => isset( $_FILES['prad_file']['error'] ) ? absint( $_FILES['prad_file']['error'] ) : UPLOAD_ERR_NO_FILE,
			'size'     => isset( $_FILES['prad_file']['size'] ) ? absint( $_FILES['prad_file']['size'] ) : 0,
		);

		if ( UPLOAD_ERR_OK !== $file['error'] || '' === $file['name'] || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new \WP_Error( 'upload_failed', __( 'File upload failed. Please try again.', 'product-addons' ) );
		}

		$max_file_size = (int) apply_filters( 'prad_upload_max_file_size', 25 * 1024 * 1024 );

		if ( $file['size'] > $max_file_size || filesize( $file['tmp_name'] ) > $max_file_size ) {
			return new \WP_Error(
				'file_size',
				__( 'File size exceeds the maximum allowed limit (25MB).', 'product-addons' )
			);
		}

		$allowed_types = $this->get_allowed_upload_mime_types();

		// wp_check_filetype_and_ext() sniffs the file's real content (via the
		// fileinfo extension) against $allowed_types, rejecting anything whose
		// actual bytes don't match one of the three allowed image types —
		// this catches a disallowed file simply renamed with a .jpg/.png
		// extension.
		$filetype = wp_check_filetype_and_ext(
			$file['tmp_name'],
			$file['name'],
			$allowed_types
		);

		if ( empty( $filetype['ext'] ) || empty( $filetype['type'] ) || ! isset( $allowed_types[ $filetype['ext'] ] ) ) {
			return new \WP_Error(
				'invalid_type',
				__( 'Invalid file type. Only JPG, JPEG and PNG files are allowed.', 'product-addons' )
			);
		}

		// Defense in depth: confirm the file actually decodes as an image.
		// wp_check_filetype_and_ext() only checks the declared MIME signature;
		// a polyglot file can carry a valid image signature followed by
		// unrelated (potentially executable) content. getimagesize() parses
		// the real image structure and fails on anything that isn't one.
		if ( ! @getimagesize( $file['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new \WP_Error(
				'invalid_image',
				__( 'The uploaded file is not a valid image.', 'product-addons' )
			);
		}

		return $file;
	}

	/**
	 * Handles file uploads via REST API.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure of the upload.
	 */
	public function upload_files_callback( \WP_REST_Request $request ) {

		// The REST nonce (wp_rest) comes in the X-WP-Nonce header that wp-api-fetch sends. A cached
		// product page carries an expired one; core then answers rest_cookie_invalid_nonce and
		// wp-api-fetch fetches a new one from admin-ajax.php (see Hooks::handle_nopriv_rest_nonce()).
		if ( ! wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid nonce.', 'product-addons' ),
				),
				403
			);
		}

		// Count the file parts before any file is read or stored. The product page sends one file per request.
		$files_in_request = 0;
		$multi_file       = false;
		foreach ( $_FILES as $upload_part ) {
			if ( is_array( $upload_part['name'] ?? null ) ) {
				$multi_file        = true;
				$files_in_request += count( $upload_part['name'] );
			} else {
				++$files_in_request;
			}
		}

		if ( $multi_file ) {
			return $this->upload_error_response(
				new \WP_Error( 'prad_upload_too_many_files', __( 'Please upload only one file at a time.', 'product-addons' ), 400 )
			);
		}

		// Option set and product, when the page sends them, must be a published option shown on that product.
		$option_id  = isset( $_POST['optionId'] ) ? absint( wp_unslash( $_POST['optionId'] ) ) : 0;
		$product_id = isset( $_POST['productId'] ) ? absint( wp_unslash( $_POST['productId'] ) ) : 0;

		$guard  = new Request_Guard();
		$access = $guard->check_upload_request( $files_in_request, $this->get_option_set_id( $option_id ), $product_id );

		if ( is_wp_error( $access ) ) {
			return $this->upload_error_response( $access );
		}

		$file = $this->get_uploaded_file( $request );

		if ( is_wp_error( $file ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => $file->get_error_message(),
				),
				400
			);
		}

		$capacity = $guard->check_upload_capacity( (int) $file['size'] );

		if ( is_wp_error( $capacity ) ) {
			return $this->upload_error_response( $capacity );
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		add_filter( 'upload_dir', array( $this, 'prad_handle_upload_dir' ) );

		// Passing 'mimes' directly restricts wp_handle_upload()'s own internal
		// filetype check to exactly these three types, without touching the
		// site-wide 'upload_mimes' filter.
		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form'                => false,
				'mimes'                    => $this->get_allowed_upload_mime_types(),
				'unique_filename_callback' => array( $this, 'prad_unique_upload_filename' ),
			)
		);

		remove_filter( 'upload_dir', array( $this, 'prad_handle_upload_dir' ) );

		if ( isset( $uploaded['error'] ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => $uploaded['error'],
				),
				400
			);
		}

		$guard->record_upload( (int) $file['size'] );

		product_addons()->secure_upload_dir( dirname( $uploaded['file'] ) );
		product_addons()->prevent_upload_dir_listing( dirname( $uploaded['file'] ) );

		// Only what the product page needs. The server path in $uploaded['file'] stays private.
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => array(
					'file' => array(
						'url'  => $uploaded['url'],
						'type' => $uploaded['type'],
						'name' => wp_basename( $uploaded['file'] ),
					),
				),
			),
			200
		);
	}

	/**
	 * Turns a guard or validation error into the REST response the product page reads.
	 *
	 * The message is shown to the shopper as it is, so it must be safe to display.
	 *
	 * @param \WP_Error $error Error whose data is the HTTP status, or empty for 400.
	 * @return WP_REST_Response
	 */
	private function upload_error_response( \WP_Error $error ) {
		$status = (int) $error->get_error_data();

		return new WP_REST_Response(
			array(
				'success' => false,
				'code'    => $error->get_error_code(),
				'message' => $error->get_error_message(),
			),
			$status ? $status : 400
		);
	}

	/**
	 * Give an uploaded file a name nobody can guess.
	 *
	 * Customers' files are served from public URLs, so the name they chose is not enough to keep
	 * the file private: a random prefix goes in front of it. The prefix is lowercase, so it
	 * can't clash on case-insensitive file systems.
	 *
	 * @param string $dir  Upload directory path.
	 * @param string $name File name without its extension.
	 * @param string $ext  Extension, with its leading dot.
	 * @return string The new file name.
	 */
	public function prad_unique_upload_filename( $dir, $name, $ext ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Signature set by wp_unique_filename().
		$name = sanitize_file_name( $name );
		return strtolower( wp_generate_password( 16, false, false ) ) . '-' . ( '' !== $name ? $name : 'file' ) . strtolower( $ext );
	}

	/**
	 * Customize the upload directory path for PRAD files.
	 *
	 * @param array $upload The existing upload directory data.
	 * @return array The modified upload directory data.
	 */
	public function prad_handle_upload_dir( $upload ) {
		$directory        = 'prad_option_files/temp';
		$upload['subdir'] = '/' . $directory;
		$upload['path']   = $upload['basedir'] . $upload['subdir'];
		$upload['url']    = $upload['baseurl'] . $upload['subdir'];
		return $upload;
	}

	/**
	 * Set analytics data callback.
	 *
	 * Handles updating analytics data for a given option ID and type.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response indicating success or failure.
	 */
	public function set_analytics_data_callback( \WP_REST_Request $request ) {
		$request_params = $request->get_params();

		// The REST nonce (wp_rest) comes in the X-WP-Nonce header that wp-api-fetch sends. A cached
		// product page carries an expired one; core then answers rest_cookie_invalid_nonce and
		// wp-api-fetch fetches a new one from admin-ajax.php (see Hooks::handle_nopriv_rest_nonce()).
		if ( ! wp_verify_nonce( $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid nonce.', 'product-addons' ),
				),
				403
			);
		}
		$option_id  = isset( $request_params['optionId'] ) ? $this->get_option_set_id( sanitize_text_field( $request_params['optionId'] ) ) : 0;
		$type       = isset( $request_params['type'] ) ? sanitize_text_field( $request_params['type'] ) : '';
		$product_id = isset( $request_params['productId'] ) ? absint( $request_params['productId'] ) : 0;

		// This route is public, so it takes only what the product page sends: a view or a click
		// on a real option set. The other counters are written by the plugin itself.
		if ( ! $option_id || ! in_array( $type, array( 'impression_count', 'click_count' ), true ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid Analytics data.', 'product-addons' ),
				),
				400
			);
		}

		// Rate limit, de-duplication and product eligibility are checked in Request_Guard.
		$status = ( new Request_Guard() )->analytics_event( $option_id, $product_id, $type );

		if ( 'limited' === $status ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'code'    => 'prad_analytics_rate_limited',
					'message' => __( 'Too many requests. Please try again later.', 'product-addons' ),
				),
				429
			);
		}

		if ( 'ineligible' === $status ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => __( 'Invalid Analytics data.', 'product-addons' ),
				),
				400
			);
		}

		if ( 'duplicate' === $status ) {
			return new WP_REST_Response(
				array(
					'success'   => true,
					'option_id' => $option_id,
					'type'      => $type,
					'message'   => __( 'Analytics data already recorded.', 'product-addons' ),
				),
				200
			);
		}

		do_action( 'prad_update_stats_table_data', $option_id, $type, '' );
		return new WP_REST_Response(
			array(
				'success'   => true,
				'option_id' => $option_id,
				'type'      => $type,
				'message'   => __( 'Analytics data updated.', 'product-addons' ),
			),
			200
		);
	}

	/**
	 * Retrieves a list of options with search and pagination functionality.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request The REST API request object.
	 * @return WP_REST_Response Response containing the list of options and pagination info.
	 */
	public function get_analytics_data_callback( \WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- REST callback signature.
		global $wpdb;

		$table_name   = $wpdb->prefix . 'prad_stats_graph';
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ); // phpcs:ignore
		if ( $table_exists ) {
			$stats_graph = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC', $table_name ) ); // phpcs:ignore
		} else {
			$wpdb->hide_errors();
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			$analytics = new Analytics();
			$analytics->create_stats_graph_table();
			$stats_graph = array();
		}

		return new WP_REST_Response(
			array(
				'success'     => true,
				'stats_table' => $this->stats_table_data(),
				'stats_graph' => ! empty( $stats_graph ) ? $stats_graph : array(),
			),
			200
		);
	}

	/**
	 * Retrieves analytics stats table data for options.
	 *
	 * @since 1.0.0
	 *
	 * @return array Stats table data for options.
	 */
	public function stats_table_data() {
		global $wpdb;

		$table_name   = $wpdb->prefix . 'prad_stats_table';
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ); // phpcs:ignore
		if ( ! $table_exists ) {
			$wpdb->hide_errors();
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			$analytics = new Analytics();
			$analytics->create_stats_table();
			return array();
		}

		$paged    = 1;
		$per_page = -1;
		$order    = 'DESC';

		$args = array(
			'post_type'      => 'prad_option',
			'posts_per_page' => $per_page,
			'order'          => $order,
			'orderby'        => 'ID',
			'post_status'    => array( 'publish', 'draft' ),
			'paged'          => $paged,
		);

		$query = new \WP_Query( $args );
		$data  = array();

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$id           = get_the_ID();
				$option_stats = $wpdb->get_results(//phpcs:ignore
					$wpdb->prepare(
						"SELECT * FROM {$wpdb->prefix}prad_stats_table WHERE option_id = %d",
						$id
					)
				);

				if ( ! empty( $option_stats ) ) {
					$option_stats = $option_stats[0];
				} else {
					$option_stats = (object) array();
				}

				$click_rate = ( isset( $option_stats->impression_count ) && isset( $option_stats->click_count ) && $option_stats->impression_count > 0 ) ? ( $option_stats->click_count / $option_stats->impression_count ) * 100 : 0;
				$cart_rate  = ( isset( $option_stats->impression_count ) && isset( $option_stats->add_to_cart_count ) && $option_stats->impression_count > 0 ) ? ( $option_stats->add_to_cart_count / $option_stats->impression_count ) * 100 : 0;

				$data[] = array(
					'id'           => $id,
					'title'        => get_the_title(),
					'click'        => round( $click_rate ),
					'cart'         => round( $cart_rate ),
					'sales'        => isset( $option_stats->sales ) ? $option_stats->sales : 0,
					'option_stats' => $option_stats,
					'assigned'     => product_addons()->get_assigned_product_data( $id ),
				);
			}

			wp_reset_postdata();
		}

		return $data;
	}
}
