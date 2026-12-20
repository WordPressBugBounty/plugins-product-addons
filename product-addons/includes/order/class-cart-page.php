<?php	// phpcs:ignore
/**
 * CartPage.
 *
 * @package PRAD
 * @since v.1.0.0
 */
namespace PRAD\Includes\Order;

use PRAD\Includes\Compatibility\BaseCurrency;
use PRAD\Includes\Order\PriceHandler;
use PRAD\Includes\Services\Product_Blocks_Service;
use PRAD\Includes\Xpo;

defined( 'ABSPATH' ) || exit;

/**
 * CartPage class.
 */
class CartPage {
	/**
	 * Product blocks service
	 *
	 * @var Product_Blocks_Service
	 */
	private Product_Blocks_Service $blocks_service;

	/**
	 * Price handler
	 *
	 * @var PriceHandler
	 */
	private PriceHandler $price_handler;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->blocks_service = new Product_Blocks_Service();
		$this->price_handler  = new PriceHandler();
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'save_custom_meta_to_cart' ), 10, 4 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_custom_meta_in_cart' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'woocommerce_before_calculate_totals' ), 999999, 1 );

		add_action( 'woocommerce_before_mini_cart', array( $this, 'prad_mini_cart_calculation' ), 1 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'prad_validate_before_add_to_cart' ), 10, 2 );
		add_action(
			'woocommerce_before_mini_cart_contents',
			array( $this, 'prad_before_mini_cart_contents' ),
			99999,
			3
		);
	}

	/**
	 * Recalculates the WooCommerce cart totals for AJAX requests
	 * when not on the Cart or Checkout pages.
	 *
	 * This ensures that mini cart totals are accurate after
	 * cart updates made via AJAX (e.g., quantity changes or item removal).
	 *
	 * @since 1.0.6
	 * @return void
	 */
	public function prad_mini_cart_calculation() {
		if ( is_cart() || is_checkout() || ! wp_doing_ajax() ) {
			return;
		}
		WC()->cart->calculate_totals();
	}

	/**
	 * Recalculates the WooCommerce cart totals before the mini cart contents render,
	 * for AJAX requests when not on the Cart or Checkout pages.
	 *
	 * @return void
	 */
	public function prad_before_mini_cart_contents() {
		if ( is_cart() || is_checkout() || ! wp_doing_ajax() ) {
			return;
		}

		WC()->cart->calculate_totals();
	}

	/**
	 * Update Cart Item Price
	 *
	 *  @param object $cart cart Object.
	 * @return void
	 */
	public function woocommerce_before_calculate_totals( $cart ) {

		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( ! empty( $cart_item['prad_selection_raw'] ) && isset( $cart_item['prad_selection']['price'] ) ) {

				$product       = $cart_item['data'];
				$option_price  = floatval( $cart_item['prad_selection']['price'] );
				$product_price = apply_filters(
					'prad_cart_checkout_page_price',
					! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id']
				);

				$data = $this->price_handler->calculate_option_price( $cart_item['prad_selection_raw'], $cart_item['product_id'], $cart_item['prad_option_published_ids'], $cart_item['variation_id'], $cart_item['quantity'] );
				if ( isset( $data['price'] ) ) {
					$option_price = floatval( $data['price'] );
					// Checkout reads the saved selection, not the recalculated product price.
					// Keep supplemental entries added outside the field price calculation.
					foreach ( $cart_item['prad_selection']['extra_data'] ?? array() as $entry ) {
						if ( ! isset( $entry['prad_additional']['opt_price'] ) ) {
							$data['extra_data'][] = $entry;
						}
					}
					$cart->cart_contents[ $cart_item_key ]['prad_selection'] = $data;
				}

				// A formula can go through zero and back. Keep resetting its base on
				// each pass, but leave purely informational fields out of pricing.
				if ( ! $option_price && empty( $cart_item['prad_selection']['price'] ) && empty( $cart_item['prad_price_applied'] ) ) {
					continue;
				}
				$cart->cart_contents[ $cart_item_key ]['prad_price_applied'] = true;

				// Support for Bookings and Appointments For WooCommerce Premium by PluginHive.
				if ( ! empty( $cart_item['phive_booked_price'] ) ) {
					$product_price = $cart_item['phive_booked_price'];
				}

				// Support for Fancy Product Designer plugin.
				if ( class_exists( 'Fancy_Product_Designer' ) && isset( $cart_item['fpd_data']['fpd_product_price'] ) ) {
					$product_price = $cart_item['fpd_data']['fpd_product_price'];
				}

				// Support for YayPricing Dynamic Pricing & Discounts.
				if ( function_exists( 'YAYDP\\load_plugin' ) && ! empty( $cart_item['yaydp_custom_data']['price'] ) && ! empty( $cart_item['modifiers'] ) ) {
					$product_price = $cart_item['yaydp_custom_data']['price'];
				}

				if ( function_exists( 'tpt_initFreemius' ) ) {
					$pricing_rule = \TierPricingTable\PriceManager::getPricingRule( $cart_item['data']->get_id() );
					if ( $pricing_rule ) {
						$new_price = $pricing_rule->getTierPrice( $cart_item['quantity'], false, 'cart' );
						if ( false !== $new_price ) {
							$product_price = $new_price;
						}
					}
				}

				$option_price = $option_price + floatval( $product_price );

				if ( ( function_exists( 'wcml_is_multi_currency_on' ) && wcml_is_multi_currency_on() ) || class_exists( 'WC_Product_Price_Based_Country' ) || class_exists( 'WC_Aelia_CurrencySwitcher' ) ) {
					$option_price = BaseCurrency::convert( $option_price );
				}

				$product->set_price( $option_price );
			}
		}
	}

	/**
	 * Save Option Meta to cart Data
	 *
	 *  @param object $cart_item_data cart Object.
	 *  @param string $product_id ID of product.
	 *  @param string $variation_id variation ID of product.
	 *
	 * @return object
	 */
	public function save_custom_meta_to_cart( $cart_item_data, $product_id, $variation_id ) {
		$prad_selection = $this->parse_prad_selection();
		$option_ids     = isset( $_POST['prad_option_published_ids'] ) ? $this->sanitize_option_ids( sanitize_text_field( wp_unslash( $_POST['prad_option_published_ids'] ) ), $product_id ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$_POST['prad_selection']            = '';
		$_POST['prad_option_published_ids'] = '';

		if ( ! empty( $option_ids ) ) {
			foreach ( $option_ids as $id ) {
				do_action( 'prad_update_stats_table_data', $id, 'add_to_cart_count', '' );
			}
		}
		if ( ! empty( $prad_selection ) ) {
			$data = $this->price_handler->calculate_option_price( $prad_selection, $product_id, $option_ids, ! empty( $variation_id ) ? $variation_id : '', isset( $_POST['quantity'] ) ? absint( wp_unslash( $_POST['quantity'] ) ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification

			$cart_item_data['prad_selection']            = $data; // This will be used in checkout order create and others order area.
			$cart_item_data['prad_selection_base_price'] = apply_filters(
				'prad_cart_checkout_page_price',
				! empty( $variation_id ) ? $variation_id : $product_id
			);
			$cart_item_data['prad_selection_raw']        = $prad_selection;
			$cart_item_data['prad_option_published_ids'] = $option_ids;
		}
		return $cart_item_data;
	}

	/**
	 * Sanitize and validate the posted option IDs.
	 *
	 * Decodes the JSON list, casts every entry to a positive integer and keeps
	 * only IDs that are published addon options assigned to the product.
	 *
	 * @param string $raw_ids    JSON-encoded list of option IDs.
	 * @param int    $product_id Product ID the item is being added for.
	 *
	 * @return array
	 */
	private function sanitize_option_ids( $raw_ids, $product_id ) {
		$decoded = json_decode( $raw_ids, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$option_ids = array_filter( array_unique( array_map( 'absint', $decoded ) ) );
		if ( empty( $option_ids ) ) {
			return array();
		}

		$blocks_data   = $this->blocks_service->get_product_blocks( absint( $product_id ) );
		$published_ids = array_map( 'absint', $blocks_data['published_ids'] ?? array() );

		return array_values( array_intersect( $option_ids, $published_ids ) );
	}

	/**
	 * Display Option Meta in cart Data
	 *
	 *  @param array  $item_data Item Object.
	 *  @param object $cart_item Cart Object .
	 *
	 * @return object
	 */
	public function display_custom_meta_in_cart( $item_data, $cart_item ) {
		if ( ( is_cart() && Xpo::get_prad_settings_item( 'hideFieldsInCart', false ) ) ||
		( is_checkout() && Xpo::get_prad_settings_item( 'hideFieldsInCheckout', false ) ) ) {
			return $item_data;
		}

		// approach 1.
		if ( isset( $cart_item['prad_selection_raw'] ) ) {
			$data = $this->price_handler->calculate_option_price( $cart_item['prad_selection_raw'], $cart_item['product_id'], $cart_item['prad_option_published_ids'], $cart_item['variation_id'], $cart_item['quantity'] );
			if ( isset( $data['extra_data'] ) ) {
				product_addons()->enqueue_style( 'prad-cart-style', 'wowcart' );

				$cart_asset = product_addons()->get_script_asset( 'assets/js/wowcart.js' );
				wp_enqueue_script( 'prad-cart-script', PRAD_URL . 'assets/js/wowcart.js', $cart_asset['dependencies'], $cart_asset['version'], true );
				wp_set_script_translations( 'prad-cart-script', 'product-addons', PRAD_PATH . 'languages/' );

				$addon_data = $data['extra_data'] ?? array();

				foreach ( $addon_data as $key => $item ) {
					if ( is_array( $item ) && isset( $item['prad_additional'] ) ) {
						unset( $addon_data[ $key ]['prad_additional'] );
					}
				}

				$item_data = array_merge( $item_data, $addon_data );
			}
		}

		return $item_data;
	}
	/**
	 * Validates required fields before adding product to cart.
	 *
	 * @param bool $passed Whether validation passed.
	 * @param int  $product_id The product ID.
	 * @return bool The validation result.
	 */
	public function prad_validate_before_add_to_cart( $passed, $product_id ) {

		$blocks_data = $this->blocks_service->get_product_blocks( $product_id );
		if ( empty( $blocks_data['published_ids'] ) ) {
			return $passed;
		}

		$prad_selection = $this->parse_prad_selection();
		// A required field this plugin can't show (e.g. a removed type while Pro is not active) can never be filled in.
		$required_fields = SelectionValidator::fillable_required_fields( $this->collect_required_fields( $blocks_data ), $blocks_data );

		if ( ! empty( $required_fields ) ) {
			$passed = $this->validate_required_fields( $required_fields, $prad_selection, $passed, $blocks_data );

			if ( ! $passed ) {
				wc_add_notice( __( 'Please fill in all required fields.', 'product-addons' ), 'error' );
				return false;
			}
		}

		// Whatever the field settings, the posted choices and numbers must match the saved option set.
		$error = SelectionValidator::validate( $prad_selection, $blocks_data );
		if ( '' !== $error ) {
			wc_add_notice( $error, 'error' );
			return false;
		}

		return $passed;
	}

	/**
	 * Collects required fields from blocks data.
	 *
	 * @param array $blocks_data The blocks data array.
	 * @return array An array of required fields.
	 */
	private function collect_required_fields( $blocks_data ) {
		$published_ids = $blocks_data['published_ids'] ?? array();

		$db_ids    = array();
		$block_ids = array();

		foreach ( $published_ids as $option_id ) {
			$meta = get_post_meta( $option_id, 'prad_required_options', true );
			if ( ! is_array( $meta ) ) {
				$block_ids[] = $option_id;
			} elseif ( ! empty( $meta ) ) {
				$db_ids[ $option_id ] = $meta;
			}
		}

		$required = array();

		if ( ! empty( $db_ids ) ) {
			$required = array_merge(
				$required,
				$this->collect_required_fields_from_db_meta( $db_ids )
			);
		}

		if ( ! empty( $block_ids ) ) {
			$filtered_blocks = $this->filter_blocks_by_ids( $blocks_data['blocks'] ?? array(), $block_ids );
			$required        = array_merge(
				$required,
				$this->collect_required_fields_from_blocks( $filtered_blocks )
			);
		}

		return $required;
	}

	/**
	 * Collects required fields from database.
	 *
	 * @param array $db_ids_with_meta The database IDs with their associated meta.
	 * @return array An array of required fields.
	 */
	private function collect_required_fields_from_db_meta( $db_ids_with_meta ) {
		$required = array();

		foreach ( $db_ids_with_meta as $meta ) {
			foreach ( $meta as $field ) {
				$block_id   = array_key_first( $field );
				$required[] = array(
					'block_id' => $block_id,
					'type'     => $field[ $block_id ]['type'] ?? 'field',
				);
			}
		}
		return $required;
	}

	/**
	 * Filters a blocks array to only include entries whose keys are in the given ID list.
	 *
	 * @param array $all_blocks Associative array of blocks keyed by option/addon ID.
	 * @param array $block_ids  List of option IDs to keep.
	 * @return array Filtered blocks array.
	 */
	private function filter_blocks_by_ids( $all_blocks, $block_ids ) {
		$id_set = array_flip( $block_ids );

		return array_filter(
			$all_blocks,
			function ( $key ) use ( $id_set ) {
				return isset( $id_set[ $key ] );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/**
	 * Collects required fields from blocks.
	 *
	 * @param array $blocks The blocks array.
	 * @return array An array of required fields.
	 */
	private function collect_required_fields_from_blocks( $blocks ) {
		$required = array();

		foreach ( $blocks as $blocklist ) {
			foreach ( $blocklist as $block ) {
				$required = array_merge( $required, $this->get_required_blocks( $block ) );
			}
		}

		return $required;
	}

	/**
	 * Parses the prad_selection field from the POST request.
	 *
	 * Decodes the JSON string sent by the frontend and sanitizes every value.
	 * Returns an empty array when the field is absent or the JSON is invalid.
	 *
	 * @return array Sanitized selection data, or an empty array on failure.
	 */
	private function parse_prad_selection() {
		return $this->get_posted_json( 'prad_selection', array( product_addons(), 'sanitize_selection_data' ) );
	}

	/**
	 * Decode a JSON-encoded field from the POST request and sanitize it.
	 *
	 * The decoded array is passed straight to the given sanitizer, so raw
	 * values never leave this method.
	 *
	 * @param string   $key       POST field name.
	 * @param callable $sanitizer Callback that sanitizes the decoded array.
	 * @return array Sanitized data, or an empty array when absent or invalid.
	 */
	private function get_posted_json( $key, $sanitizer ) {
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}

		$decoded = json_decode( wp_unslash( $_POST[ $key ] ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON string; the decoded array is sanitized on the next line.
		$clean   = is_array( $decoded ) ? call_user_func( $sanitizer, $decoded ) : array();

		return is_array( $clean ) ? $clean : array();
	}

	/**
	 * Validates required fields.
	 *
	 * @param array $required_fields The array of required fields.
	 * @param array $prad_selection The selected product addons.
	 * @param bool  $passed Whether validation has passed so far.
	 * @param array $blocks_data The blocks data array.
	 * @return bool True if all required fields are filled, false otherwise.
	 */
	private function validate_required_fields( $required_fields, $prad_selection, $passed, $blocks_data = array() ) {
		if ( empty( $prad_selection ) ) {
			return false;
		}

		/**
		 * Filters the IDs of the fields that have a value in the submitted selection, e.g. to
		 * add fields another plugin nests inside a field's value.
		 *
		 * @since 1.8.3
		 *
		 * @param array $submitted_ids  Block IDs of the submitted fields.
		 * @param array $prad_selection The submitted selection.
		 */
		$submitted_ids = array_unique( (array) apply_filters( 'prad_submitted_field_ids', array_keys( $prad_selection ), $prad_selection ) );
		$blocks_index  = SelectionValidator::index_blocks( $blocks_data );

		foreach ( $required_fields as $field ) {
			if ( ! in_array( $field['block_id'], $submitted_ids, true ) ) {
				return false;
			}

			// A field that is posted must hold a value too. One only added by the filter above is that plugin's to check.
			if ( array_key_exists( $field['block_id'], $prad_selection )
				&& SelectionValidator::is_entry_blank( $prad_selection[ $field['block_id'] ], $blocks_index[ $field['block_id'] ] ?? array() )
			) {
				return false;
			}
		}

		return $passed;
	}

	/**
	 * Gets required blocks from a block configuration.
	 *
	 * @param array $block The block configuration array.
	 * @return array An array of required blocks.
	 */
	private function get_required_blocks( $block ) {
		$required = array();

		if ( $block['en_logic'] ?? false ) {
			return $required;
		} elseif ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			foreach ( $block['innerBlocks'] as $inner_block ) {
				$required = array_merge(
					$required,
					$this->get_required_blocks( $inner_block )
				);
			}
		} elseif ( isset( $block['required'] ) && true === $block['required'] ) {
			$required[] = array(
				'block_id' => $block['blockid'] ?? '',
				'type'     => $block['type'] ?? 'field',
			);
		}

		return $required;
	}
}
