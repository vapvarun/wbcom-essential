<?php
/**
 * Per-element text and hover styles for Essential blocks.
 *
 * A block lists its styleable parts once in block.json:
 *
 *     "wbeElements": { "title": { "selector": ".wbe-hero__title" }, "button": { "selector": ".wbe-hero__btn", "hover": true } }
 *
 * Each part gets typography attributes ({part}FontSize, {part}FontSizeTablet, ...) and, with "hover", hover
 * colours ({part}HoverColor, {part}HoverBg); with "color", a text colour ({part}Color). This class registers those attributes and prints the scoped CSS
 * before the block when any of them is set. Static blocks keep their saved markup untouched, so existing
 * content stays valid. The editor side is src/shared/components/ElementStyles.js.
 *
 * @package wbcom-essential
 */

namespace WBCOM_ESSENTIAL\Gutenberg;

defined( 'ABSPATH' ) || exit;

/**
 * Element styles.
 */
class WBE_Elements {

	/**
	 * Parts per block name, from block.json.
	 *
	 * @var array<string,array>
	 */
	private static $elements = array();

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'block_type_metadata', array( __CLASS__, 'add_attributes' ) );
		// After BlockRegistrar::scope_blocks_without_id (10), so a block saved without a uniqueId uses its per-render scope.
		add_filter( 'render_block', array( __CLASS__, 'print_styles' ), 11, 2 );
	}

	/**
	 * Attributes one part adds.
	 *
	 * @param string $part  Part id.
	 * @param bool   $hover Whether the part is clickable.
	 * @param bool   $color Whether the part gets a text colour.
	 * @return array
	 */
	public static function attributes_for( $part, $hover, $color = false ) {
		$attrs = array(
			$part . 'FontFamily'     => array( 'type' => 'string' ),
			$part . 'FontSize'       => array( 'type' => 'number' ),
			$part . 'FontSizeTablet' => array( 'type' => 'number' ),
			$part . 'FontSizeMobile' => array( 'type' => 'number' ),
			$part . 'FontSizeUnit'   => array( 'type' => 'string' ),
			$part . 'FontWeight'     => array( 'type' => 'string' ),
			$part . 'LineHeight'     => array( 'type' => 'number' ),
			$part . 'LetterSpacing'  => array( 'type' => 'number' ),
			$part . 'TextTransform'  => array( 'type' => 'string' ),
		);
		if ( $color ) {
			$attrs[ $part . 'Color' ] = array( 'type' => 'string' );
		}
		if ( $hover ) {
			$attrs[ $part . 'HoverColor' ] = array( 'type' => 'string' );
			$attrs[ $part . 'HoverBg' ]    = array( 'type' => 'string' );
		}
		return $attrs;
	}

	/**
	 * Register the parts' attributes with the block (editor, REST and server render read them from here).
	 *
	 * @param array $metadata Block metadata from block.json.
	 * @return array
	 */
	public static function add_attributes( $metadata ) {
		$name = $metadata['name'] ?? '';
		if ( 0 !== strpos( $name, 'wbcom-essential/' ) || empty( $metadata['wbeElements'] ) || ! is_array( $metadata['wbeElements'] ) ) {
			return $metadata;
		}
		self::$elements[ $name ] = $metadata['wbeElements'];
		foreach ( $metadata['wbeElements'] as $part => $args ) {
			// A block's own attribute of the same name wins: it already has that setting.
			$metadata['attributes'] = ( $metadata['attributes'] ?? array() ) + self::attributes_for( $part, ! empty( $args['hover'] ), ! empty( $args['color'] ) );
		}
		return $metadata;
	}

	/**
	 * Print the parts' CSS before the block.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public static function print_styles( $content, $block ) {
		$name = $block['blockName'] ?? '';
		if ( empty( self::$elements[ $name ] ) || '' === $content ) {
			return $content;
		}
		$uid = (string) ( $block['attrs']['uniqueId'] ?? '' );
		if ( '' === $uid && preg_match( '/wbe-block-(auto-\d+)/', $content, $m ) ) {
			$uid = $m[1];
		}
		$css = self::css( $uid, self::$elements[ $name ], (array) ( $block['attrs'] ?? array() ) );
		return $css ? '<style>' . $css . '</style>' . $content : $content;
	}

	/**
	 * Scoped CSS for the parts that have a setting. Every value is checked against a fixed shape, because any
	 * author can write block attributes.
	 *
	 * @param string $uid      Block uniqueId.
	 * @param array  $elements Parts from block.json.
	 * @param array  $attrs    Block attributes.
	 * @return string
	 */
	public static function css( $uid, $elements, $attrs ) {
		if ( ! preg_match( '/^[A-Za-z0-9_-]+$/', $uid ) ) {
			return '';
		}
		$out = array(
			''       => '',
			'tablet' => '',
			'mobile' => '',
		);
		foreach ( $elements as $part => $args ) {
			$sel  = self::scope( $uid, (string) ( $args['selector'] ?? '' ), '' );
			$unit = in_array( $attrs[ $part . 'FontSizeUnit' ] ?? 'px', array( 'px', 'em', 'rem', 'vw' ), true ) ? ( $attrs[ $part . 'FontSizeUnit' ] ?? 'px' ) : 'px';
			$rule = array();
			foreach ( array(
				''       => 'FontSize',
				'tablet' => 'FontSizeTablet',
				'mobile' => 'FontSizeMobile',
			) as $device => $key ) {
				if ( isset( $attrs[ $part . $key ] ) && is_numeric( $attrs[ $part . $key ] ) ) {
					$size = 'font-size:' . (float) $attrs[ $part . $key ] . $unit . ';';
					if ( '' === $device ) {
						$rule[] = $size;
					} else {
						$out[ $device ] .= $sel . '{' . $size . '}';
					}
				}
			}
			$family = (string) ( $attrs[ $part . 'FontFamily' ] ?? '' );
			if ( preg_match( '/^var\(--wp--preset--font-family--[a-z0-9-]+\)$/', $family ) ) {
				$rule[] = 'font-family:' . $family . ';';
			}
			$weight = (string) ( $attrs[ $part . 'FontWeight' ] ?? '' );
			if ( preg_match( '/^[1-9]00$/', $weight ) ) {
				$rule[] = 'font-weight:' . $weight . ';';
			}
			if ( isset( $attrs[ $part . 'LineHeight' ] ) && is_numeric( $attrs[ $part . 'LineHeight' ] ) ) {
				$rule[] = 'line-height:' . (float) $attrs[ $part . 'LineHeight' ] . ';';
			}
			if ( isset( $attrs[ $part . 'LetterSpacing' ] ) && is_numeric( $attrs[ $part . 'LetterSpacing' ] ) ) {
				$rule[] = 'letter-spacing:' . (float) $attrs[ $part . 'LetterSpacing' ] . 'px;';
			}
			$case = (string) ( $attrs[ $part . 'TextTransform' ] ?? '' );
			if ( in_array( $case, array( 'none', 'uppercase', 'lowercase', 'capitalize' ), true ) ) {
				$rule[] = 'text-transform:' . $case . ';';
			}
			if ( ! empty( $args['color'] ) && self::is_color( $attrs[ $part . 'Color' ] ?? '' ) ) {
				$rule[] = 'color:' . $attrs[ $part . 'Color' ] . ';';
			}
			if ( $rule ) {
				$out[''] .= $sel . '{' . implode( '', $rule ) . '}';
			}
			$hover = array();
			// !important: blocks set their normal colours inline, which a stylesheet rule cannot otherwise beat.
			if ( self::is_color( $attrs[ $part . 'HoverColor' ] ?? '' ) ) {
				$hover[] = 'color:' . $attrs[ $part . 'HoverColor' ] . '!important;';
			}
			if ( self::is_color( $attrs[ $part . 'HoverBg' ] ?? '' ) ) {
				$hover[] = 'background-color:' . $attrs[ $part . 'HoverBg' ] . '!important;';
			}
			if ( $hover && ! empty( $args['hover'] ) ) {
				$out[''] .= self::scope( $uid, (string) $args['selector'], ':hover' ) . ',' . self::scope( $uid, (string) $args['selector'], ':focus-visible' ) . '{' . implode( '', $hover ) . '}';
			}
		}
		$css = $out[''];
		if ( $out['tablet'] ) {
			$css .= '@media (max-width:1024px){' . $out['tablet'] . '}';
		}
		if ( $out['mobile'] ) {
			$css .= '@media (max-width:767px){' . $out['mobile'] . '}';
		}
		return $css;
	}

	/**
	 * Prefix each selector in a list with the block scope.
	 *
	 * @param string $uid    Block uniqueId.
	 * @param string $selectors Selector list from block.json.
	 * @param string $suffix Pseudo-class to add.
	 * @return string
	 */
	private static function scope( $uid, $selectors, $suffix ) {
		// "&" is the block's own wrapper.
		return implode( ',', array_map( static fn( $s ) => '.wbe-block-' . $uid . ( '&' === trim( $s ) ? '' : ' ' . trim( $s ) ) . $suffix, explode( ',', $selectors ) ) );
	}

	/**
	 * A colour the pickers can produce: hex, rgb()/rgba(), hsl()/hsla() or a preset variable.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_color( $value ) {
		return is_string( $value ) && 1 === preg_match( '/^(#[0-9a-fA-F]{3,8}|(rgb|hsl)a?\([0-9.,%\s]+\)|var\(--wp--preset--color--[a-z0-9-]+\))$/', $value );
	}

	/**
	 * A server-rendered block's colour attribute ready for a style attribute: a 3 or 6 digit hex colour (what
	 * sanitize_hex_color() kept before 4.8.0) or a palette preset variable; otherwise the fallback.
	 *
	 * Use this for every colour attribute in a render.php, never sanitize_hex_color(), which drops palette picks.
	 * Other values (alpha hex, rgb(), transparent) stay dropped as before, so a saved page never changes look.
	 *
	 * @param mixed  $value    Attribute value.
	 * @param string $fallback Returned when the value is empty or not accepted.
	 * @return string
	 */
	public static function sanitize_color( $value, $fallback = '' ) {
		if ( is_string( $value ) && ( sanitize_hex_color( $value ) || 1 === preg_match( '/^var\(--wp--preset--color--[a-z0-9-]+\)$/', $value ) ) ) {
			return $value;
		}
		return $fallback;
	}

	/**
	 * CSS custom properties for a block's colour settings, keeping only valid colours.
	 *
	 * @param array<string, mixed>  $attributes Block attributes.
	 * @param array<string, string> $map        Attribute name => custom property name.
	 * @return string Declarations such as "--x:#fff;", or ''.
	 */
	public static function color_vars( $attributes, $map ) {
		$style = '';
		foreach ( $map as $attr => $var ) {
			if ( self::is_color( $attributes[ $attr ] ?? '' ) ) {
				$style .= $var . ':' . $attributes[ $attr ] . ';';
			}
		}
		return $style;
	}
}
