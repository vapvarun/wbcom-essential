/**
 * Slot templates for the static blocks' named variants (the "variants" of includes/ai/component-index.json).
 *
 * A variant in a block's ai.json is { description, attributes, content }: `attributes` are fixed design settings,
 * and every non-empty string or number leaf under `content` is a slot an AI agent may fill (colours stay
 * fixed). buildVariant() renders save() once with a probe value in each slot and reads back where and how each
 * probe was written, so the template records the escaping of every occurrence:
 *
 *   {{path|text}}     text node            escapeHTML (& not starting an entity, <)
 *   {{path|attr}}     HTML attribute       escapeAttribute (&, ", <, >)
 *   {{path|raw}}      RichText.Content     as stored (the slot is an HTML attribute: the stored value is escaped text)
 *   {{path|json}}     JSON inside a script  JSON.stringify, quotes stripped, <, > and & as \u003C \u003E \u0026
 *   {{path|jsonattr}} JSON in an attribute escapeAttribute( JSON )
 *   {{path|initial}}  first letter, upper  escapeHTML( value.charAt( 0 ).toUpperCase() )
 *   {{path|num}}      a number             String( number )
 *   {{path|ctx|x}}    x is what save() writes when the slot is empty
 *
 * An empty slot or a left-out item can remove markup (a button, a whole card). buildVariant() renders those cases
 * too and wraps what disappears in {{#cond}}...{{/}}: cond is a slot path, an item path (stats.2), or several slot
 * paths joined by | when any of them keeps the markup. `lists` names each list and the fewest items its template
 * can hold; `fit` is the column count that shrinks to the number of items.
 *
 * includes/abilities.php fills the templates; ai-catalog.test.js runs that PHP and proves a filled template is byte
 * for byte what save() writes for the same attributes.
 */

import { renderSave, defaults } from './save-harness';

/** Stands in for the block's uniqueId in the template; compose swaps in a fresh 8-character id. */
export const UID = 'wbeuid00';

// Probe: a per-slot Cyrillic letter (so a derived first letter can be traced back), a marker, then a tail whose
// escaped form names the context.
const TAIL = 'q"<>';
const LETTERS = 'абвгдежзийклмнопрстуфхцчшщъыьэюя';
const NUM_BASE = 73100000;
const FIT_N = 99;
// Attributes that say how many items sit side by side.
const FIT = [ 'columns', 'slidesPerView' ];
// Content leaves that are design values, never text.
const FIXED = /(color|bg)$/i;

