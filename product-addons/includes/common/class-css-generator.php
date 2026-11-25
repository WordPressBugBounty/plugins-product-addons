<?php
/**
 * Server-side CSS generation from the saved design settings.
 *
 * The builder used to send the CSS text it generated in JavaScript, and the REST
 * routes stored and printed it. That is now replaced by this class: the stylesheet
 * is built here, at output time, from the structured settings already saved in
 * the global style options and in each option set's blocks.
 *
 * Every value is checked before it is written (numbers with units, colours, keywords
 * and an allow-list of CSS functions). Selectors are written by the plugin, never taken
 * from saved data. The final output is passed through sanitize() as well.
 *
 * The rules mirror src/utils/css-generator.js and src/utils/thematic-css-generator.js.
 *
 * @package PRAD
 */

namespace PRAD\Includes\Common;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the global, thematic and per-option-set stylesheets.
 */
class CSS_Generator {

	/**
	 * CSS functions a generated value may use. Anything else (url(), image(), expression(), ...) is rejected.
	 */
	const ALLOWED_FUNCTIONS = array(
		'calc',
		'min',
		'max',
		'clamp',
		'var',
		'rgb',
		'rgba',
		'hsl',
		'hsla',
		'linear-gradient',
		'radial-gradient',
		'conic-gradient',
		'repeating-linear-gradient',
		'repeat',
		'minmax',
	);

	/**
	 * Memo of the generated global stylesheet for this request.
	 *
	 * @var string|null
	 */
	private static $global_css_memo = null;

	/**
	 * Returns the stylesheet for the global style that is active (thematic when one is saved, otherwise the legacy global style).
	 *
	 * Replaces the 'prad_global_style_css' and 'prad_global_style_thematic_css' options, which
	 * held CSS text sent by the browser and are no longer read.
	 *
	 * @return string CSS, or an empty string when no global style is saved.
	 */
	public static function global_stylesheet(): string {
		if ( null === self::$global_css_memo ) {
			$thematic = self::saved_thematic();
			if ( null !== $thematic ) {
				self::$global_css_memo = self::sanitize( self::thematic_css( array_merge( CSS_Tokens::thematic_defaults(), $thematic ) ) );
			} else {
				$legacy                = self::saved_legacy();
				self::$global_css_memo = null !== $legacy ? self::sanitize( self::global_css( self::merge_legacy( $legacy ) ) ) : '';
			}
		}

		return self::$global_css_memo;
	}

	/**
	 * Whether the thematic style is the active global style. Used for the 'prad-thematic-style' class.
	 *
	 * @return bool
	 */
	public static function uses_thematic_style(): bool {
		return null !== self::saved_thematic();
	}

	/**
	 * Global style object that the builder would have in state, for the per-block CSS filter.
	 *
	 * @return array
	 */
	public static function active_global_style(): array {
		$thematic = self::saved_thematic();
		if ( null !== $thematic ) {
			return array_merge( CSS_Tokens::thematic_defaults(), $thematic );
		}

		$legacy = self::saved_legacy();

		return self::merge_legacy( null !== $legacy ? $legacy : array() );
	}

	/**
	 * Builds the stylesheet for one option set from its saved blocks.
	 *
	 * Each block is offered to the 'prad_block_css' filter, which is where the fields that
	 * other plugins provide add their rules. Free itself has no per-field styles.
	 *
	 * @param int   $post_id Option set post ID.
	 * @param array $blocks  The saved blocks (nested under innerBlocks where present).
	 * @param array $global_style  Active global style, see active_global_style().
	 * @return string Sanitised CSS.
	 */
	public static function option_css( int $post_id, array $blocks, array $global_style ): string {
		$parts = array();
		self::collect_block_css( $blocks, $global_style, $post_id, $parts );

		return self::sanitize( implode( '', $parts ) );
	}

	/**
	 * Builds the stylesheet for an option set by reading its saved blocks.
	 *
	 * @param int $post_id Option set post ID.
	 * @return string CSS, or an empty string when the option has no blocks.
	 */
	public static function post_css( int $post_id ): string {
		$blocks = get_post_meta( $post_id, 'prad_addons_blocks', true );
		if ( is_string( $blocks ) && '' !== $blocks ) {
			$decoded = json_decode( $blocks, true );
			$blocks  = is_array( $decoded ) ? $decoded : array();
		}

		if ( ! is_array( $blocks ) || empty( $blocks ) ) {
			return '';
		}

		return self::option_css( $post_id, $blocks, self::active_global_style() );
	}

	/**
	 * Builds CSS for a block's style settings with plugin-written selectors.
	 *
	 * The selectors are supplied by code (never by saved data). {{PRAD}} in a selector is replaced
	 * with ".prad-block-{blockid}". The blockid is checked first and the output is sanitised.
	 *
	 * @param string $blockid   Block id from saved data; must match [A-Za-z0-9_-].
	 * @param array  $style     Per-block style settings (the `_styles` object).
	 * @param array  $selectors List of array( 'selector' => string, 'include' => 'all'|array of keys ).
	 * @return string CSS.
	 */
	public static function field_css( string $blockid, array $style, array $selectors ): string {
		if ( ! preg_match( '/^[A-Za-z0-9_-]{1,64}$/', $blockid ) ) {
			return '';
		}

		$rules = array();
		foreach ( $selectors as $el ) {
			if ( ! is_array( $el ) || ! isset( $el['selector'] ) || ! is_string( $el['selector'] ) ) {
				continue;
			}

			$include = isset( $el['include'] ) ? $el['include'] : 'all';
			$subset  = 'all' === $include ? $style : array_intersect_key( $style, array_flip( (array) $include ) );
			$decls   = self::field_declarations( $subset );
			if ( '' === $decls ) {
				continue;
			}

			$selector = str_replace( '{{PRAD}}', '.prad-block-' . $blockid, $el['selector'] );
			$rules[]  = $selector . ' { ' . $decls . ' }';
		}

		return self::sanitize( implode( ' ', $rules ) );
	}

	/**
	 * Final defensive pass over any generated CSS before it is printed.
	 *
	 * @param string $css CSS text.
	 * @return string CSS with tags, escapes, @-rules, comments and URL/script-capable functions removed.
	 */
	public static function sanitize( string $css ): string {
		$css = wp_strip_all_tags( $css );
		// Backslashes before the checks below: CSS reads "ur\l(" as "url(", so they must see the text without them.
		$css = str_replace( array( '<', '\\' ), '', $css );
		$css = preg_replace( '#/\*.*?\*/#s', '', (string) $css );
		// At-rules (@import, @charset, ...) are removed whole, up to their ; or block.
		$css = preg_replace( '/@[^;{}]*(?:;|\{[^{}]*\})?/', '', (string) $css );
		// Declarations that use a function able to load or run something are removed whole.
		$css = preg_replace( '/[^;{}]*(?<![\w-])(?:url|image|expression|element|cross-fade|behavior|-moz-binding|javascript|vbscript)\s*[(:][^;{}]*;?/i', '', (string) $css );
		// image-set() can load a file too, with or without a vendor prefix.
		$css = preg_replace( '/[^;{}]*image-set\s*\([^;{}]*;?/i', '', (string) $css );

		return trim( (string) $css );
	}

