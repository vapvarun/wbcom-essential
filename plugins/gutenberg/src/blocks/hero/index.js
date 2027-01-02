/**
 * Hero Section Block
 *
 * @package wbcom-essential
 */

import { registerBlockType } from '@wordpress/blocks';

import './style.css';
import './editor.css';

import Edit from './edit';
import save from './save';
import metadata from './block.json';

/** The fixed colors a hero had before its defaults followed the theme (up to the first 4.8.1 build). */
const FIXED_COLORS = {
	gradientStart: '#5a6fce',
	gradientEnd: '#68428f',
	headingColor: '#ffffff',
	subheadingColor: '#ffffff',
	buttonOneBg: '#ffffff',
	buttonOneColor: '#1e1e2e',
	buttonTwoColor: '#ffffff',
};

const withDefaults = ( colors ) => ( {
	...metadata.attributes,
	...Object.fromEntries( Object.entries( colors ).map( ( [ name, value ] ) => [ name, { ...metadata.attributes[ name ], default: value } ] ) ),
} );

// A hero saved with those defaults keeps them: they are read here, and written out as picked colors on the next save.
const fixedColors = { attributes: withDefaults( FIXED_COLORS ), supports: metadata.supports, save };

/*
 * Until 4.7.3 the default gradient was #667eea -> #764ba2 with an 80% white subheading, which failed AA
 * (2.93:1). Heroes saved with those defaults validate here. On the default background they move to the new,
 * darker defaults; a hero on the owner's own background keeps its old subheading colour, so its look is
 * unchanged. BlockRegistrar.php makes the same swap at render time for pages nobody reopens.
 */
const OLD_DEFAULTS = {
	gradientStart: '#667eea',
	gradientEnd: '#764ba2',
	subheadingColor: 'rgba(255,255,255,0.8)',
};

const oldDefaultColours = {
	attributes: withDefaults( { ...FIXED_COLORS, ...OLD_DEFAULTS } ),
	supports: metadata.supports,
	save,
	migrate( attrs ) {
		// An unset object attribute (backgroundImage) parses here as {}; drop it so it stays unset on save.
		const attributes = Object.fromEntries(
			Object.entries( attrs ).filter(
				( [ , value ] ) => ! ( value && 'object' === typeof value && ! Array.isArray( value ) && ! Object.keys( value ).length )
			)
		);
		const onDefaultBackground =
			'gradient' === attributes.backgroundType &&
			OLD_DEFAULTS.gradientStart === attributes.gradientStart &&
			OLD_DEFAULTS.gradientEnd === attributes.gradientEnd;
		if ( ! onDefaultBackground ) {
			return attributes;
		}
		const migrated = {
			...attributes,
			gradientStart: FIXED_COLORS.gradientStart,
			gradientEnd: FIXED_COLORS.gradientEnd,
		};
		if ( OLD_DEFAULTS.subheadingColor === attributes.subheadingColor ) {
			migrated.subheadingColor = FIXED_COLORS.subheadingColor;
		}
		return migrated;
	},
};

registerBlockType( metadata.name, {
	edit: Edit,
	save,
	deprecated: [ fixedColors, oldDefaultColours ],
} );
