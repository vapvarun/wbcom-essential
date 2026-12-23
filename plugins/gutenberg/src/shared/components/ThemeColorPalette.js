/**
 * The one colour control every block uses: the site's palette (theme, then WordPress default) plus a custom picker.
 *
 * A palette pick is stored the way core blocks store it, as var(--wp--preset--color--<slug>), so the block follows
 * a later palette switch and the theme's dark mode. A custom pick is stored as the colour itself (hex) and stays
 * fixed. Values saved before 4.8.0 are hex custom picks and are shown and kept as they are.
 *
 * Takes the same props as ColorPalette from @wordpress/components (value, onChange, clearable, enableAlpha).
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import * as blockEditor from '@wordpress/block-editor';
import { ColorPalette } from '@wordpress/components';

const PRESET = /^var\(--wp--preset--color--([a-z0-9-]+)\)$/;
const SETTINGS = [ 'color.palette.theme', 'color.palette.default', 'color.defaultPalette' ];

/**
 * The palette origins the editor offers, in core's order: theme first, then default (when the theme allows it).
 *
 * @return {Array<{name: string, colors: Array}>} Origins for ColorPalette.
 */
export function usePaletteOrigins() {
	// useSettings arrived in WordPress 6.5; older versions have useSetting (same pattern as ElementStyles.js).
	const [ theme, def, showDefault ] = blockEditor.useSettings
		? blockEditor.useSettings( ...SETTINGS )
		: SETTINGS.map( ( path ) => blockEditor.useSetting( path ) ); // eslint-disable-line react-hooks/rules-of-hooks
	const origins = [];
	if ( theme?.length ) {
		origins.push( { name: __( 'Theme', 'wbcom-essential' ), colors: theme } );
	}
	if ( false !== showDefault && def?.length ) {
		origins.push( { name: __( 'Default', 'wbcom-essential' ), colors: def } );
	}
	return origins;
}

const swatches = ( origins ) => origins.flatMap( ( origin ) => origin.colors || [] );

/**
 * The value to store for a picked colour: a palette swatch becomes its preset variable, a custom pick stays as is.
 *
 * Newer WordPress passes the swatch slug, so two swatches with the same colour (Reign's primary and accent, which
 * differ in dark mode) are told apart. Older versions pass only the colour; a swatch is then found by its colour.
 * The custom picker passes no index, so a custom colour stays hex even when it equals a swatch.
 *
 * @param {string|undefined} color   Colour the picker returned.
 * @param {number|undefined} index   Swatch or origin index (undefined for the custom picker).
 * @param {string|undefined} slug    Swatch slug (newer WordPress).
 * @param {Array}            origins Palette origins.
 * @return {string} Stored value ('' when cleared).
 */
export function toStoredColor( color, index, slug, origins ) {
	if ( ! color ) {
		return '';
	}
	if ( undefined === index ) {
		return color;
	}
	const match = slug
		? { slug }
		: swatches( origins ).find( ( s ) => s.slug && 'string' === typeof s.color && s.color.toLowerCase() === color.toLowerCase() );
	return match?.slug && /^[a-z0-9-]+$/.test( match.slug ) ? `var(--wp--preset--color--${ match.slug })` : color;
}

/**
 * The colour to show for a stored value, so a stored preset variable marks its swatch as selected.
 *
 * @param {string|undefined} value   Stored value.
 * @param {Array}            origins Palette origins.
 * @return {string|undefined} Colour for ColorPalette.
 */
export function toShownColor( value, origins ) {
	const slug = PRESET.exec( value || '' )?.[ 1 ];
	if ( ! slug ) {
		return value;
	}
	return swatches( origins ).find( ( s ) => s.slug === slug )?.color || value;
}

export default function ThemeColorPalette( { value, onChange, ...rest } ) {
	const origins = usePaletteOrigins();
	return (
		<ColorPalette
			{ ...rest }
			colors={ origins }
			value={ toShownColor( value, origins ) }
			// Newer WordPress marks exactly the stored swatch, even when another swatch has the same colour.
			selectedSlug={ PRESET.exec( value || '' )?.[ 1 ] }
			onChange={ ( color, index, slug ) => onChange( toStoredColor( color, index, slug, origins ) ) }
		/>
	);
}
