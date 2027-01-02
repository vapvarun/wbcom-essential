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
import { execFileSync } from 'child_process';
import { SRC, BLOCKS, STATIC_BLOCKS, defaults, renderSave } from './save-harness';
import { buildVariant, commentAttributes } from './variant-template';

const INDEX = path.join( __dirname, '../../../includes/ai/component-index.json' );

const SIDECAR_LISTS = [ 'use_when', 'avoid_when', 'sections', 'pairs_with', 'limits' ];

// A block's category names the plugin it needs; the rest work on any site.
const REQUIRES = {
	'essential-buddypress': [ 'buddypress' ],
	'essential-forums': [ 'bbpress' ],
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
	const comment = commentAttributes( metadata, attributes );
	const attrs = Object.keys( comment ).length ? serializeAttributes( comment ) + ' ' : '';
	return null === html
		? `<!-- wp:${ metadata.name } ${ attrs }/-->`
		: `<!-- wp:${ metadata.name } ${ attrs }-->\n${ html }\n<!-- /wp:${ metadata.name } -->`;
}

/**
 * A variant as buildVariant() takes it: title, description and design come from the look of the same name in
 * block.json (the editor's block variations); ai.json has the content, and attributes that are not design.
 *
 * @param {Object} metadata block.json.
 * @param {string} name     Variant name.
 * @param {Object} variant  Variant in ai.json.
 * @return {Object} Variant.
 */
