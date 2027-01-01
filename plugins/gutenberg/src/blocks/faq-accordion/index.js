/**
 * FAQ Accordion Block
 *
 * @package wbcom-essential
 */

import { registerBlockType } from '@wordpress/blocks';

import './style.css';
import './editor.css';

import Edit from './edit';
import save, { saveUnescaped } from './save';
import { legacyColorDeprecation } from '../../shared/utils/legacy-colors';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	save,
	deprecated: [
		// Only the icon color was still fixed.
		legacyColorDeprecation( metadata, save, null, true ),
		// Before 4.7.4 the FAQPage script body was not escaped (a question with </script> broke the page).
		legacyColorDeprecation( metadata, saveUnescaped, null, true ),
		legacyColorDeprecation( metadata, save ),
		legacyColorDeprecation( metadata, saveUnescaped ),
	],
} );
