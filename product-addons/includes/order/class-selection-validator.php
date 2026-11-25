<?php
/**
 * SelectionValidator.
 *
 * @package PRAD
 * @since 1.9.0
 */

namespace PRAD\Includes\Order;

use PRAD\Includes\Blocks\Factories\Block_Factory;

defined( 'ABSPATH' ) || exit;

/**
 * Checks a customer's submitted add-on selection against the option set saved on the server.
 *
 * The product page posts what the customer chose, but a request can be built by hand, so the
 * posted values are only trusted after they match the stored field definitions: the chosen
 * option indexes must exist, a required field must hold a value and a number must be inside
 * its limits. The same choice rules are used by PriceHandler, so the price and the labels
 * shown in the cart always come from the stored options, not from what was posted.
 *
 * Only field types this plugin ships are checked. A field type another plugin adds is left
 * alone, so that plugin keeps its own rules.
 */
class SelectionValidator {

	/**
	 * Choice fields that take exactly one option.
	 */
	const SINGLE_CHOICE_TYPES = array( 'radio', 'select', 'dropdown' );

	/**
	 * Choice fields that take any number of options.
	 */
	const MULTI_CHOICE_TYPES = array( 'checkbox', 'switch' );

	/**
	 * Every field type this plugin ships that a customer can fill in.
	 */
	const FREE_FIELD_TYPES = array(
		'textfield',
		'textarea',
		'number',
		'email',
		'telephone',
		'url',
		'range',
		'color_picker',
		'date',
		'time',
		'datetime',
		'radio',
		'checkbox',
		'switch',
		'select',
		'dropdown',
		'upload',
		'custom_formula',
	);

	/**
	 * Whether a field type is a choice field, and how many options it takes.
	 *
	 * @param string $type Stored field type.
	 * @return string 'single', 'multi', or '' when it is not a choice field.
	 */
	public static function choice_kind( $type ) {
		if ( in_array( $type, self::SINGLE_CHOICE_TYPES, true ) ) {
			return 'single';
		}
		if ( in_array( $type, self::MULTI_CHOICE_TYPES, true ) ) {
			return 'multi';
		}
		return '';
	}

	/**
	 * Whether a field type is one this plugin ships.
	 *
	 * @param string $type Field type.
	 * @return bool
	 */
	public static function is_free_type( $type ) {
		return is_string( $type ) && in_array( $type, self::FREE_FIELD_TYPES, true );
	}

	/**
	 * Whether a stored field type has a handler, so that it can be shown and filled in.
	 *
	 * A free field type always has one. Any other type needs a block class registered with
	 * Block_Factory::register_block(), which is how a type this plugin no longer ships is
	 * provided by another plugin. A saved field of a type without a handler renders nothing,
	 * so the customer can never choose it.
	 *
	 * @param string $type Stored field type.
	 * @return bool
	 */
	public static function has_handler( $type ) {
		if ( ! is_string( $type ) || '' === $type ) {
			return false;
		}
		if ( self::is_free_type( $type ) ) {
			return true;
		}

		$class_name = Block_Factory::get_block_class_name_by_type( $type );
		return is_string( $class_name ) && class_exists( $class_name );
	}

	/**
	 * The required fields a customer can fill in.
	 *
	 * A required field whose stored type has no handler can't be shown, so it can never be
	 * submitted. It is left out, so it doesn't stop the product being added to the cart.
	 *
	 * @param array $required_fields Required fields, each with a 'block_id' key.
	 * @param array $blocks_data     Result of Product_Blocks_Service::get_product_blocks().
	 * @return array
	 */
	public static function fillable_required_fields( $required_fields, $blocks_data ) {
		$index = self::index_blocks( $blocks_data );

		return array_values(
			array_filter(
				(array) $required_fields,
				static function ( $field ) use ( $index ) {
					$block_id = is_array( $field ) ? ( $field['block_id'] ?? '' ) : '';
					if ( ! is_string( $block_id ) || ! isset( $index[ $block_id ] ) ) {
						return true;
					}
					return self::has_handler( $index[ $block_id ]['type'] ?? '' );
				}
			)
		);
	}

