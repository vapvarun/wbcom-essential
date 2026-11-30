/**
 * The "blocks" half of the AI component catalog (includes/ai/component-index.json).
 *
 * Builds every block's entry from its block.json, its ai.json sidecar (the human-written fields) and, for static
 * blocks, its save() through save-harness.js. By default it checks the committed index matches (drift check);
 * AI_CATALOG_WRITE=1 writes the "blocks" key instead. The "widgets" half and docs/ai/COMPONENTS.md come from
 * scripts/build-ai-catalog.php; `npm run build:ai-catalog` runs both.
 */

import fs from 'fs';
import path from 'path';
import { SRC, BLOCKS, STATIC_BLOCKS, defaults, renderSave } from './save-harness';

const INDEX = path.join( __dirname, '../../../includes/ai/component-index.json' );

const SIDECAR_LISTS = [ 'use_when', 'avoid_when', 'sections', 'pairs_with', 'limits' ];

// A block's category names the plugin it needs; the rest work on any site.
const REQUIRES = {
	'essential-buddypress': [ 'buddypress' ],
	'essential-woocommerce': [ 'woocommerce' ],
	'essential-edd': [ 'edd' ],
};

const readJson = ( file ) => JSON.parse( fs.readFileSync( file, 'utf8' ) );

/**
 * Block comment attributes as WordPress serializes them (serializeAttributes in @wordpress/blocks).
 *
 * @param {Object} attrs Attributes.
 * @return {string} JSON safe inside an HTML comment.
 */
const serializeAttributes = ( attrs ) =>
	JSON.stringify( attrs )
		.replace( /--/g, '\\u002d\\u002d' )
		.replace( /</g, '\\u003c' )
		.replace( />/g, '\\u003e' )
		.replace( /&/g, '\\u0026' )
		.replace( /\\"/g, '\\u0022' );

/**
 * Block markup as WordPress saves it: defaults and sourced attributes stay out of the comment.
 *
 * @param {Object}      metadata   block.json.
 * @param {Object}      attributes Full attribute set.
 * @param {string|null} html       save() output, null for a dynamic block.
 * @return {string} Serialized block.
 */
function serializeBlock( metadata, attributes, html ) {
	const comment = {};
	Object.entries( metadata.attributes || {} ).forEach( ( [ name, schema ] ) => {
		const value = attributes[ name ];
		if ( undefined === value || schema.source || ( 'default' in schema && JSON.stringify( schema.default ) === JSON.stringify( value ) ) ) {
			return;
		}
		comment[ name ] = value;
	} );
	const attrs = Object.keys( comment ).length ? serializeAttributes( comment ) + ' ' : '';
	return null === html
		? `<!-- wp:${ metadata.name } ${ attrs }/-->`
		: `<!-- wp:${ metadata.name } ${ attrs }-->\n${ html }\n<!-- /wp:${ metadata.name } -->`;
}

function buildEntry( slug ) {
	const metadata = readJson( path.join( SRC, slug, 'block.json' ) );
	const sidecar = readJson( path.join( SRC, slug, 'ai.json' ) );
	const isStatic = STATIC_BLOCKS.includes( slug );

	const example = ( attributes ) =>
		serializeBlock( metadata, attributes, isStatic ? renderSave( slug, attributes, { generatedClass: true } ) : null );
	const minimal = defaults( metadata );

	const attributes = {};
	Object.entries( metadata.attributes || {} ).forEach( ( [ name, schema ] ) => {
		attributes[ name ] = { type: schema.type };
		if ( schema.enum ) {
			attributes[ name ].enum = schema.enum;
		}
		if ( undefined !== schema.default ) {
			attributes[ name ].default = schema.default;
		}
	} );

	return {
		title: metadata.title,
		description: metadata.description,
		category: metadata.category,
		requires: REQUIRES[ metadata.category ] || [],
		render: isStatic ? 'static' : 'dynamic',
		...sidecar,
		attributes,
		supports: metadata.supports || {},
		examples: {
			minimal: example( minimal ),
			rich: example( { ...minimal, ...( metadata.example?.attributes || {} ) } ),
		},
	};
}

const built = {};
BLOCKS.forEach( ( slug ) => {
	built[ `wbcom-essential/${ slug }` ] = buildEntry( slug );
} );

describe( 'AI component catalog: blocks', () => {
	it.each( BLOCKS )( '%s has a valid ai.json sidecar and an example', ( slug ) => {
		const sidecar = readJson( path.join( SRC, slug, 'ai.json' ) );
		const keys = [ 'purpose', ...SIDECAR_LISTS, ...( STATIC_BLOCKS.includes( slug ) ? [ 'variants' ] : [] ) ];
		expect( Object.keys( sidecar ).sort() ).toEqual( keys.sort() );
		expect( typeof sidecar.purpose ).toBe( 'string' );
		expect( sidecar.purpose.length ).toBeGreaterThan( 0 );
		SIDECAR_LISTS.forEach( ( key ) => {
			expect( Array.isArray( sidecar[ key ] ) && sidecar[ key ].every( ( v ) => 'string' === typeof v ) ).toBe( true );
		} );
		// A block can pair with another block or with an Elementor widget (wbcom-*); a block name must exist.
		sidecar.pairs_with
			.filter( ( name ) => name.startsWith( 'wbcom-essential/' ) )
			.forEach( ( name ) => expect( Object.keys( built ) ).toContain( name ) );
		if ( sidecar.variants ) {
			expect( sidecar.variants !== null && 'object' === typeof sidecar.variants && ! Array.isArray( sidecar.variants ) ).toBe( true );
		}
		expect( require( `../src/blocks/${ slug }/block.json` ).example ).toBeDefined();
	} );

	if ( process.env.AI_CATALOG_WRITE ) {
		it( 'writes the blocks half of the index', () => {
			const raw = fs.readFileSync( INDEX, 'utf8' );
			// The widgets half (last key) is kept byte for byte: JSON.parse would move numeric option keys first.
			const start = raw.indexOf( '\n    "widgets": ' );
			expect( start ).toBeGreaterThan( -1 );
			const widgets = raw.slice( start + '\n    "widgets": '.length, raw.lastIndexOf( '}' ) ).trimEnd();
			const index = { ...JSON.parse( raw ), blocks: built, widgets: 0 };
			fs.writeFileSync( INDEX, JSON.stringify( index, null, 4 ).replace( '"widgets": 0', () => `"widgets": ${ widgets }` ) + '\n' );
		} );
	} else {
		it( 'matches the committed index (run npm run build:ai-catalog after changing a block)', () => {
			expect( readJson( INDEX ).blocks ).toEqual( built );
		} );
	}
} );