	/**
	 * Builds the legacy global stylesheet from a merged legacy style (common and field_comp).
	 *
	 * @param array $global_style Merged legacy global style.
	 * @return string CSS.
	 */
	public static function global_css( array $global_style ): string {
		$common     = is_array( self::at( $global_style, 'common' ) ) ? self::at( $global_style, 'common' ) : array();
		$field_comp = is_array( self::at( $global_style, 'field_comp' ) ) ? self::at( $global_style, 'field_comp' ) : array();

		$rules = array();
		foreach ( $common as $name => $property ) {
			$p        = is_array( $property ) ? $property : array();
			$selector = self::common_selector( (string) $name );
			if ( '' !== $selector ) {
				$rules[] = self::rule( $selector, self::typo( self::at( $p, 'typo' ) ) . self::color( self::at( $p, 'color' ) ) );
			}
		}

		foreach ( $field_comp as $name => $property ) {
			$rules[] = self::field_comp_rules( (string) $name, $property, $global_style );
		}

		return trim( implode( '', array_filter( $rules, 'strlen' ) ) );
	}

	/**
	 * Builds the thematic stylesheet (a :root block of custom properties).
	 *
	 * @param array $thematic Merged thematic style (presets, typography).
	 * @return string CSS.
	 */
	public static function thematic_css( array $thematic ): string {
		$presets    = is_array( self::at( $thematic, 'presets' ) ) ? self::at( $thematic, 'presets' ) : array();
		$typography = is_array( self::at( $thematic, 'typography' ) ) ? self::at( $thematic, 'typography' ) : array();
		$tokens     = CSS_Tokens::palettes();
		$shapes     = CSS_Tokens::shapes();
		$sizes      = CSS_Tokens::sizes();

		$size_map = array(
			'sm' => 'small',
			'md' => 'medium',
			'lg' => 'large',
		);
		$size_in  = isset( $typography['size'] ) && is_string( $typography['size'] ) ? $typography['size'] : 'md';
		$size_key = isset( $size_map[ $size_in ] ) ? $size_map[ $size_in ] : $size_in;
		if ( ! isset( $sizes['label'][ $size_key ] ) ) {
			$size_key = 'medium';
		}

		$palette_name = isset( $presets['palette'] ) && is_string( $presets['palette'] ) ? $presets['palette'] : 'classic';
		$base_palette = isset( $tokens[ $palette_name ] ) ? $tokens[ $palette_name ] : $tokens['classic'];
		$custom       = is_array( self::at( $presets, 'custom' ) ) ? self::at( $presets, 'custom' ) : array();
		$palette      = array_merge( $base_palette, $custom );

		$shape_name = isset( $typography['shape'] ) && is_string( $typography['shape'] ) ? $typography['shape'] : 'sharp';
		$shape      = isset( $shapes[ $shape_name ] ) ? $shapes[ $shape_name ] : $shapes['sharp'];

		$size = function ( $group ) use ( $sizes, $size_key ) {
			return isset( $sizes[ $group ][ $size_key ] ) ? $sizes[ $group ][ $size_key ] : array();
		};
		$c    = function ( $key ) use ( $palette ) {
			return self::str( self::at( $palette, $key ) );
		};
		$s    = function ( $group, $key ) use ( $size ) {
			return self::str( self::at( $size( $group ), $key ) );
		};

		$lines = array();
		$add   = function ( $name, $value ) use ( &$lines ) {
			$lines[] = $name . ': ' . $value . ';';
		};
		$large = 'large' === $size_key;
		$small = 'small' === $size_key;

		$add( '--prad-title-size', $s( 'label', 'fs' ) );
		$add( '--prad-title-weight', $s( 'label', 'fw' ) );
		$add( '--prad-title-line-height', $s( 'label', 'lh' ) );
		$add( '--prad-title-letter-spacing', $s( 'label', 'ls' ) );
		$add( '--prad-title-color', $c( 'c1' ) );
		$add( '--prad-placeholder-color', self::with_alpha( $c( 'c1' ), 0.56 ) );

		$add( '--prad-content-size', $s( 'body', 'fs' ) );
		$add( '--prad-content-weight', $s( 'body', 'fw' ) );
		$add( '--prad-content-line-height', $s( 'body', 'lh' ) );
		$add( '--prad-content-letter-spacing', $s( 'body', 'ls' ) );
		$add( '--prad-content-color', $c( 'c1' ) );

		$add( '--prad-help-text-size', $s( 'help', 'fs' ) );
		$add( '--prad-help-text-line-height', $s( 'help', 'lh' ) );
		$add( '--prad-help-text-letter-spacing', $s( 'help', 'ls' ) );
		$add( '--prad-help-text-color', self::with_alpha( $c( 'c1' ), 0.8 ) );

		$add( '--prad-price-size', $s( 'body', 'fs' ) );
		$add( '--prad-price-line-height', $s( 'body', 'lh' ) );
		$add( '--prad-price-letter-spacing', $s( 'body', 'ls' ) );
		$add( '--prad-price-color', self::with_alpha( $c( 'c1' ), 0.8 ) );

		$add( '--prad-required-color', $c( 'c6' ) );
		$add( '--prad-error-color', $c( 'c6' ) );

		$add( '--prad-input-font-size', $s( 'input', 'fs' ) );
		$add( '--prad-input-line-height', $s( 'input', 'lh' ) );
		$add( '--prad-input-padding', $s( 'input', 'py' ) . ' ' . $s( 'input', 'px' ) );
		$add( '--prad-input-padding-x', $s( 'input', 'px' ) );
		$add( '--prad-input-border-width', '1px' );
		$add( '--prad-input-border-color', $c( 'c3' ) );
		$add( '--prad-input-border-radius', self::str( self::at( $shape, 'rm' ) ) );
		$add( '--prad-input-bg', $c( 'c4' ) );
		$add( '--prad-input-text-color', $c( 'c1' ) );
		$add( '--prad-input-focus-border-color', $c( 'c1' ) );
		$add( '--prad-input-height', $s( 'input', 'h' ) );
		$add( '--prad-price-input-height', $s( 'input', 'ph' ) );

		$add( '--prad-dropdown-height', $s( 'dropdown', 'h' ) );
		$add( '--prad-dropdown-font-size', $s( 'dropdown', 'fs' ) );
		$add( '--prad-dropdown-line-height', $s( 'dropdown', 'lh' ) );
		$add( '--prad-dropdown-letter-spacing', $s( 'dropdown', 'ls' ) );
		$add( '--prad-dropdown-padding-y', $s( 'dropdown', 'py' ) );
		$add( '--prad-dropdown-padding-x', $s( 'dropdown', 'px' ) );
		$add( '--prad-dropdown-arrow-size', $s( 'dropdown', 'arrowSize' ) );
		$add( '--prad-option-image-size', $s( 'optionImage', 's' ) );
		$add( '--prad-option-image-radius', self::str( self::at( $shape, 'rm' ) ) );

		$add( '--prad-colorpicker-font-size', $s( 'colorPicker', 'fs' ) );
		$add( '--prad-colorpicker-line-height', $s( 'colorPicker', 'lh' ) );
		$add( '--prad-colorpicker-letter-spacing', $s( 'colorPicker', 'ls' ) );
		$add( '--prad-colorpicker-padding-y', $s( 'colorPicker', 'py' ) );
		$add( '--prad-colorpicker-indicator-height', $s( 'colorPicker', 'indicatorH' ) );
		$add( '--prad-colorpicker-indicator-width', $s( 'colorPicker', 'indicatorW' ) );
		$add( '--prad-colorpicker-cross-size', $s( 'colorPicker', 'crossSize' ) );

		$add( '--prad-datepicker-height', $s( 'datepicker', 'h' ) );
		$add( '--prad-datepicker-padding-y', $s( 'datepicker', 'py' ) );
		$add( '--prad-datepicker-padding-x', $s( 'datepicker', 'px' ) );
		$add( '--prad-datepicker-icon-size', $s( 'datepicker', 'iconSize' ) );
		$add( '--prad-datepicker-selected-bg', $c( 'c2' ) );
		$add( '--prad-datepicker-selected-color', $c( 'c4' ) );
		$add( '--prad-datepicker-hover-bg', $c( 'c2' ) . '10' );
		$add( '--prad-datepicker-hover-color', $c( 'c1' ) );
		$add( '--prad-datetime-icon-color', $c( 'c1' ) );

		$add( '--prad-checkbox-size', $s( 'checkbox', 's' ) );
		$add( '--prad-checkbox-check-size', $large ? '14.4px' : '12px' );
		$add( '--prad-checkbox-border-radius', self::str( self::at( $shape, 'rs' ) ) );
		$add( '--prad-checkbox-border-color', $c( 'c3' ) );
		$add( '--prad-checkbox-border-color-selected', $c( 'c2' ) );
		$add( '--prad-checkbox-bg', $c( 'c4' ) );
		$add( '--prad-checkbox-bg-selected', $c( 'c2' ) );
		$add( '--prad-checkbox-check-color', $c( 'c5' ) );

		$add( '--prad-radio-size', $s( 'checkbox', 's' ) );
		$add( '--prad-radio-border-width', $s( 'radio', 'dotSize' ) );
		$add( '--prad-radio-border-color', $c( 'c3' ) );
		$add( '--prad-radio-border-color-selected', $c( 'c2' ) );
		$add( '--prad-radio-bg', $c( 'c4' ) );
		$add( '--prad-radio-bg-selected', $c( 'c4' ) );
		$add( '--prad-radio-dot-color', $c( 'c5' ) );

		$add( '--prad-switch-width', $s( 'switch', 'w' ) );
		$add( '--prad-switch-height', $s( 'switch', 'h' ) );
		$add( '--prad-switch-thumb-size', $s( 'switch', 'thumbSize' ) );
		$add( '--prad-switch-bg', self::with_alpha( $c( 'c3' ), 0.4 ) );
		$add( '--prad-switch-bg-active', $c( 'c2' ) );
		$add( '--prad-switch-thumb-color', $c( 'c5' ) );
		$add( '--prad-switch-to-image-gap', $s( 'switch', 'toImageGap' ) );
		$add( '--prad-switch-image-to-option-gap', $s( 'switch', 'imageToOptionGap' ) );
		$add( '--prad-switch-option-to-price-gap', $s( 'switch', 'optionToPriceGap' ) );
		$add( '--prad-switch-price-to-qty-gap', $s( 'switch', 'priceToQtyGap' ) );

		$add( '--prad-range-height', $s( 'range', 'trackH' ) );
		$add( '--prad-range-thumb-size', $s( 'range', 'thumbSize' ) );
		$add( '--prad-range-thumb-border', $s( 'range', 'thumbBorder' ) );
		$add( '--prad-range-radius', $s( 'range', 'trackRadius' ) );
		$add( '--prad-range-track-color', self::with_alpha( $c( 'c3' ), 0.4 ) );
		$add( '--prad-range-active-color', $c( 'c2' ) );
		$add( '--prad-range-thumb-color', $c( 'c5' ) );

		$add( '--prad-upload-preview-size', $s( 'file', 'previewSize' ) );
		$add( '--prad-upload-progress-width', $small ? '4px' : '6px' );
		$add( '--prad-upload-file-font-size', $s( 'file', 'fs' ) );
		$add( '--prad-upload-file-line-height', $s( 'file', 'lh' ) );
		$add( '--prad-upload-item-image-size', $s( 'file', 'uploadItemImageSize' ) );
		$add( '--prad-upload-icon-size', $s( 'file', 'uploadIconSize' ) );
		$add( '--prad-upload-icon-bg', self::with_alpha( $c( 'c3' ), 0.16 ) );
		$add( '--prad-upload-icon-fill-color', $c( 'c1' ) );
		$add( '--prad-upload-icon-border-radius', self::str( self::at( $shape, 'rs' ) ) );
		$add( '--prad-upload-icon-padding', '4px 8px' );
		$add( '--prad-upload-drag-over-bg-color', self::with_alpha( $c( 'c2' ), 0.16 ) );

		$add( '--prad-qty-height', $s( 'quantity', 'h' ) );
		$add( '--prad-qty-width', $s( 'quantity', 'w' ) );
		$add( '--prad-qty-border-width', '1px' );
		$add( '--prad-qty-border-radius', self::str( self::at( $shape, 'rm' ) ) );
		$add( '--prad-qty-border-color', $c( 'c3' ) );
		$add( '--prad-qty-bg', $c( 'c4' ) );

		$add( '--prad-group-padding-tb', $s( 'group', 'padding' ) );
		$add( '--prad-group-padding-lr', $s( 'group', 'padding' ) );
		$add( '--prad-group-border-width', '1px' );
		$add( '--prad-group-border-radius', self::str( self::at( $shape, 'rm' ) ) );
		$add( '--prad-group-border-color', self::with_alpha( $c( 'c2' ), 0.16 ) );
		$add( '--prad-group-bg-color', self::with_alpha( $c( 'c2' ), 0.04 ) );
		$add( '--prad-divider-color', self::with_alpha( $c( 'c1' ), 0.16 ) );
		$add( '--prad-scrollbar-color', self::with_alpha( $c( 'c2' ), 0.7 ) );

		$add( '--prad-label-to-help-gap', $small ? '4px' : '6px' );
		$add( '--prad-help-to-input-gap', '12px' );
		$add( '--prad-label-to-input-gap', '12px' );
		$add( '--prad-field-to-help-gap', $small ? '8px' : '12px' );
		$add( '--prad-phone-arrow-size', $large ? '24px' : '20px' );
		$add( '--prad-phone-button-padding-y', $s( 'phone', 'buttonPy' ) );
		$add( '--prad-phone-input-padding-y', $s( 'phone', 'inputPy' ) );
		$add( '--prad-phone-flag-width', $s( 'phone', 'flagW' ) );
		$add( '--prad-phone-flag-height', $s( 'phone', 'flagH' ) );
		$add( '--prad-tooltip-icon-size', $s( 'tooltip', 'iconSize' ) );
		$add( '--prad-tooltip-bg', $c( 'c1' ) );
		$add( '--prad-tooltip-text', $c( 'c5' ) );

		$add( '--prad-color-picker-block-width', $s( 'colorPickerBlock', 'w' ) );
		$add( '--prad-color-picker-block-height', $s( 'colorPickerBlock', 'h' ) );

		/**
		 * Filters the thematic custom properties. Other plugins add the variables of the fields they provide.
		 *
		 * @param string[] $lines   Lines of the form "--prad-name: value;".
		 * @param array    $context palette, shape, sizeKey and bodyFontSize.
		 */
		$lines = apply_filters(
			'prad_thematic_variables',
			$lines,
			array(
				'palette'      => $palette,
				'shape'        => $shape,
				'sizeKey'      => $size_key,
				'bodyFontSize' => $s( 'body', 'fs' ),
			)
		);

		$decls = array();
		foreach ( (array) $lines as $line ) {
			if ( ! is_string( $line ) || ! preg_match( '/^\s*(--prad-[a-z0-9-]+)\s*:\s*(.*?)\s*;?\s*$/i', $line, $m ) ) {
				continue;
			}
			if ( self::value_ok( $m[2] ) ) {
				$decls[] = $m[1] . ': ' . $m[2] . ';';
			}
		}

		return ':root {' . "\n" . implode( "\n", $decls ) . "\n" . '}';
	}