	/**
	 * The posted option indexes that exist in the field's stored options.
	 *
	 * Drops anything that is not a whole number, is not an option of the field or repeats an
	 * earlier index. A field that takes one option keeps only the first.
	 *
	 * @param array|object $options Stored options of the field.
	 * @param mixed        $posted  Posted `_vDatas` value.
	 * @param string       $kind    'single' or 'multi', see choice_kind().
	 * @return array Map of valid option index => position in the posted list.
	 */
	public static function valid_choice_indexes( $options, $posted, $kind ) {
		$valid = array();
		if ( ! is_array( $posted ) ) {
			return $valid;
		}

		$options = (array) $options;
		foreach ( array_values( $posted ) as $position => $index ) {
			if ( is_string( $index ) && 1 === preg_match( '/^[0-9]+$/', $index ) ) {
				$index = (int) $index;
			}
			if ( ! is_int( $index ) || ! isset( $options[ $index ] ) || isset( $valid[ $index ] ) ) {
				continue;
			}
			$valid[ $index ] = $position;
			if ( 'single' === $kind ) {
				break;
			}
		}

		return $valid;
	}

	/**
	 * Whether a posted value holds nothing.
	 *
	 * Zero counts as a value, so a number field set to 0 is not blank.
	 *
	 * @param mixed $value Posted value.
	 * @return bool
	 */
	public static function is_blank( $value ) {
		if ( null === $value || false === $value ) {
			return true;
		}
		if ( is_string( $value ) ) {
			return '' === trim( $value );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				if ( ! self::is_blank( $item ) ) {
					return false;
				}
			}
			return true;
		}
		return false;
	}

	/**
	 * Every field of a product's option sets, by block ID.
	 *
	 * @param array $blocks_data Result of Product_Blocks_Service::get_product_blocks().
	 * @return array Map of block ID => stored field.
	 */
	public static function index_blocks( $blocks_data ) {
		$index = array();
		foreach ( (array) ( $blocks_data['blocks'] ?? array() ) as $blocks ) {
			self::index_block_list( (array) $blocks, $index );
		}
		return $index;
	}

	/**
	 * Add a list of fields, and the fields inside them, to a block index.
	 *
	 * @param array $blocks Fields to add.
	 * @param array $index  Block index, filled by reference.
	 * @return void
	 */
	private static function index_block_list( array $blocks, array &$index ) {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( ! empty( $block['blockid'] ) && is_string( $block['blockid'] ) ) {
				$index[ $block['blockid'] ] = $block;
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				self::index_block_list( $block['innerBlocks'], $index );
			}
		}
	}

	/**
	 * Whether a required field's posted entry holds no value.
	 *
	 * @param mixed $entry Posted entry of the field.
	 * @param array $block Stored field.
	 * @return bool
	 */
	public static function is_entry_blank( $entry, $block ) {
		if ( ! is_array( $entry ) ) {
			return true;
		}

		$type = is_array( $block ) && isset( $block['type'] ) ? $block['type'] : ( $entry['type'] ?? '' );
		if ( ! array_key_exists( 'value', $entry ) ) {
			// A field type another plugin adds may keep its data elsewhere in the entry.
			return self::is_free_type( $type );
		}

		return self::is_blank( $entry['value'] );
	}

	/**
	 * Check the posted selection against the stored fields.
	 *
	 * @param array $selection   Sanitized posted selection, block ID => entry.
	 * @param array $blocks_data Result of Product_Blocks_Service::get_product_blocks().
	 * @return string Error message for the customer, or '' when the selection is valid.
	 */
	public static function validate( $selection, $blocks_data ) {
		if ( ! is_array( $selection ) || empty( $selection ) ) {
			return '';
		}

		$index   = self::index_blocks( $blocks_data );
		$invalid = __( 'Some of the selected options are not valid. Please reload the page and try again.', 'product-addons' );

		foreach ( $selection as $block_id => $entry ) {
			if ( ! isset( $index[ $block_id ] ) ) {
				continue;
			}
			$block = $index[ $block_id ];
			$type  = isset( $block['type'] ) ? $block['type'] : '';
			if ( ! self::is_free_type( $type ) ) {
				continue;
			}
			if ( ! is_array( $entry ) ) {
				return $invalid;
			}

			if ( '' !== self::choice_kind( $type ) ) {
				if ( ! self::is_choice_entry_valid( $entry, $block, self::choice_kind( $type ) ) ) {
					return $invalid;
				}
				continue;
			}

			$value = $entry['value'] ?? null;
			if ( is_array( $value ) || self::is_blank( $value ) ) {
				continue;
			}

			if ( 'email' === $type && ! self::is_valid_email( (string) $value ) ) {
				return sprintf(
					/* translators: %s: field label. */
					__( 'Please enter a valid email address for "%s".', 'product-addons' ),
					wp_strip_all_tags( (string) ( $block['label'] ?? '' ) )
				);
			}

			if ( 'number' === $type || 'range' === $type ) {
				if ( ! is_numeric( $value ) ) {
					return $invalid;
				}
				$error = self::check_number_limits( (float) $value, $block, $type );
				if ( '' !== $error ) {
					return $error;
				}
			}
		}

		return '';
	}

	/**
	 * Whether a string is an email address the way the product page's email input counts it.
	 *
	 * The browser's own check (the HTML spec pattern) decides what a customer can enter, so this
	 * accepts what it accepts, such as user@localhost, which is_email() rejects. Domain
	 * names may hold non-ASCII letters, as browsers convert them.
	 *
	 * @param string $email Posted value.
	 * @return bool
	 */
	private static function is_valid_email( $email ) {
		$pattern = '/^[a-zA-Z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[\p{L}\p{N}](?:[\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?)*$/u';
		return 1 === preg_match( $pattern, $email );
	}

	/**
	 * Whether the options posted for a choice field match its stored options.
	 *
	 * A field posted with no options and no value is an empty choice and is fine. One that
	 * names an option that does not exist, or shows a value with no option behind it, is not.
	 *
	 * @param array  $entry Posted entry of the field.
	 * @param array  $block Stored field.
	 * @param string $kind  'single' or 'multi'.
	 * @return bool
	 */
	private static function is_choice_entry_valid( $entry, $block, $kind ) {
		$posted  = $entry['_vDatas'] ?? array();
		$options = $block['_options'] ?? array();

		if ( ! is_array( $posted ) ) {
			return false;
		}

		$posted = array_filter(
			$posted,
			static function ( $index ) {
				return null !== $index && '' !== $index && is_scalar( $index );
			}
		);

		if ( empty( $posted ) ) {
			return self::is_blank( $entry['value'] ?? null );
		}

		$posted = array_unique( array_map( 'strval', array_values( $posted ) ) );
		$valid  = self::valid_choice_indexes( $options, $posted, 'multi' );

		return count( $valid ) === count( $posted ) && ( 'multi' === $kind || 1 === count( $posted ) );
	}

	/**
	 * Check a number or range value against the limits set on its field.
	 *
	 * @param float  $value Posted value.
	 * @param array  $block Stored field.
	 * @param string $type  'number' or 'range'.
	 * @return string Error message, or '' when the value is inside the limits.
	 */
	private static function check_number_limits( $value, $block, $type ) {
		// The limits the product page puts on the input: a blank limit means no limit.
		if ( 'number' === $type ) {
			if ( isset( $block['enableMinMaxRes'] ) && ! $block['enableMinMaxRes'] ) {
				return '';
			}
			$min = array_key_exists( 'min', $block ) ? $block['min'] : 0;
			$max = array_key_exists( 'max', $block ) ? $block['max'] : 100;
		} else {
			$min = ! empty( $block['min'] ) ? $block['min'] : 0;
			$max = ! empty( $block['max'] ) ? $block['max'] : 100;
		}
		$min = is_numeric( $min ) ? (float) $min : null;
		$max = is_numeric( $max ) ? (float) $max : null;

		if ( ( null === $min || $value >= $min ) && ( null === $max || $value <= $max ) ) {
			return '';
		}

		return sprintf(
			/* translators: 1: field label, 2: lowest allowed number, 3: highest allowed number. */
			__( 'Please enter a number between %2$s and %3$s for "%1$s".', 'product-addons' ),
			wp_strip_all_tags( (string) ( $block['label'] ?? '' ) ),
			null === $min ? '-' : $min,
			null === $max ? '-' : $max
		);
	}
}
