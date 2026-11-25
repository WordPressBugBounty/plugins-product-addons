<?php
/**
 * Design tokens and default style values for the generated stylesheets.
 *
 * Generated from the builder's src/utils/thematic-default-style.js and the
 * defaults in src/utils/common-data.js. The values must stay in step with
 * those files; they are data only and are never output as CSS.
 *
 * @package PRAD
 */

namespace PRAD\Includes\Common;

defined( 'ABSPATH' ) || exit;

/**
 * Static design tokens used by CSS_Generator.
 */
class CSS_Tokens {

	/**
	 * Colour palettes keyed by palette name (c1 to c6).
	 *
	 * @return array
	 */
	public static function palettes(): array {
		return array(
			'classic' => array(
				'c1' => '#1A1A1A',
				'c2' => '#1A1A1A',
				'c3' => '#8A8A8A',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'blue'    => array(
				'c1' => '#001633',
				'c2' => '#005BD3',
				'c3' => '#748CB5',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'purple'  => array(
				'c1' => '#1C004F',
				'c2' => '#7126FF',
				'c3' => '#9F9AB5',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'pink'    => array(
				'c1' => '#3E011C',
				'c2' => '#E30C76',
				'c3' => '#A18F96',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'orange'  => array(
				'c1' => '#251A00',
				'c2' => '#FF9E17',
				'c3' => '#978A7D',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'green'   => array(
				'c1' => '#092A1B',
				'c2' => '#29845A',
				'c3' => '#7C8E86',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'teal'    => array(
				'c1' => '#062C29',
				'c2' => '#12837C',
				'c3' => '#638C8A',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
			'lime'    => array(
				'c1' => '#070A04',
				'c2' => '#85AC07',
				'c3' => '#8D9C84',
				'c4' => '#FFFFFF',
				'c5' => '#FFFFFF',
				'c6' => '#DF1C41',
			),
		);
	}

	/**
	 * Shape radii keyed by shape name (rs, rm, rl).
	 *
	 * @return array
	 */
	public static function shapes(): array {
		return array(
			'rounded' => array(
				'rs' => '4px',
				'rm' => '8px',
				'rl' => '30px',
			),
			'sharp'   => array(
				'rs' => '0',
				'rm' => '0',
				'rl' => '0',
			),
		);
	}

	/**
	 * Size tables keyed by token group, then by size (small, medium, large).
	 *
	 * @return array
	 */
	public static function sizes(): array {
		return array(
			'label'            => array(
				'small'  => array(
					'fs' => '14px',
					'fw' => '500',
					'lh' => '20px',
					'ls' => '-1.10%',
				),
				'medium' => array(
					'fs' => '16px',
					'fw' => '500',
					'lh' => '24px',
					'ls' => '-1.10%',
				),
				'large'  => array(
					'fs' => '18px',
					'fw' => '500',
					'lh' => '24px',
					'ls' => '-1.10%',
				),
			),
			'body'             => array(
				'small'  => array(
					'fs' => '12px',
					'fw' => '400',
					'lh' => '16px',
					'ls' => '-0.6%',
				),
				'medium' => array(
					'fs' => '14px',
					'fw' => '400',
					'lh' => '20px',
					'ls' => '-0.6%',
				),
				'large'  => array(
					'fs' => '16px',
					'fw' => '400',
					'lh' => '24px',
					'ls' => '-0.6%',
				),
			),
			'help'             => array(
				'small'  => array(
					'fs' => '12px',
					'lh' => '16px',
					'ls' => '-0.6%',
				),
				'medium' => array(
					'fs' => '12px',
					'lh' => '16px',
					'ls' => '-0.6%',
				),
				'large'  => array(
					'fs' => '14px',
					'lh' => '20px',
					'ls' => '-0.6%',
				),
			),
			'input'            => array(
				'small'  => array(
					'fs' => '12px',
					'lh' => '-0.6%',
					'py' => '8px',
					'px' => '12px',
					'h'  => '32px',
					'ph' => '28px',
				),
				'medium' => array(
					'fs' => '14px',
					'lh' => '20px',
					'py' => '10px',
					'px' => '12px',
					'h'  => '40px',
					'ph' => '28px',
				),
				'large'  => array(
					'fs' => '16px',
					'lh' => '24px',
					'py' => '12px',
					'px' => '12px',
					'h'  => '48px',
					'ph' => '32px',
				),
			),
			'dropdown'         => array(
				'small'  => array(
					'h'         => '32px',
					'fs'        => '13px',
					'lh'        => '18px',
					'ls'        => '0',
					'py'        => '6px',
					'px'        => '8px',
					'arrowSize' => '12px',
				),
				'medium' => array(
					'h'         => '40px',
					'fs'        => '15px',
					'lh'        => '22px',
					'ls'        => '0',
					'py'        => '8px',
					'px'        => '10px',
					'arrowSize' => '14px',
				),
				'large'  => array(
					'h'         => '48px',
					'fs'        => '17px',
					'lh'        => '26px',
					'ls'        => '0',
					'py'        => '10px',
					'px'        => '12px',
					'arrowSize' => '16px',
				),
			),
			'optionImage'      => array(
				'small'  => array(
					's' => '28px',
				),
				'medium' => array(
					's' => '32px',
				),
				'large'  => array(
					's' => '40px',
				),
			),
			'colorPicker'      => array(
				'small'  => array(
					'fs'         => '12px',
					'lh'         => '16px',
					'ls'         => '0',
					'py'         => '6px',
					'indicatorH' => '20px',
					'indicatorW' => '32px',
					'crossSize'  => '10px',
				),
				'medium' => array(
					'fs'         => '14px',
					'lh'         => '20px',
					'ls'         => '0',
					'py'         => '8px',
					'indicatorH' => '24px',
					'indicatorW' => '40px',
					'crossSize'  => '12px',
				),
				'large'  => array(
					'fs'         => '16px',
					'lh'         => '24px',
					'ls'         => '0',
					'py'         => '10px',
					'indicatorH' => '28px',
					'indicatorW' => '48px',
					'crossSize'  => '14px',
				),
			),
			'datepicker'       => array(
				'small'  => array(
					'h'        => '36px',
					'py'       => '6px',
					'px'       => '10px',
					'iconSize' => '16px',
				),
				'medium' => array(
					'h'        => '40px',
					'py'       => '8px',
					'px'       => '12px',
					'iconSize' => '18px',
				),
				'large'  => array(
					'h'        => '44px',
					'py'       => '10px',
					'px'       => '14px',
					'iconSize' => '20px',
				),
			),
			'checkbox'         => array(
				'small'  => array(
					's' => '16px',
				),
				'medium' => array(
					's' => '16px',
				),
				'large'  => array(
					's' => '19px',
				),
			),
			'radio'            => array(
				'small'  => array(
					'diameter' => '12px',
					'dotSize'  => '5px',
				),
				'medium' => array(
					'diameter' => '11px',
					'dotSize'  => '5px',
				),
				'large'  => array(
					'diameter' => '12px',
					'dotSize'  => '6px',
				),
			),
			'switch'           => array(
				'small'  => array(
					'w'                => '32px',
					'h'                => '16px',
					'thumbSize'        => '12px',
					'toImageGap'       => '8px',
					'imageToOptionGap' => '8px',
					'optionToPriceGap' => '4px',
					'priceToQtyGap'    => '4px',
				),
				'medium' => array(
					'w'                => '40px',
					'h'                => '20px',
					'thumbSize'        => '16px',
					'toImageGap'       => '10px',
					'imageToOptionGap' => '10px',
					'optionToPriceGap' => '6px',
					'priceToQtyGap'    => '6px',
				),
				'large'  => array(
					'w'                => '44px',
					'h'                => '24px',
					'thumbSize'        => '20px',
					'toImageGap'       => '12px',
					'imageToOptionGap' => '12px',
					'optionToPriceGap' => '8px',
					'priceToQtyGap'    => '8px',
				),
			),
			'range'            => array(
				'small'  => array(
					'trackH'      => '4px',
					'thumbSize'   => '12px',
					'thumbBorder' => '4px',
					'trackRadius' => '2px',
					'numberH'     => '24px',
					'numberPy'    => '2px',
					'numberPx'    => '6px',
				),
				'medium' => array(
					'trackH'      => '6px',
					'thumbSize'   => '18px',
					'thumbBorder' => '6px',
					'trackRadius' => '3px',
					'numberH'     => '28px',
					'numberPy'    => '4px',
					'numberPx'    => '8px',
				),
				'large'  => array(
					'trackH'      => '8px',
					'thumbSize'   => '24px',
					'thumbBorder' => '8px',
					'trackRadius' => '3px',
					'numberH'     => '32px',
					'numberPy'    => '4px',
					'numberPx'    => '10px',
				),
			),
			'file'             => array(
				'small'  => array(
					'previewSize'         => '40px',
					'fs'                  => '11px',
					'lh'                  => '14px',
					'uploadItemImageSize' => '40px',
					'uploadIconSize'      => '12px',
				),
				'medium' => array(
					'previewSize'         => '48px',
					'fs'                  => '13px',
					'lh'                  => '18px',
					'uploadItemImageSize' => '48px',
					'uploadIconSize'      => '15px',
				),
				'large'  => array(
					'previewSize'         => '56px',
					'fs'                  => '15px',
					'lh'                  => '22px',
					'uploadItemImageSize' => '56px',
					'uploadIconSize'      => '18px',
				),
			),
			'quantity'         => array(
				'small'  => array(
					'h' => '36px',
					'w' => '80px',
				),
				'medium' => array(
					'h' => '40px',
					'w' => '90px',
				),
				'large'  => array(
					'h' => '44px',
					'w' => '100px',
				),
			),
			'group'            => array(
				'small'  => array(
					'padding' => '16px',
				),
				'medium' => array(
					'padding' => '20px',
				),
				'large'  => array(
					'padding' => '24px',
				),
			),
			'phone'            => array(
				'small'  => array(
					'buttonPy' => '6px',
					'inputPy'  => '6px',
					'flagW'    => '20px',
					'flagH'    => '14px',
				),
				'medium' => array(
					'buttonPy' => '8px',
					'inputPy'  => '8px',
					'flagW'    => '24px',
					'flagH'    => '16px',
				),
				'large'  => array(
					'buttonPy' => '10px',
					'inputPy'  => '10px',
					'flagW'    => '28px',
					'flagH'    => '20px',
				),
			),
			'tooltip'          => array(
				'small'  => array(
					'iconSize' => '14px',
				),
				'medium' => array(
					'iconSize' => '16px',
				),
				'large'  => array(
					'iconSize' => '18px',
				),
			),
			'colorPickerBlock' => array(
				'small'  => array(
					'w' => '32px',
					'h' => '24px',
				),
				'medium' => array(
					'w' => '32px',
					'h' => '24px',
				),
				'large'  => array(
					'w' => '40px',
					'h' => '28px',
				),
			),
		);
	}

	/**
	 * Default legacy global style (common and field_comp), before extensions add theirs.
	 *
	 * @return array
	 */
	public static function legacy_defaults(): array {
		return array(
			'common'     => array(
				'heading'      => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 18,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 24,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 1.2,
							'unit' => 'px',
						),
						'_weight'     => '500',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#0B0E04',
				),
				'title'        => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 24,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '500',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#0B0E04',
				),
				'description'  => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 14,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 18,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '500',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#4e5049',
				),
				'content'      => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 14,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 20,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '400',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#192217',
				),
				'placeHolder'  => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 14,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 20,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '400',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#9FA79D',
				),
				'price'        => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 14,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 20,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '400',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#575E55',
				),
				'sectionTitle' => array(
					'open'  => false,
					'typo'  => array(
						'_size'       => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'_height'     => array(
							'val'  => 24,
							'unit' => 'px',
						),
						'_space'      => array(
							'val'  => 0,
							'unit' => 'px',
						),
						'_weight'     => '500',
						'_style'      => 'normal',
						'_decoration' => 'none',
					),
					'color' => '#0B0E04',
				),
			),
			'field_comp' => array(
				'section'     => array(
					'open'         => false,
					'settings'     => array(
						'paddingTB' => array(
							'val'  => 12,
							'unit' => 'px',
						),
						'paddingLR' => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'border'    => array(
							'val'  => 1,
							'unit' => 'px',
						),
						'radius'    => array(
							'val'  => 4,
							'unit' => 'px',
						),
					),
					'border_color' => '#9FA79D',
					'bg_color'     => '#ffffff',
				),
				'input_field' => array(
					'open'         => false,
					'settings'     => array(
						'paddingTB' => array(
							'val'  => 10,
							'unit' => 'px',
						),
						'paddingLR' => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'border'    => array(
							'val'  => 1,
							'unit' => 'px',
						),
						'radius'    => array(
							'val'  => 4,
							'unit' => 'px',
						),
					),
					'border_color' => array(
						'normal' => '#9FA79D',
						'hover'  => '#0B0E04',
					),
					'bg_color'     => array(
						'normal' => '#ffffff',
						'hover'  => '#ffffff',
					),
				),
				'range'       => array(
					'open'           => false,
					'settings'       => array(
						'height' => array(
							'val'  => 8,
							'unit' => 'px',
						),
					),
					'active_color'   => '#0b0e04',
					'inactive_color' => '#D5DAD4',
				),
				'checkbox'    => array(
					'open'         => false,
					'settings'     => array(
						'size'   => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'border' => array(
							'val'  => 1,
							'unit' => 'px',
						),
						'radius' => array(
							'val'  => 2,
							'unit' => 'px',
						),
					),
					'border_color' => array(
						'normal' => '#9FA79D',
						'active' => '#0b0e04',
					),
					'bg_color'     => array(
						'normal' => '#00000000',
						'active' => '#0b0e04',
					),
					'icon_color'   => '#ffffff',
				),
				'radio'       => array(
					'open'         => false,
					'settings'     => array(
						'size'   => array(
							'val'  => 16,
							'unit' => 'px',
						),
						'border' => array(
							'val'  => 2,
							'unit' => 'px',
						),
					),
					'border_color' => '#A1A1A1',
					'bg_color'     => '#00000000',
					'dot_color'    => '#0b0e04',
				),
				'switch'      => array(
					'open'         => false,
					'settings'     => array(
						'size'   => array(
							'val'  => 40,
							'unit' => 'px',
						),
						'border' => array(
							'val'  => 0,
							'unit' => 'px',
						),
					),
					'border_color' => array(
						'normal' => '#9FA79D',
						'active' => '#0b0e04',
					),
					'bg_color'     => array(
						'normal' => '#9FA79D',
						'active' => '#0b0e04',
					),
					'thumb_color'  => '#ffffff',
				),
				'others'      => array(
					'open'            => false,
					'separator_color' => '#9FA79D',
					'req_color'       => '#DF1C41',
					'error_color'     => '#ff0101',
				),
			),
		);
	}

	/**
	 * Default thematic style.
	 *
	 * @return array
	 */
	public static function thematic_defaults(): array {
		return array(
			'thematic'   => true,
			'presets'    => array(
				'palette' => 'classic',
				'custom'  => array(),
				'changed' => false,
			),
			'typography' => array(
				'size'  => 'md',
				'shape' => 'sharp',
			),
		);
	}
}