const escAmp = ( v ) => v.replace( /&(?!([a-z0-9]+|#[0-9]+|#x[a-f0-9]+);)/gi, '&amp;' );
const escText = ( v ) => escAmp( v ).replace( /</g, '&lt;' );
const escAttr = ( v ) => escAmp( v ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
const rawJson = ( v ) => JSON.stringify( v ).slice( 1, -1 );
// In a script element (FAQ schema) save() also escapes <, > and & so the text cannot close the script.
const json = ( v ) => rawJson( v ).replace( /</g, '\\u003C' ).replace( />/g, '\\u003E' ).replace( /&/g, '\\u0026' );

const CONTEXTS = {
	text: escText,
	attr: escAttr,
	raw: ( v ) => v,
	json,
	jsonattr: ( v ) => escAttr( rawJson( v ) ),
	initial: ( v ) => escText( v.charAt( 0 ).toUpperCase() ),
	num: ( v ) => String( v ),
};
const PROBED = [ 'text', 'attr', 'raw', 'json', 'jsonattr' ];

/**
 * Map every leaf of a value.
 *
 * @param {*}        value Value.
 * @param {Function} fn    ( leaf, path ) => new leaf.
 * @param {Array}    path  Path so far.
 * @return {*} Mapped copy.
 */
function mapLeaves( value, fn, path = [] ) {
	if ( Array.isArray( value ) ) {
		return value.map( ( v, i ) => mapLeaves( v, fn, [ ...path, i ] ) );
	}
	if ( value && 'object' === typeof value ) {
		return Object.fromEntries( Object.entries( value ).map( ( [ k, v ] ) => [ k, mapLeaves( v, fn, [ ...path, k ] ) ] ) );
	}
	return fn( value, path );
}

/**
 * Attributes as they go in the block comment: defaults and sourced attributes left out.
 *
 * @param {Object} metadata   block.json.
 * @param {Object} attributes Full attribute set.
 * @return {Object} Comment attributes.
 */
export function commentAttributes( metadata, attributes ) {
	const comment = {};
	Object.entries( metadata.attributes || {} ).forEach( ( [ name, schema ] ) => {
		const value = attributes[ name ];
		if ( undefined === value || schema.source || ( 'default' in schema && JSON.stringify( schema.default ) === JSON.stringify( value ) ) ) {
			return;
		}
		comment[ name ] = value;
	} );
	return comment;
}

/**
 * Copy of a value with one path changed.
 *
 * @param {*}        value Value.
 * @param {string[]} path  Path.
 * @param {Function} fn    old => new.
 * @return {*} Changed copy.
 */
function setIn( value, path, fn ) {
	if ( ! path.length ) {
		return fn( value );
	}
	const copy = Array.isArray( value ) ? [ ...value ] : { ...value };
	copy[ path[ 0 ] ] = setIn( copy[ path[ 0 ] ], path.slice( 1 ), fn );
	return copy;
}

/**
 * Paths of every list in a value, parents first.
 *
 * @param {*}      value Value.
 * @param {Array}  path  Path so far.
 * @return {Array[]} Paths.
 */
function listPaths( value, path = [] ) {
	if ( ! value || 'object' !== typeof value ) {
		return [];
	}
	const inner = Object.entries( value ).flatMap( ( [ k, v ] ) => listPaths( v, [ ...path, k ] ) );
	return Array.isArray( value ) ? [ path, ...inner ] : inner;
}

/** Slot tokens, tags and the text between them. */
const split = ( markup ) =>
	markup
		.split( /(\{\{[\w.|]+\}\})/ )
		.flatMap( ( part ) => ( part.startsWith( '{{' ) ? [ part ] : part.split( /(?=<)|(?<=>)/ ) ) )
		.filter( Boolean );

/**
 * Which pieces of the full template a shorter render leaves out.
 *
 * @param {string[]} pieces  Full template.
 * @param {string}   shorter The same markup with a slot emptied or an item removed.
 * @param {boolean}  fromEnd Match from the end: a removed list item is followed by its container's closing tags,
 *                           which must match first.
 * @return {Object|null} { gone: piece indexes, fallback: piece index => text written instead }, or null when the
 *                       shorter markup is not the full one with pieces removed.
 */
function missing( pieces, shorter, fromEnd = false ) {
	const order = ( list ) => ( fromEnd ? list : [ ...list ].reverse() );
	const want = order( pieces );
	const have = order( split( shorter ) );
	const index = ( i ) => ( fromEnd ? i : pieces.length - 1 - i );
	const gone = [];
	const fallback = {};
	let j = have.length - 1;
	for ( let i = pieces.length - 1; i >= 0; i-- ) {
		if ( want[ i ] === have[ j ] ) {
			j--;
			continue;
		}
		gone.push( index( i ) );
		if ( want[ i ].startsWith( '{{' ) && j > 0 && ! have[ j ].startsWith( '{{' ) && want[ i - 1 ] !== have[ j ] && want[ i - 1 ] === have[ j - 1 ] ) {
			fallback[ index( i ) ] = have[ j-- ];
		}
	}
	return -1 === j ? { gone, fallback } : null;
}

/**
 * Build one variant's slot template.
 *
 * @param {string} slug     Block folder.
 * @param {Object} metadata block.json.
 * @param {Object} variant  { description, attributes, content } from ai.json.
 * @return {Object} { description, attributes, markup, slots, lists, fit }.
 */
export function buildVariant( slug, metadata, variant ) {
	const slots = {};
	const paths = [];
	const probed = mapLeaves( variant.content, ( leaf, path ) => {
		const key = path.join( '.' );
		const name = String( path[ path.length - 1 ] );
		const n = paths.length;
		if ( 'number' === typeof leaf ) {
			slots[ key ] = { kind: 'number', sample: leaf };
			paths.push( key );
			return NUM_BASE + n;
		}
		if ( 'string' !== typeof leaf || '' === leaf || FIXED.test( name ) ) {
			return leaf;
		}
		if ( n >= LETTERS.length ) {
			throw new Error( `${ slug }: more than ${ LETTERS.length } slots in one variant` );
		}
		slots[ key ] = /(url|avatar)$/i.test( name ) ? { kind: 'url', default: leaf } : { kind: 'text', sample: leaf };
		paths.push( key );
		return `${ LETTERS[ n ] }wbeslot${ n }${ TAIL }`;
	} );

	const unknown = Object.keys( { ...variant.attributes, ...variant.content } ).filter( ( k ) => ! ( k in metadata.attributes ) );
	if ( unknown.length ) {
		throw new Error( `${ slug }: variant names attributes block.json does not have: ${ unknown.join( ', ' ) }` );
	}

	const topLists = Object.keys( variant.content ).filter( ( key ) => Array.isArray( variant.content[ key ] ) );
	const design = { ...defaults( metadata ), ...variant.attributes };
	const fitted = 1 === topLists.length && FIT.find( ( name ) => design[ name ] > 1 );
	const fit = fitted ? { attribute: fitted, list: topLists[ 0 ], max: design[ fitted ] } : null;
	const full = { ...design, ...( fit && { [ fit.attribute ]: NUM_BASE + FIT_N } ), uniqueId: UID };
	const tails = PROBED.map( ( ctx ) => [ CONTEXTS[ ctx ]( TAIL ), ctx ] ).sort( ( a, b ) => b[ 0 ].length - a[ 0 ].length );
	const tailRe = tails.map( ( [ t ] ) => t.replace( /[\\^$.*+?()[\]{}|]/g, '\\$&' ) ).join( '|' );
	const used = new Set();
	const use = ( n, ctx ) => {
		used.add( paths[ n ] );
		if ( 'raw' === ctx ) {
			slots[ paths[ n ] ].html = true;
		}
		return `{{${ paths[ n ] }|${ ctx }}}`;
	};

	const render = ( content ) => renderSave( slug, { ...full, ...content }, { generatedClass: true } )
		.replace( new RegExp( `[${ LETTERS }]wbeslot(\\d+)(${ tailRe })`, 'g' ), ( m, n, tail ) => use( +n, tails.find( ( [ t ] ) => t === tail )[ 1 ] ) )
		.replace( new RegExp( `[${ LETTERS.toUpperCase() }]`, 'g' ), ( m ) => use( LETTERS.toUpperCase().indexOf( m ), 'initial' ) )
		.replace( new RegExp( `(?<!\\d)${ String( NUM_BASE ).slice( 0, -2 ) }(\\d\\d)(?!\\d)`, 'g' ), ( m, n ) => ( FIT_N === +n ? `{{${ fit.attribute }|num}}` : use( +n, 'num' ) ) );
	let markup = render( probed );

	if ( /wbeslot|[Ѐ-ӿ]/.test( markup ) ) {
		throw new Error( `${ slug }: save() writes a slot in a way the template cannot reproduce: ${ markup.match( /.{0,40}(wbeslot|[Ѐ-ӿ]).{0,40}/ )[ 0 ] }` );
	}
	const unused = paths.filter( ( p ) => ! used.has( p ) );
	if ( unused.length ) {
		throw new Error( `${ slug }: content that save() never prints (move it to attributes): ${ unused.join( ', ' ) }` );
	}
	// Mixing a stored-HTML occurrence with an escaped one cannot round-trip; no block does it today.
	markup.replace( /\{\{([\w.]+)\|(text|attr|json|jsonattr)\}\}/g, ( m, p ) => {
		if ( slots[ p ].html ) {
			throw new Error( `${ slug }: ${ p } is both rich text and plain text in save()` );
		}
		return m;
	} );

	// What disappears with an empty slot or a left-out item.
	const pieces = split( markup );
	const sections = [];
	const fallbacks = {};
	const inList = ( path ) => path.some( ( key ) => /^\d+$/.test( key ) );
	const isItem = ( path ) => /^\d+$/.test( path[ path.length - 1 ] );
	const emptied = ( ...keys ) => render( keys.reduce( ( content, key ) => setIn( content, key.split( '.' ), () => '' ), probed ) );
	const without = ( html, key ) => html.replace( new RegExp( `\\{\\{${ key.replace( /\./g, '\\.' ) }\\|\\w+\\}\\}`, 'g' ), '' );
	const textSlots = Object.keys( slots ).filter( ( key ) => 'text' === slots[ key ].kind );
	textSlots
		.filter( ( key ) => ! isItem( key.split( '.' ) ) )
		.forEach( ( key ) => {
			const shorter = emptied( key );
			if ( shorter === without( markup, key ) ) {
				return; // Only the text itself goes.
			}
			const diff = missing( pieces, shorter );
			if ( ! diff ) {
				throw new Error( `${ slug }: an empty ${ key } changes the markup in a way the template cannot reproduce` );
			}
			Object.assign( fallbacks, diff.fallback );
			const own = diff.gone.filter( ( i ) => ! ( i in diff.fallback ) && ! pieces[ i ].startsWith( `{{${ key }|` ) );
			if ( own.length ) {
				sections.push( { cond: key, gone: diff.gone } );
			}
		} );
	// A wrapper that goes only when two slots are both empty (the hero's button row).
	const single = textSlots.filter( ( key ) => ! inList( key.split( '.' ) ) );
	single.forEach( ( a, n ) =>
		single.slice( n + 1 ).forEach( ( b ) => {
			const known = new Set( sections.filter( ( { cond } ) => cond === a || cond === b ).flatMap( ( { gone } ) => gone ) );
			const diff = known.size && missing( pieces, emptied( a, b ) );
			const gone = diff && diff.gone.filter( ( i ) => ! pieces[ i ].startsWith( '{{' ) );
			if ( gone && gone.some( ( i ) => ! known.has( i ) ) ) {
				sections.push( { cond: `${ a }|${ b }`, gone: diff.gone } );
			}
		} )
	);
	const lists = {};
	listPaths( variant.content ).forEach( ( path ) => {
		const list = path.reduce( ( v, k ) => v[ k ], probed );
		const key = path.join( '.' );
		let later = [];
		lists[ key ] = 0;
		for ( let i = list.length - 1; i >= 0; i-- ) {
			const diff = missing( pieces, render( setIn( probed, path, ( v ) => v.slice( 0, i ) ) ), true );
			if ( ! diff && 0 === i ) {
				lists[ key ] = 1; // An empty list cannot be written; its first item stays.
				break;
			}
			if ( ! diff || Object.keys( diff.fallback ).length ) {
				throw new Error( `${ slug }: leaving out ${ key }.${ i } changes the markup in a way the template cannot reproduce` );
			}
			const gone = diff.gone.filter( ( n ) => ! later.includes( n ) );
			sections.push( { cond: `${ key }.${ i }`, gone } );
			later = diff.gone;
		}
	} );

	const before = pieces.map( () => '' );
	const after = pieces.map( () => '' );
	sections
		.flatMap( ( { cond, gone } ) =>
			gone.filter( ( i ) => ! gone.includes( i - 1 ) ).map( ( from ) => {
				let to = from;
				while ( gone.includes( to + 1 ) ) {
					to++;
				}
				return { cond, from, to };
			} )
		)
		.sort( ( a, b ) => b.to - b.from - ( a.to - a.from ) )
		.forEach( ( { cond, from, to }, n, all ) => {
			if ( all.some( ( o ) => o.from < from && o.to >= from && o.to < to ) ) {
				throw new Error( `${ slug }: overlapping optional markup at ${ cond }` );
			}
			before[ from ] += `{{#${ cond }}}`;
			after[ to ] += '{{/}}';
		} );
	markup = pieces
		.map( ( piece, i ) => before[ i ] + ( i in fallbacks ? piece.replace( '}}', `|${ fallbacks[ i ] }}}` ) : piece ) + after[ i ] )
		.join( '' );

	const tokens = mapLeaves( variant.content, ( leaf, path ) => ( slots[ path.join( '.' ) ] ? `{{${ path.join( '.' ) }}}` : leaf ) );

	return {
		...( variant.title && { title: variant.title } ),
		description: variant.description,
		...( variant.design && { design: variant.design } ),
		...( variant.needs && { needs: variant.needs } ),
		attributes: commentAttributes( metadata, { ...full, ...tokens, ...( fit && { [ fit.attribute ]: `{{${ fit.attribute }}}` } ) } ),
		markup,
		slots,
		...( topLists.length && { lists } ),
		...( fit && { fit } ),
	};
}