	/**
	 * Merges a saved legacy global style with the defaults, the way the builder does on load.
	 *
	 * Extensions add their default components through the 'prad_global_style_components' filter.
	 *
	 * @param array $stored Saved legacy style.
	 * @return array Merged style with common and field_comp.
	 */
	public static function merge_legacy( array $stored ): array {
		$defaults = CSS_Tokens::legacy_defaults();

		$field_comp = $defaults['field_comp'];
		$others     = $field_comp['others'];
		unset( $field_comp['others'] );

		$components = apply_filters( 'prad_global_style_components', array() );
		if ( is_array( $components ) ) {
			$field_comp = array_merge( $field_comp, $components );
		}
		$field_comp['others'] = $others;

		$stored_common     = is_array( self::at( $stored, 'common' ) ) ? self::at( $stored, 'common' ) : array();
		$stored_field_comp = is_array( self::at( $stored, 'field_comp' ) ) ? self::at( $stored, 'field_comp' ) : array();

		return array(
			'common'     => array_merge( $defaults['common'], $stored_common ),
			'field_comp' => array_merge( $field_comp, $stored_field_comp ),
		);
	}

	/**
	 * Saved thematic style, or null when none is saved.
	 *
	 * @return array|null
	 */
	public static function saved_thematic() {
		$saved = get_option( 'prad_global_style_thematic', '' );

		return is_array( $saved ) && ! empty( $saved ) ? $saved : null;
	}

