/**
 * Renders a static block's save() outside the editor, for the saved-markup snapshots and the AI component catalog.
 *
 * save() is rendered with @wordpress/element. The two editor helpers save() uses get faithful stand-ins:
 * useBlockProps.save() passes the block's own props through, and RichText.Content prints its value as raw HTML in
 * its tag (bare without a tagName), as WordPress does. With `generatedClass` the stand-in also adds the wp-block-*
 * class WordPress puts first (generated-class-name hook), so the markup is what the editor validates against.
 */

import fs from 'fs';
import path from 'path';
import { createElement, renderToString } from '@wordpress/element';

let mockGeneratedClass = '';

jest.mock(
	'@wordpress/block-editor',
	() => {
		const { createElement: el, RawHTML } = require( '@wordpress/element' );
		return {
			useBlockProps: {
				save: ( props = {} ) => {
					if ( ! mockGeneratedClass ) {
						return props;
					}
					const own = 'string' === typeof props.className ? props.className.split( ' ' ) : [];
					return { ...props, className: [ ...new Set( [ mockGeneratedClass, ...own ] ) ].join( ' ' ).trim() };
				},
			},
			RichText: {
				Content: ( { tagName, value = '', ...rest } ) =>
					tagName
						? el( tagName, { ...rest, dangerouslySetInnerHTML: { __html: value } } )
						: el( RawHTML, null, value ),
			},
		};
	},
	{ virtual: true }
);

export const SRC = path.join( __dirname, '../src/blocks' );

/** Every block folder with a block.json, alphabetical. */
export const BLOCKS = fs
	.readdirSync( SRC )
	.filter( ( slug ) => fs.existsSync( path.join( SRC, slug, 'block.json' ) ) )
	.sort();

/** Blocks whose markup save() writes into post content (no server render). */
export const STATIC_BLOCKS = BLOCKS.filter( ( slug ) => ! require( `../src/blocks/${ slug }/block.json` ).render );

/**
 * Attribute values from block.json defaults.
 *
 * @param {Object} metadata block.json.
 * @return {Object} Attributes.
 */
export function defaults( metadata ) {
	const out = {};
	Object.entries( metadata.attributes || {} ).forEach( ( [ name, def ] ) => {
		if ( undefined !== def.default ) {
			out[ name ] = def.default;
		}
	} );
	return out;
}

/**
 * The HTML a static block's save() writes for these attributes.
 *
 * @param {string}  slug                   Block folder.
 * @param {Object}  attributes             Full attribute set.
 * @param {Object}  options
 * @param {boolean} options.generatedClass Add the wp-block-* class WordPress adds.
 * @return {string} HTML.
 */
export function renderSave( slug, attributes, { generatedClass = false } = {} ) {
	const save = require( `../src/blocks/${ slug }/save.js` ).default;
	mockGeneratedClass = generatedClass ? `wp-block-wbcom-essential-${ slug }` : '';
	try {
		return renderToString( createElement( save, { attributes } ) );
	} finally {
		mockGeneratedClass = '';
	}
}