function withLook( metadata, name, variant ) {
	const look = ( metadata.variations || [] ).find( ( variation ) => name === variation.name );
	return look
		? { ...variant, title: look.title, description: look.description, design: look.attributes, attributes: { ...look.attributes, ...variant.attributes } }
		: variant;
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
		...( isStatic && {
			variants: Object.fromEntries(
				Object.entries( sidecar.variants ).map( ( [ name, variant ] ) => [ name, buildVariant( slug, metadata, withLook( metadata, name, variant ) ) ] )
			),
		} ),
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

/**
 * Fill a variant with the PHP that composes pages (includes/abilities.php).
 *
 * @param {Object}   variant Built variant.
 * @param {Object[]} sets    Content sets: slot path => value.
 * @return {Object[]} { attrs, markup, notes } for each set.
 */
const fill = ( variant, sets ) =>
	JSON.parse( execFileSync( 'php', [ '-n', path.join( __dirname, 'fill-variant.php' ) ], { input: JSON.stringify( { variant, sets } ), maxBuffer: 1e8 } ) );

describe( 'AI component catalog: blocks', () => {
	it.each( BLOCKS )( '%s has a valid ai.json sidecar and an example', ( slug ) => {
		const sidecar = readJson( path.join( SRC, slug, 'ai.json' ) );
		// Optional 'requires' overrides the category default (a block that needs a BuddyPress component, or none).
		const keys = [ 'purpose', ...SIDECAR_LISTS, ...( STATIC_BLOCKS.includes( slug ) ? [ 'variants' ] : [] ), ...( sidecar.requires ? [ 'requires' ] : [] ) ];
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
		if ( STATIC_BLOCKS.includes( slug ) ) {
			// One to four named variants: a description, fixed design attributes and the content an agent fills.
			const metadata = readJson( path.join( SRC, slug, 'block.json' ) );
			const names = Object.keys( sidecar.variants );
			expect( names.length ).toBeGreaterThanOrEqual( 1 );
			expect( names.length ).toBeLessThanOrEqual( 4 );
			names.forEach( ( name ) => {
				expect( name ).toMatch( /^[a-z0-9-]+$/ );
				const variant = withLook( metadata, name, sidecar.variants[ name ] );
				expect( variant.description && variant.attributes && variant.content ).toBeTruthy();
				// What a variant needs is one of its slots, and there is another variant to use without it.
				if ( variant.needs ) {
					expect( built[ `wbcom-essential/${ slug }` ].variants[ name ].slots ).toHaveProperty( [ variant.needs.slot ] );
					expect( names ).toContain( variant.needs.without );
				}
				expect( Object.keys( built[ `wbcom-essential/${ slug }` ].variants[ name ].slots ).length ).toBeGreaterThan( 0 );
			} );
		}
		expect( require( `../src/blocks/${ slug }/block.json` ).example ).toBeDefined();
	} );

	it.each( BLOCKS.filter( ( slug ) => require( `../src/blocks/${ slug }/block.json` ).variations ) )( '%s: picking a look changes only the design', ( slug ) => {
		const { variations, attributes } = readJson( path.join( SRC, slug, 'block.json' ) );
		const { variants } = readJson( path.join( SRC, slug, 'ai.json' ) );
		const keys = Object.keys( variations[ 0 ].attributes ).sort();
		variations.forEach( ( look ) => {
			expect( Object.keys( variants ) ).toContain( look.name );
			// Every look sets the same attributes, so nothing of the look before it stays behind.
			expect( Object.keys( look.attributes ).sort() ).toEqual( keys );
			keys.forEach( ( key ) => expect( attributes ).toHaveProperty( key ) );
			// Never the owner's words, links or photo.
			Object.keys( variants[ look.name ].content ).forEach( ( key ) => expect( keys ).not.toContain( key ) );
		} );
	} );

	// The PHP compose fills these templates; a filled template must be exactly what save() writes for the same
	// attributes, or the block editor flags the block as invalid. Sample text must never come through.
	const variantCases = STATIC_BLOCKS.flatMap( ( slug ) =>
		Object.keys( built[ `wbcom-essential/${ slug }` ].variants ).map( ( name ) => [ slug, name ] )
	);
	const given = ( slot, i ) => {
		if ( 'number' === slot.kind ) {
			return 40 + i;
		}
		return 'url' === slot.kind ? `https://example.com/?a=${ i }&b="q"` : `Tom & "Jerry" <b>it's</b> &amp; 5 > 3 {{x|raw}} {{/}} \\ \u2028 é ${ i }`;
	};
	it.each( variantCases )( '%s variant %s: filled slots equal save()', ( slug, name ) => {
		const metadata = readJson( path.join( SRC, slug, 'block.json' ) );
		const variant = built[ `wbcom-essential/${ slug }` ].variants[ name ];
		const paths = Object.keys( variant.slots );
		const pick = ( keep ) => Object.fromEntries( paths.filter( keep ).map( ( p, i ) => [ p, given( variant.slots[ p ], i ) ] ) );
		const texts = paths.filter( ( p ) => 'url' !== variant.slots[ p ].kind );
		const sets = [
			pick( () => true ),
			// Each slot missing on its own, and each text or number alone.
			...paths.map( ( missing ) => pick( ( p ) => p !== missing ) ),
			...texts.map( ( only ) => pick( ( p ) => p === only ) ),
			// Items left out at the end, at the start and in the middle.
			...[ /\.[1-9]/, /\.0/, /\.1/ ].map( ( out ) => pick( ( p ) => ! out.test( p ) ) ),
			pick( ( p, i ) => i % 2 ),
			pick( ( p, i ) => i % 3 ),
		].filter( ( set ) => Object.keys( set ).length );
		const filled = fill( variant, sets );
		sets.forEach( ( set, n ) => {
			const { attrs, markup } = filled[ n ];
			if ( '' === markup ) {
				// Only links, or only items without the number they need.
				expect( texts.filter( ( p ) => p in set && ! /^(stats|bars)\./.test( p ) ) ).toEqual( [] );
				return;
			}
			expect( markup ).toBe( renderSave( slug, { ...defaults( metadata ), ...attrs }, { generatedClass: true } ) );
			expect( markup ).not.toContain( 'wbeuid00' );
			texts.forEach( ( p ) => {
				const { sample } = variant.slots[ p ];
				if ( 'string' === typeof sample && sample.length > 4 ) {
					expect( markup ).not.toContain( sample );
				}
			} );
		} );
	} );

	it( 'a look a developer adds or removes is the same for AI tools', () => {
		const { variations } = readJson( path.join( SRC, 'cta', 'block.json' ) );
		const [ stacked, inline, strip ] = variations;
		const own = ( from, look ) => ( { ...from, name: 'own-' + from.name, title: 'Own', attributes: { ...from.attributes, look } } );
		const looks = [ inline, strip, own( strip, 'strip own' ), own( inline, 'own' ), { name: 'other', title: 'Other', attributes: { ...stacked.attributes, look: 'x', layout: 'grid' } } ];
		const entry = built[ 'wbcom-essential/cta' ];
		const variants = JSON.parse( execFileSync( 'php', [ '-n', path.join( __dirname, 'looks.php' ) ], { input: JSON.stringify( { slug: 'cta', entry, looks } ), maxBuffer: 1e8 } ) );
		// Removed: gone. A design none of ours has: not offered, PHP cannot draw it.
		expect( Object.keys( variants ) ).toEqual( [ 'inline', 'strip', 'own-strip', 'own-inline' ] );
		[ 'own-strip', 'own-inline' ].forEach( ( name ) => {
			const { attrs, markup } = fill( variants[ name ], [ { heading: 'Hi', description: 'Text', buttonText: 'Go', buttonUrl: '/go' } ] )[ 0 ];
			expect( markup ).toContain( 'wbe-cta--look-own' );
			expect( markup ).toBe( renderSave( 'cta', { ...defaults( readJson( path.join( SRC, 'cta', 'block.json' ) ) ), ...attrs }, { generatedClass: true } ) );
		} );
	} );

	it.each( [
		[ 'a.jpg?w=1&h=2;v=3', 'a.jpg?w=1&h=2;v=3' ],
		[ "a(1)'.jpg", 'a%281%29%27.jpg' ],
		[ 'a&#41;;b', 'a%29;b' ],
		[ 'a&#x29;;b', 'a%29;b' ],
		[ 'a&rpar;;b', 'a%29;b' ],
		[ 'a&amp;#41;;b', 'a&#41%3B;b' ],
	] )( 'a photo address stays inside CSS url(): %s', ( url, expected ) => {
		expect( execFileSync( 'php', [ '-n', path.join( __dirname, 'looks.php' ) ], { input: JSON.stringify( { url } ) } ).toString() ).toBe( expected );
	} );

	it( 'leaves out what nobody gave', () => {
		const block = ( slug ) => Object.values( built[ `wbcom-essential/${ slug }` ].variants )[ 0 ];
		const one = ( slug, content ) => fill( block( slug ), [ content ] )[ 0 ];
		const quote = one( 'testimonial-carousel', { 'testimonials.0.quote': 'Great', 'testimonials.0.name': 'Ann' } );
		expect( quote.attrs.testimonials ).toEqual( [ { quote: 'Great', name: 'Ann', role: '', avatar: '' } ] );
		expect( quote.notes.join() ).toContain( 'testimonials.0.role' );
		const stats = one( 'stats-counter', { 'stats.0.number': 12, 'stats.0.label': 'Workshops', 'stats.1.label': 'No number' } );
		expect( stats.attrs.stats ).toEqual( [ { number: 12, prefix: '', suffix: '', label: 'Workshops' } ] );
		expect( stats.attrs.columns ).toBe( 1 );
		expect( stats.notes.join() ).toContain( 'stats.1' );
		const bars = one( 'progress-bar', { 'bars.0.label': 'PHP', 'bars.0.percentage': 80, 'bars.2.label': 'CSS', 'bars.2.percentage': 0 } );
		expect( bars.attrs.bars.map( ( bar ) => [ bar.label, bar.percentage ] ) ).toEqual( [ [ 'PHP', 80 ], [ 'CSS', 0 ] ] );
		expect( one( 'hero', {} ).markup ).toBe( '' );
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

test( 'the component list carries no data of the site it was built on', () => {
	const raw = JSON.parse( fs.readFileSync( path.resolve( __dirname, '../../../includes/ai/component-index.json' ), 'utf8' ) );
	const names = [ 'menu', 'profile_dropdown_menu', 'profile_types', 'tags', 'authors', 'wbcom_query_categories' ];
	const found = [];
	JSON.stringify( raw, ( key, value ) => {
		if ( value && ( names.includes( key ) || names.includes( value.name ) ) && value.options ) {
			found.push( value.name || key );
		}
		return value;
	} );
	expect( found ).toEqual( [] );
} );

test( 'the list holds no address of the site that built it', () => {
	expect( fs.readFileSync( INDEX, 'utf8' ) ).not.toMatch( /\/\/(localhost|127\.0\.0\.1|[\w-]+\.(local|test))\b/ );
} );