	/**
	 * Saved legacy style, or null when none is saved.
	 *
	 * @return array|null
	 */
	public static function saved_legacy() {
		$saved = get_option( 'prad_global_style', '' );

		return is_array( $saved ) && ! empty( $saved ) ? $saved : null;
	}

	/**
	 * Walks saved blocks depth first and collects each block's CSS from the 'prad_block_css' filter.
	 *
	 * @param array $blocks    Blocks.
	 * @param array $global_style    Active global style.
	 * @param int   $post_id   Option set ID.
	 * @param array $parts     Collected CSS (by reference).
	 * @return void
	 */
	public static function collect_block_css( array $blocks, array $global_style, int $post_id, array &$parts ): void {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			/**
			 * Filters the CSS for one saved block.
			 *
			 * Return rules built from the block's own settings with selectors written in code. The
			 * result is sanitised before it is printed.
			 *
			 * @param string $css     CSS for this block, empty by default.
			 * @param array  $block   The saved block.
			 * @param array  $global_style  Active global style.
			 * @param int    $post_id Option set ID.
			 */
			$css = apply_filters( 'prad_block_css', '', $block, $global_style, $post_id );
			if ( is_string( $css ) && '' !== $css ) {
				$parts[] = $css;
			}

			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				self::collect_block_css( $block['innerBlocks'], $global_style, $post_id, $parts );
			}
		}
	}

	/**
	 * Declarations for a per-block style object (the `_styles` schema).
	 *
	 * @param array $style Style settings.
	 * @return string Declarations, space separated.
	 */
	public static function field_declarations( array $style ): string {
		$out = array();
		foreach ( $style as $type => $property ) {
			switch ( (string) $type ) {
				case '_ovr_color':
				case 'color':
					$out[] = self::truthy( $property ) ? self::decl( 'color', self::str( $property ) ) : '';
					break;
				case '_ovr_bg':
				case 'bg':
					$out[] = self::truthy( $property ) ? self::decl( 'background', self::str( $property ) ) : '';
					break;
				case 'bgC':
					$out[] = self::truthy( $property ) ? self::decl( 'background-color', self::str( $property ) ) : '';
					break;
				case '_bold':
					$out[] = self::truthy( $property ) ? self::decl( 'font-weight', '700' ) : '';
					break;
				case '_italic':
					$out[] = self::truthy( $property ) ? self::decl( 'font-style', 'italic' ) : '';
					break;
				case '_underline':
					$out[] = self::truthy( $property ) ? self::decl( 'text-decoration', 'underline' ) : '';
					break;
				case '_size':
					$out[] = self::truthy( $property ) ? self::decl( 'font-size', self::str( $property ) . 'px' ) : '';
					break;
				case '_height':
					$out[] = self::truthy( $property ) ? self::decl( 'line-height', self::str( $property ) ) : '';
					break;
				case '_case':
					$out[] = self::truthy( $property ) ? self::decl( 'text-transform', self::str( $property ) ) : '';
					break;
				case 'height':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'height', self::vu( $property ), ' !important' ) : '';
					break;
				case 'width':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'width', self::vu( $property ), ' !important' ) : '';
					break;
				case 'radius':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'border-radius', self::vu( $property ), ' !important' ) : '';
					break;
				case 'fgap':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'gap', self::vu( $property ) ) : '';
					break;
				case 'mrL':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'margin-left', self::vu( $property ) ) : '';
					break;
				case 'mrR':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'margin-right', self::vu( $property ) ) : '';
					break;
				default:
					break;
			}
		}

		return self::join( $out );
	}

	/**
	 * Selector for a legacy common style key.
	 *
	 * @param string $name Common key.
	 * @return string Selector, or an empty string for an unknown key.
	 */
	public static function common_selector( string $name ): string {
		$selectors = array(
			'heading'      => '.prad-parent *.prad-block-heading',
			'title'        => '.prad-block-title',
			'description'  => '.prad-block-description',
			'content'      => '.prad-block-content, .prad-dial-code-show, input:is([type=url],[type=tel],[type=text],[type=email],[type=number],[type=search],[type=password]).prad-block-input, textarea.prad-block-input',
			'placeHolder'  => 'input:is([type=url],[type=tel],[type=text],[type=email],[type=number],[type=search],[type=password]).prad-block-input::placeholder, textarea.prad-block-input::placeholder',
			'price'        => '.prad-block-price, .prad-block-price span, .prad-block-price span span, .prad-block-price span span span, .prad-block-price span.woocommerce-Price-amount, .prad-block-price span.woocommerce-Price-amount span.woocommerce-Price-currencySymbol, .prad-block-price span.woocommerce-Price-amount span.woocommerce-Price-currencySymbol span',
			'sectionTitle' => '.prad-section-title .prad-block-title',
		);

		return isset( $selectors[ $name ] ) ? $selectors[ $name ] : '';
	}

	/**
	 * CSS rules for one legacy field component.
	 *
	 * @param string $name     Component key.
	 * @param mixed  $property Component settings.
	 * @param array  $global_style   Merged legacy global style (the "others" rules read the title size).
	 * @return string CSS.
	 */
	public static function field_comp_rules( string $name, $property, array $global_style ): string {
		$p = is_array( $property ) ? $property : array();

		switch ( $name ) {
			case 'section':
				$settings = self::at( $p, 'settings' );
				$border   = self::at( $settings, 'border' );
				return self::join(
					array(
						self::rule( '.prad-section-wrapper', self::join( array( self::border( $border, '', self::at( $p, 'border_color' ) ), self::radius( self::at( $settings, 'radius' ) ), self::bg( self::at( $p, 'bg_color' ) ) ) ) ),
						self::rule( '.prad-block-border-top', self::decl( 'border-top', self::str( self::at( $border, 'val' ) ) . self::str( self::at( $border, 'unit' ) ) . ' solid ' . self::str( self::at( $p, 'border_color' ) ) ) ),
						self::rule( '.prad-section-header, .prad-section-container', self::padding( self::at( $settings, 'paddingTB' ), self::at( $settings, 'paddingLR' ) ) ),
					)
				);

			case 'input_field':
				$settings = self::at( $p, 'settings' );
				$radius   = self::at( $settings, 'radius' );
				$border   = self::at( $settings, 'border' );
				$ptb      = self::at( $settings, 'paddingTB' );
				$plr      = self::at( $settings, 'paddingLR' );
				$bc       = self::at( $p, 'border_color' );
				$bgc      = self::at( $p, 'bg_color' );
				$tel      = self::num( self::jsor( self::at( $radius, 'val' ), 0 ) ) - self::num( self::jsor( self::at( $border, 'val' ), 0 ) );
				$runit    = self::str( self::jsor( self::at( $radius, 'unit' ), 'px' ) );
				$tel_str  = self::str( $tel );
				$input    = 'input:is([type=url],[type=text],[type=email],[type=number],[type=search],[type=password]).prad-block-input';
				$pad_y    = self::num( self::at( $ptb, 'val' ) ) - 1;
				$pad_y    = self::truthy_num( $pad_y ) ? $pad_y : 0.0;
				$pad_x    = self::str( self::jsor( self::at( $plr, 'val' ), 0 ) ) . self::str( self::jsor( self::at( $plr, 'unit' ), 'px' ) );
				return self::join(
					array(
						self::rule( '.prad-tel-container', self::join( array( self::border( $border, '', self::at( $bc, 'normal' ) ), self::radius( $radius ), self::bg( self::at( $bgc, 'normal' ) ) ) ) ),
						self::rule( '.prad-tel-country-wrapper', self::decl( 'border-radius', $tel_str . $runit . ' 0 0 ' . $tel_str . $runit ) ),
						self::rule(
							'.prad-block-input, textarea.prad-block-input, ' . $input,
							self::join( array( self::padding( $ptb, $plr ), self::border( $border, '', self::at( $bc, 'normal' ) ), self::radius( $radius ), self::bg( self::at( $bgc, 'normal' ) ) ) )
						),
						self::rule(
							'.prad-block-input:focus, textarea.prad-block-input:focus, .prad-select-open, .prad-block-input:has(input:focus), ' . $input . ':focus',
							self::join( array( self::border( $border, '', self::at( $bc, 'hover' ) ), self::bg( self::at( $bgc, 'hover' ) ), self::decl( 'outline', '0', ' !important' ), self::decl( 'box-shadow', 'none', ' !important' ) ) )
						),
						self::rule(
							'.prad-block-input.prad-select-box, .prad-block-input.prad-color-picker-container, .prad-block-input.prad-date-picker-container, .prad-block-input.prad-time-picker-container',
							self::decl( 'padding', self::str( $pad_y ) . self::str( self::jsor( self::at( $ptb, 'unit' ), 'px' ) ) . ' ' . $pad_x, '!important' )
						),
					)
				);

			case 'range':
				$settings  = self::at( $p, 'settings' );
				$h         = self::at( $settings, 'height' );
				$hv        = self::at( $h, 'val' );
				$hu        = self::jsor( self::at( $h, 'unit' ), 'px' );
				$hu_s      = self::str( $hu );
				$half      = self::num( $hv ) / 2;
				$half      = self::truthy_num( $half ) ? $half : 8.0;
				$active    = self::str( self::at( $p, 'active_color' ) );
				$inactive  = self::at( $p, 'inactive_color' );
				$vu        = self::str( $hv ) . $hu_s;
				$x2        = self::num( $hv ) * 1.95;
				$thumb_top = self::num( $hv );
				$top_div   = $thumb_top > 10 ? ( $thumb_top < 20 ? -4 : -2.5 ) : 4;
				$thumb     = self::join(
					array(
						self::bg( $inactive ),
						self::decl( 'width', 'calc(' . $vu . ' * 2)' ),
						self::decl( 'height', 'calc(' . $vu . ' * 2)' ),
						self::decl( 'border-width', 'calc(' . $vu . ' / 2)' ),
						self::decl( 'border-color', $active ),
						self::decl( 'border-style', 'solid' ),
						self::decl( 'position', 'absolute' ),
						self::decl( 'top', 'calc(' . $vu . ' / -2)' ),
						self::decl( 'left', 'max(0px, calc(var(--range-value) - ' . self::str( $x2 ) . $hu_s . ' + 10px))' ),
					)
				);
				$moz       = self::join(
					array(
						self::bg( $inactive ),
						self::decl( 'width', 'calc(' . $vu . ' * 2)' ),
						self::decl( 'height', 'calc(' . $vu . ' * 2)' ),
						self::decl( 'border-width', 'calc(' . $vu . ' / 2)' ),
						self::decl( 'border-color', $active ),
						self::decl( 'border-style', 'solid' ),
					)
				);
				return self::join(
					array(
						self::rule( '.prad-range-header, .prad-range-input-container', self::decl( 'margin-bottom', 'calc(' . self::str( $half ) . $hu_s . ' + 4' . $hu_s . ')', ' !important' ) ),
						self::rule( '.prad-block-range .prad-range-input-container input[type="range"].prad-block-range-input', self::join( array( self::height_imp( $h ), self::decl( 'background', 'linear-gradient(90deg, ' . $active . ' var(--range-value, 50%), ' . self::str( $inactive ) . ' var(--range-value, 50%))', ' !important' ) ) ) ),
						self::rule( '.prad-block-range .prad-range-input-container input[type="range"].prad-block-range-input::-webkit-slider-thumb', $thumb ),
						self::rule( '.theme-astra .prad-block-range .prad-range-input-container input[type="range"].prad-block-range-input.prad-range-frontend::-webkit-slider-thumb', self::decl( 'top', 'calc(' . $vu . ' / ' . self::str( $top_div ) . ')' ) ),
						self::rule( '.prad-block-range .prad-range-input-container input[type="range"].prad-block-range-input::-moz-range-thumb', $moz ),
					)
				);

			case 'checkbox':
				$settings = self::at( $p, 'settings' );
				$size     = self::at( $settings, 'size' );
				$bc       = self::at( $p, 'border_color' );
				$bgc      = self::at( $p, 'bg_color' );
				return self::join(
					array(
						self::rule( '.prad-checkbox-mark', self::join( array( self::size( $size ), self::bg( self::at( $bgc, 'normal' ) ), self::border( self::at( $settings, 'border' ), '', self::at( $bc, 'normal' ) ), self::radius( self::at( $settings, 'radius' ) ) ) ) ),
						self::rule( '.prad-type-checkbox-input .prad-input-container input[type="checkbox"]:checked + label .prad-checkbox-mark', self::join( array( self::bg( self::at( $bgc, 'active' ) ), self::decl( 'border', '1px solid ' . self::str( self::at( $bc, 'active' ) ), ' !important' ) ) ) ),
						self::rule( '.prad-checkbox-mark svg', self::join( array( self::size( $size ), self::color( self::at( $p, 'icon_color' ) ) ) ) ),
					)
				);

			case 'radio':
				$settings = self::at( $p, 'settings' );
				$size     = self::at( $settings, 'size' );
				$border   = self::at( $settings, 'border' );
				$sv       = self::num( self::at( $size, 'val' ) );
				$bv       = self::num( self::at( $border, 'val' ) );
				$su       = self::str( self::at( $size, 'unit' ) );
				$pu       = self::str( self::jsor( self::at( $p, 'unit' ), 'px' ) );
				$dot      = self::str( self::at( $p, 'dot_color' ) );
				return self::join(
					array(
						self::rule(
							'.prad-radio-mark',
							self::join(
								array(
									self::decl( 'width', self::str( $sv + $bv ) . $pu ),
									self::decl( 'height', self::str( $sv + $bv ) . $pu ),
									self::border( $border, '', self::at( $p, 'border_color' ) ),
									self::bg( self::at( $p, 'bg_color' ) ),
									self::decl( 'flex-shrink', '0' ),
								)
							)
						),
						self::rule(
							'.prad-radio-dot',
							self::join(
								array(
									self::bg( self::at( $p, 'dot_color' ) ),
									self::decl( 'width', 'calc(' . self::str( self::at( $size, 'val' ) ) . $su . ' - (' . self::str( self::at( $border, 'val' ) ) . $su . ' * 2) - 6px)' ),
									self::decl( 'height', 'calc(' . self::str( self::at( $size, 'val' ) ) . $su . ' - (' . self::str( self::at( $border, 'val' ) ) . $su . ' * 2) - 6px)' ),
								)
							)
						),
						self::rule(
							'.prad-type-radio-input .prad-input-container input[type=radio]:checked + label .prad-radio-mark',
							self::join(
								array(
									self::decl( 'border-color', $dot, ' !important' ),
									self::decl( 'border-width', self::str( $bv + 3 ) . $su, ' !important' ),
									self::decl( 'width', self::str( $sv + $bv - 6 ) . $pu ),
									self::decl( 'height', self::str( $sv + $bv - 6 ) . $pu ),
								)
							)
						),
					)
				);

			case 'switch':
				$settings = self::at( $p, 'settings' );
				$size     = self::at( $settings, 'size' );
				$bc       = self::at( $p, 'border_color' );
				$bgc      = self::at( $p, 'bg_color' );
				$sv       = self::num( self::at( $size, 'val' ) );
				$vu       = self::vu( $size );
				$radius   = $sv / 4 < 30 ? '30px' : 'calc(' . $vu . ' / 4)';
				return self::join(
					array(
						self::rule(
							'.prad-switch-body',
							self::join(
								array(
									self::border( self::at( $settings, 'border' ), '', self::at( $bc, 'normal' ) ),
									self::bg( self::at( $bgc, 'normal' ) ),
									self::decl( 'width', $vu ),
									self::decl( 'height', 'calc(' . $vu . ' / 2)' ),
									self::decl( 'border-radius', $radius ),
								)
							)
						),
						self::rule( '.prad-switch-thumb', self::join( array( self::bg( self::at( $p, 'thumb_color' ) ), self::decl( 'width', 'calc((' . $vu . ' / 2) - 4' . self::str( self::jsor( self::at( $size, 'unit' ), 'px' ) ) . ')' ) ) ) ),
						self::rule( '.prad-block-switch input[type="checkbox"]:checked + label .prad-switch-body', self::join( array( self::bg( self::at( $bgc, 'active' ) ), self::decl( 'border-color', self::str( self::at( $bc, 'active' ) ) ) ) ) ),
						self::rule( '.prad-block-switch input[type="checkbox"]:checked + label .prad-switch-thumb', self::decl( 'left', 'calc((' . $vu . ' / 2) + 2' . self::str( self::jsor( self::at( $size, 'unit' ), 'px' ) ) . ')' ) ),
					)
				);

			case 'others':
				$title_size = self::at( $global_style, 'common', 'title', 'typo', '_size' );
				$tv         = self::str( self::jsor( self::at( $title_size, 'val' ), '14' ) );
				$tu         = self::str( self::jsor( self::at( $title_size, 'unit' ), 'px' ) );
				// The asterisk sits higher for a small title and lower for a large one. Same formula as css-generator.js.
				$req_top = 0.4 - 0.3 * min( 1, max( 0, ( self::num( $tv ) - 12 ) / 28 ) );
				return self::join(
					array(
						self::rule(
							'.prad-block-required',
							self::join(
								array(
									self::color( self::at( $p, 'req_color' ) ),
									self::decl( 'font-size', $tv . $tu ),
									self::decl( 'right', '-0.4em' ),
									self::decl( 'top', number_format( $req_top, 2, '.', '' ) . 'em' ),
									self::decl( 'line-height', '0' ),
								)
							)
						),
						self::rule( '.prad-separator-item', self::decl( 'background-color', self::str( self::at( $p, 'separator_color' ) ) ) ),
						self::rule( '.prad-block-error', self::color( self::at( $p, 'error_color' ) ) ),
					)
				);

			default:
				/**
				 * Filters the CSS for a legacy global component that free does not know (extensions).
				 *
				 * @param string $css      CSS for this component, empty by default.
				 * @param string $name     Component key.
				 * @param mixed  $property Component settings.
				 * @param array  $global_style   Merged legacy global style.
				 */
				$css = apply_filters( 'prad_global_component_css', '', $name, $property, $global_style );

				return is_string( $css ) ? $css : '';
		}
	}

	/**
	 * Declarations for the text settings (font size, line height, spacing, weight, decoration, style).
	 *
	 * @param mixed $typo Typography object.
	 * @return string
	 */
	public static function typo( $typo ): string {
		if ( ! is_array( $typo ) ) {
			return '';
		}

		$out = array();
		foreach ( $typo as $type => $property ) {
			switch ( (string) $type ) {
				case '_size':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'font-size', self::vu( $property ) ) : '';
					break;
				case '_height':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'line-height', self::vu( $property ) ) : '';
					break;
				case '_space':
					$out[] = self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'letter-spacing', self::vu( $property ) ) : '';
					break;
				case '_weight':
					$out[] = self::truthy( $property ) ? self::decl( 'font-weight', self::str( $property ) ) : '';
					break;
				case '_decoration':
					$out[] = self::truthy( $property ) ? self::decl( 'text-decoration', self::str( $property ) ) : '';
					break;
				case '_style':
					$out[] = self::truthy( $property ) ? self::decl( 'font-style', self::str( $property ) ) : '';
					break;
				default:
					break;
			}
		}

		return self::join( $out );
	}

	/**
	 * Colour declaration.
	 *
	 * @param mixed $property Colour value.
	 * @return string
	 */
	public static function color( $property ): string {
		return self::truthy( $property ) ? self::decl( 'color', self::str( $property ) ) : '';
	}

	/**
	 * Background colour declaration (!important, as the builder uses).
	 *
	 * @param mixed $property Colour value.
	 * @return string
	 */
	public static function bg( $property ): string {
		return self::truthy( $property ) ? self::decl( 'background-color', self::str( $property ), ' !important' ) : '';
	}

	/**
	 * Padding declaration from the top/bottom and left/right settings.
	 *
	 * @param mixed $tb Top/bottom setting.
	 * @param mixed $lr Left/right setting.
	 * @return string
	 */
	public static function padding( $tb, $lr ): string {
		$tbv = self::at( $tb, 'val' );
		$lrv = self::at( $lr, 'val' );
		$pt  = '' === $tbv ? '' : self::str( self::jsor( $tbv, 0 ) ) . self::str( self::jsor( self::at( $tb, 'unit' ), 'px' ) );
		$pl  = '' === $lrv ? '' : self::str( self::jsor( $lrv, 0 ) ) . self::str( self::jsor( self::at( $lr, 'unit' ), 'px' ) );

		if ( '' === $pt && '' === $pl ) {
			return '';
		}

		return self::decl( 'padding', ( '' !== $pt ? $pt : '0px' ) . ' ' . ( '' !== $pl ? $pl : '0px' ), ' !important' );
	}

	/**
	 * Border declaration.
	 *
	 * @param mixed  $property Object with val and unit.
	 * @param string $type     Border style (defaults to solid).
	 * @param mixed  $color    Border colour.
	 * @return string
	 */
	public static function border( $property, string $type, $color ): string {
		if ( ! self::truthy( self::at( $property, 'val' ) ) ) {
			return '';
		}

		$style = '' !== $type ? $type : 'solid';
		$value = self::str( self::at( $property, 'val' ) ) . self::str( self::jsor( self::at( $property, 'unit' ), 'px' ) ) . ' ' . $style . ' ' . self::str( self::jsor( $color, '' ) );

		return self::decl( 'border', trim( $value ), ' !important' );
	}

	/**
	 * Width declaration without !important (the swatch width rules use it).
	 *
	 * @param mixed $property Object with val and unit.
	 * @return string
	 */
	public static function width_plain( $property ): string {
		return self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'width', self::vu( $property ) ) : '';
	}

	/**
	 * Border radius declaration (!important).
	 *
	 * @param mixed $property Object with val and unit.
	 * @return string
	 */
	public static function radius( $property ): string {
		return self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'border-radius', self::vu( $property ), ' !important' ) : '';
	}

	/**
	 * Height declaration (!important).
	 *
	 * @param mixed $property Object with val and unit.
	 * @return string
	 */
	public static function height_imp( $property ): string {
		return self::truthy( self::at( $property, 'val' ) ) ? self::decl( 'height', self::vu( $property ), ' !important' ) : '';
	}

	/**
	 * Width and height declarations for a square size.
	 *
	 * @param mixed $property Object with val and unit.
	 * @return string
	 */
	public static function size( $property ): string {
		$val = self::at( $property, 'val' );
		if ( ! self::truthy( $val ) ) {
			return '';
		}

		$unit = self::str( self::jsor( self::at( $property, 'unit' ), 'px' ) );

		return self::join(
			array(
				self::decl( 'height', self::str( $val ) . $unit ),
				self::decl( 'width', self::str( $val ) . $unit ),
			)
		);
	}

	/**
	 * Value and unit of a {val, unit} object, the unit defaulting to px.
	 *
	 * @param mixed $obj Object with val and unit.
	 * @return string
	 */
	public static function vu( $obj ): string {
		return self::str( self::at( $obj, 'val' ) ) . self::str( self::jsor( self::at( $obj, 'unit' ), 'px' ) );
	}

	/**
	 * Declaration with a validated value.
	 *
	 * @param string $prop      Property name (written in code only).
	 * @param string $value     Value.
	 * @param string $important Optional " !important" suffix.
	 * @return string Declaration, or an empty string when the value is not acceptable.
	 */
	public static function decl( string $prop, string $value, string $important = '' ): string {
		$value = trim( $value );
		if ( ! self::value_ok( $value ) ) {
			return '';
		}

		return $prop . ': ' . $value . $important . ';';
	}

	/**
	 * Builds one rule from a plugin selector and its declarations.
	 *
	 * @param string $selector Selector (written in code only).
	 * @param string $decls    Declarations.
	 * @return string
	 */
	public static function rule( string $selector, string $decls ): string {
		$decls = trim( $decls );

		return '' === $decls ? '' : $selector . ' { ' . $decls . ' }';
	}

	/**
	 * Joins non-empty CSS fragments with single spaces.
	 *
	 * @param string[] $parts Fragments.
	 * @return string
	 */
	public static function join( array $parts ): string {
		return implode( ' ', array_filter( $parts, 'strlen' ) );
	}

	/**
	 * Accepts a value only when it is a well-formed CSS value using allowed functions.
	 *
	 * Rejects characters that could end a declaration or rule (; { } " ' < > \ @), comments,
	 * unbalanced brackets, placeholder text (NaN, undefined, null) and any function not in ALLOWED_FUNCTIONS.
	 *
	 * @param string $value Value to check.
	 * @return bool
	 */
	public static function value_ok( string $value ): bool {
		if ( '' === $value || strlen( $value ) > 300 ) {
			return false;
		}
		if ( ! preg_match( '/^[A-Za-z0-9#%.,()+\-*\/ !_]+$/', $value ) ) {
			return false;
		}
		if ( preg_match( '/NaN|undefined|null|Infinity|\/\*|\*\//i', $value ) ) {
			return false;
		}

		$depth = 0;
		$len   = strlen( $value );
		for ( $i = 0; $i < $len; $i++ ) {
			if ( '(' === $value[ $i ] ) {
				++$depth;
			} elseif ( ')' === $value[ $i ] ) {
				--$depth;
				if ( $depth < 0 ) {
					return false;
				}
			}
		}
		if ( 0 !== $depth ) {
			return false;
		}

		if ( preg_match_all( '/([a-z][a-z0-9-]*)\s*\(/i', $value, $m ) ) {
			foreach ( $m[1] as $fn ) {
				if ( ! in_array( strtolower( $fn ), self::ALLOWED_FUNCTIONS, true ) ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Hex-based colour with an alpha, as the builder's withAlpha() computes it.
	 *
	 * @param string $color Colour, normally #rrggbb.
	 * @param float  $alpha Alpha.
	 * @return string
	 */
	public static function with_alpha( string $color, float $alpha ): string {
		$r = self::hex_part( $color, 1 );
		$g = self::hex_part( $color, 3 );
		$b = self::hex_part( $color, 5 );

		return 'rgba(' . self::str( $r ) . ', ' . self::str( $g ) . ', ' . self::str( $b ) . ', ' . self::str( $alpha ) . ')';
	}

	/**
	 * Parses a two-digit hex slice the way parseInt(slice, 16) does, or NAN.
	 *
	 * @param string $color Colour text.
	 * @param int    $start Start offset.
	 * @return float
	 */
	public static function hex_part( string $color, int $start ): float {
		$slice = (string) substr( $color, $start, 2 );
		if ( preg_match( '/^([0-9a-f]+)/i', $slice, $m ) ) {
			return (float) hexdec( $m[1] );
		}

		return NAN;
	}

	/**
	 * Gets a nested value from an array, or null when any step is missing.
	 *
	 * @param mixed  $arr  Array to read.
	 * @param string ...$keys Keys, outermost first.
	 * @return mixed
	 */
	public static function at( $arr, ...$keys ) {
		foreach ( $keys as $key ) {
			if ( ! is_array( $arr ) || ! array_key_exists( $key, $arr ) ) {
				return null;
			}
			$arr = $arr[ $key ];
		}

		return $arr;
	}

	/**
	 * JavaScript truthiness for a saved value.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function truthy( $value ): bool {
		if ( null === $value || false === $value ) {
			return false;
		}
		if ( true === $value ) {
			return true;
		}
		if ( is_string( $value ) ) {
			return '' !== $value;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return 0 !== $value && ! is_nan( (float) $value );
		}

		return true;
	}

	/**
	 * Truthiness of a number that may be NAN.
	 *
	 * @param float $value Number.
	 * @return bool
	 */
	public static function truthy_num( float $value ): bool {
		return 0.0 !== $value && ! is_nan( $value );
	}

	/**
	 * JavaScript `value || fallback`.
	 *
	 * @param mixed $value    Value.
	 * @param mixed $fallback Fallback.
	 * @return mixed
	 */
	public static function jsor( $value, $fallback ) {
		return self::truthy( $value ) ? $value : $fallback;
	}

	/**
	 * JavaScript Number() for a saved value. Missing values are NAN.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	public static function num( $value ): float {
		if ( null === $value ) {
			return NAN;
		}
		if ( is_bool( $value ) ) {
			return $value ? 1.0 : 0.0;
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return (float) $value;
		}
		if ( is_string( $value ) ) {
			$trimmed = trim( $value );
			if ( '' === $trimmed ) {
				return 0.0;
			}

			return is_numeric( $trimmed ) ? (float) $trimmed : NAN;
		}

		return NAN;
	}

	/**
	 * Text of a saved value, as a JavaScript template literal would render it.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function str( $value ): string {
		if ( null === $value ) {
			return 'undefined';
		}
		if ( true === $value ) {
			return 'true';
		}
		if ( false === $value ) {
			return 'false';
		}
		if ( is_float( $value ) && is_nan( $value ) ) {
			return 'NaN';
		}
		if ( is_int( $value ) || is_float( $value ) ) {
			return (string) $value;
		}
		if ( is_string( $value ) ) {
			return $value;
		}

		return '[object Object]';
	}
}
