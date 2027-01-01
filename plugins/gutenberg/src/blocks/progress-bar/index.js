/**
 * Progress Bar Block
 *
 * @package wbcom-essential
 */

import { registerBlockType } from '@wordpress/blocks';

import './style.css';
import './editor.css';

import Edit from './edit';
import save from './save';
import { legacyColorDeprecation } from '../../shared/utils/legacy-colors';
import metadata from './block.json';

// The three sample bars had fixed colors. Content saved with them keeps them.
const COLORS = [ '#667eea', '#764ba2', '#f5576c' ];
const coloredBars = {
	...metadata,
	attributes: {
		...metadata.attributes,
		bars: { ...metadata.attributes.bars, default: metadata.attributes.bars.default.map( ( bar, i ) => ( { ...bar, color: COLORS[ i ] } ) ) },
	},
};

registerBlockType( metadata.name, {
	edit: Edit,
	save,
	deprecated: [
		{ attributes: coloredBars.attributes, supports: metadata.supports, save },
		legacyColorDeprecation( metadata, save ),
		legacyColorDeprecation( coloredBars, save ),
	],
} );
