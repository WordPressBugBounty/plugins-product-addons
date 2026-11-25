<?php //phpcs:ignore
/**
 * Main Render Blocks Controller
 *
 * @package PRAD
 * @since 1.0.0
 */

namespace PRAD\Includes\Blocks;

use PRAD\Includes\Blocks\Renderers\Block_Renderer;
use PRAD\Includes\Common\CSS_Generator;
use PRAD\Includes\Services\Product_Blocks_Service;
use PRAD\Includes\Xpo;

defined( 'ABSPATH' ) || exit;

/**
 * Main Render Blocks Class
 */
class Render_Product_Fields {

	/**
	 * Block renderer instance
	 *
	 * @var Block_Renderer
	 */
	private Block_Renderer $renderer;

	/**
	 * Product blocks service
	 *
	 * @var Product_Blocks_Service
	 */
	private Product_Blocks_Service $blocks_service;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->renderer       = new Block_Renderer();
		$this->blocks_service = new Product_Blocks_Service();

		$this->init_hooks();
	}

	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'before_add_to_cart_button' ), 100 );
	}

	/**
	 * Render blocks before add to cart button
	 */
	public function before_add_to_cart_button(): void {
		global $product;

		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}

		$product_id  = $product->get_id();
		$blocks_data = $this->blocks_service->get_product_blocks_data( $product_id );

		if ( empty( $blocks_data['blocks'] ) ) {
			return;
		}

		// Enqueue necessary assets.
		do_action( 'prad_enqueue_block_css' );
		do_action( 'prad_enqueue_block_js' );
		if ( wp_doing_ajax() || wp_is_serving_rest_request() ) {
			do_action( 'prad_load_script_on_ajax' );
		}

		// Render the complete addon wrapper. The pieces are escaped as they are built, but
		// the HTML is run through the shared allow-list again at the point of output.
		// Content fields keep their inline rgb() highlight colors.
		$prad_functions = product_addons();
		add_filter( 'safecss_filter_attr_allow_css', array( $prad_functions, 'allow_rgb_css' ), 10, 2 );
		echo wp_kses( $this->render_addon_wrapper( $product, $blocks_data ), apply_filters( 'prad_allowed_html_tags', array() ) );
		remove_filter( 'safecss_filter_attr_allow_css', array( $prad_functions, 'allow_rgb_css' ), 10 );
	}

	/**
	 * Render complete addon wrapper.
	 *
	 * @param \WC_Product $product Product object.
	 * @param array       $blocks_data Blocks data array.
	 * @return string HTML output.
	 */
	private function render_addon_wrapper( $product, array $blocks_data ): string {
		$product_id             = $product->get_id();
		$prad_new_style_enabled = CSS_Generator::uses_thematic_style();
		$html                   = '<div class="prad-addons-wrapper prad-loading' . ( $prad_new_style_enabled ? ' prad-thematic-style' : '' ) . '">';
		$html                  .= '<div class="prad-loader"></div>';

		// Hidden fields for price calculation.
		$html .= $this->render_hidden_fields( $product, $blocks_data );

		// Render blocks.
		foreach ( $blocks_data['blocks'] as $addon_id => $addon_blocks ) {
			$html .= sprintf(
				'<div class="prad-blocks-container prad-relative prad-mb-24" data-productid="%s" data-optionid="%s">',
				esc_attr( $product_id ),
				esc_attr( $addon_id )
			);

			// Edit link for administrators.
			if ( current_user_can( Xpo::prad_old_view_permisson_handler() ) ) {
				$html .= sprintf(
					'<a class="prad-absolute prad-fron-edit-addon prad-z-99" target="_blank" href="%s">%s</a>',
					esc_url( admin_url( 'admin.php?page=prad-dashboard#lists/' . $addon_id ) ),
					esc_html__( 'Edit Addon', 'product-addons' )
				);
			}

			// Render addon blocks.
			$html .= $this->renderer->render_blocks( $addon_blocks, $product_id );

			/**
			 * Filters extra markup added after an option set's fields, e.g. data an extension's
			 * script reads for that option set. Empty by default; runs through the same
			 * wp_kses() allow-list as the fields.
			 *
			 * @since 1.8.6
			 *
			 * @param string      $html         Markup to add.
			 * @param \WC_Product $product      The product.
			 * @param int|string  $addon_id     Option set ID.
			 * @param array       $addon_blocks The option set's fields.
			 */
			$html .= apply_filters( 'prad_after_blocks_html', '', $product, $addon_id, $addon_blocks );

			$html .= '</div>';
		}

		// Price summary.
		$html .= $this->render_price_summary( $product );

		$html .= '</div>';

		return $html;
	}

	/**
	 * Render hidden fields for JavaScript functionality.
	 *
	 * @param \WC_Product $product Product object.
	 * @param array       $blocks_data Blocks data array.
	 * @return string HTML output.
	 */
	private function render_hidden_fields( $product, array $blocks_data ): string {
		// Get price data.
		$price_data = $this->blocks_service->get_product_price_data( $product );

		$html = '';

		if ( $product->has_attributes() ) {
			$attributes   = $product->get_attributes();
			$product_type = $product->get_type();

			if ( ! empty( $attributes ) ) {
				$data_attributes = array();

				foreach ( $attributes as $attribute ) {
					$attribute_name = $attribute->get_name();
					if ( $attribute->is_taxonomy() ) {
						$terms = wc_get_product_terms(
							$product->get_id(),
							$attribute_name,
							array( 'fields' => 'all' )
						);
						foreach ( $terms as $term ) {
							$data_attributes[ $attribute_name ][ $term->slug ] = (int) $term->term_id;
						}
					}
				}
				$html .= sprintf(
					'<span class="prad-field-none" id="prad-product-attributes" data-product-type="%s" data-attributes="%s"></span>',
					esc_attr( $product_type ),
					esc_attr( wp_json_encode( $data_attributes ) )
				);
			}
		}

		// Variations data for variable products.
		if ( ! empty( $price_data['variations'] ) ) {
			$html .= sprintf(
				'<span class="prad-field-none" id="prad_variations_list" data-variations="%s"></span>',
				esc_attr( wp_json_encode( $price_data['variations'] ) )
			);

			$html .= sprintf(
				'<span class="prad-field-none" id="prad_variations_list_percentage" data-variations="%s"></span>',
				esc_attr( wp_json_encode( $price_data['variations_percentage'] ) )
			);
		}

		// Base price data.
		$html .= sprintf(
			'<span class="prad-field-none" id="prad_base_price">%s</span>',
			esc_html( $price_data['base_price'] )
		);

		$html .= sprintf(
			'<span class="prad-field-none" id="prad_base_price_percentage">%s</span>',
			esc_html( $price_data['base_price_percentage'] )
		);

		// Hidden form fields.
		$html .= '<input type="hidden" name="prad_selection" id="prad_selection" />';

		/**
		 * Filters extra hidden inputs added to the product form, e.g. data another plugin's
		 * fields need on the product page.
		 *
		 * @since 1.8.3
		 *
		 * @param array       $inputs  Input id (also used as its name) => value.
		 * @param \WC_Product $product The product.
		 */
		$hidden_inputs = apply_filters( 'prad_product_hidden_inputs', array(), $product );
		foreach ( (array) $hidden_inputs as $input_id => $input_value ) {
			$html .= sprintf(
				'<input type="hidden" name="%1$s" id="%1$s" value="%2$s" />',
				esc_attr( $input_id ),
				esc_attr( $input_value )
			);
		}

		$html .= sprintf(
			'<input type="hidden" name="prad_option_published_ids" id="prad_option_published_ids" value="%s"/>',
			esc_attr( wp_json_encode( $blocks_data['published_ids'] ) )
		);

		return $html;
	}

	/**
	 * Render price summary section.
	 *
	 * @param \WC_Product $product Product object.
	 * @return string HTML output.
	 */
	private function render_price_summary( $product ): string {
		$base_price                = $this->blocks_service->get_product_base_price( $product );
		$enable_addons_price       = Xpo::get_prad_settings_item( 'enableAddonsPriceText', true );
		$enable_addons_price_total = Xpo::get_prad_settings_item( 'enableAddonsPriceTotalText', true );
		if ( false === $enable_addons_price && false === $enable_addons_price_total ) {
			return '';
		}

		$addons_label = esc_html( Xpo::get_prad_settings_item( 'addonsPriceText', 'Addons Price' ) );
		$total_label  = esc_html( Xpo::get_prad_settings_item( 'totalPriceText', 'Total Price' ) );

		$addons_price_html = sprintf(
			'<div class="prad-price-row">
				<strong class="prad-label">%s:</strong>
				<span id="prad_option_price" class="prad-value">%s</span>
			</div>',
			$addons_label,
			wc_price( 0 )
		);

		$total_price_html = sprintf(
			'<div class="prad-price-row">
				<strong class="prad-label">%s:</strong>
				<span id="prad_option_total_price" class="prad-value">%s</span>
			</div>',
			$total_label,
			wc_price( $base_price )
		);

		if ( false === $enable_addons_price ) {
			$addons_price_html = '';
		}
		if ( false === $enable_addons_price_total ) {
			$total_price_html = '';
		}

		return sprintf(
			'<div class="prad-product-price-summary prad-mt-48">%s%s</div>',
			$addons_price_html,
			$total_price_html
		);
	}

	/**
	 * Get blocks for a specific product (public method for external access).
	 *
	 * @param int $product_id Product ID.
	 * @return array Blocks data array.
	 */
	public function get_product_blocks( int $product_id ): array {
		return $this->blocks_service->get_product_blocks_data( $product_id );
	}
}
