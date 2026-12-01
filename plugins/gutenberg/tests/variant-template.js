/**
 * Slot templates for the static blocks' named variants (the "variants" of includes/ai/component-index.json).
 *
 * A variant in a block's ai.json is { description, attributes, content }: `attributes` are fixed design settings,
 * and every non-empty string or number leaf under `content` is a slot an AI agent may fill (colours and avatars stay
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
 *
 * fillVariant() is the reference the PHP compose (includes/abilities.php) mirrors; the equivalence test proves a
 * filled template is byte for byte what save() writes for the same attributes.
 */

import { renderSave, defaults } from './save-harness';

/** Stands in for the block's uniqueId in the template; compose swaps in a fresh 8-character id. */
export const UID = 'wbeuid00';

// Probe: a per-slot Cyrillic letter (so a derived first letter can be traced back), a marker, then a tail whose
// escaped form names the context.
const TAIL = 'q"<>';
const LETTERS = 'абвгдежзийклмнопрстуфхцчшщъыьэюя';
const NUM_BASE = 73100000;
// Content leaves that are design values, never text.
const FIXED = /(color|bg|avatar)$/i;

const escAmp = ( v ) => v.replace( /&(?!([a-z0-9]+|#[0-9]+|#x[a-f0-9]+);)/gi, '&amp;' );
export const escText = ( v ) => escAmp( v ).replace( /</g, '&lt;' );
const escAttr = ( v ) => escAmp( v ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
const rawJson = ( v ) => JSON.stringify( v ).slice( 1, -1 );
// In a script element (FAQ schema) save() also escapes <, > and & so the text cannot close the script.
const json = ( v ) => rawJson( v ).replace( /</g, '\\u003C' ).replace( />/g, '\\u003E' ).replace( /&/g, '\\u0026' );

export const CONTEXTS = {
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
 * Build one variant's slot template.
 *
 * @param {string} slug     Block folder.
 * @param {Object} metadata block.json.
 * @param {Object} variant  { description, attributes, content } from ai.json.
 * @return {Object} { description, attributes, markup, slots }.
 */
export function buildVariant( slug, metadata, variant ) {
	const slots = {};
	const paths = [];
	const probed = mapLeaves( variant.content, ( leaf, path ) => {
		const key = path.join( '.' );
		const name = String( path[ path.length - 1 ] );
		const n = paths.length;
		if ( 'number' === typeof leaf ) {
			slots[ key ] = { kind: 'number', default: leaf };
			paths.push( key );
			return NUM_BASE + n;
		}
		if ( 'string' !== typeof leaf || '' === leaf || FIXED.test( name ) ) {
			return leaf;
		}
		if ( n >= LETTERS.length ) {
			throw new Error( `${ slug }: more than ${ LETTERS.length } slots in one variant` );
		}
		slots[ key ] = { kind: /url$/i.test( name ) ? 'url' : 'text', default: leaf };
		paths.push( key );
		return `${ LETTERS[ n ] }wbeslot${ n }${ TAIL }`;
	} );

	const unknown = Object.keys( { ...variant.attributes, ...variant.content } ).filter( ( k ) => ! ( k in metadata.attributes ) );
	if ( unknown.length ) {
		throw new Error( `${ slug }: variant names attributes block.json does not have: ${ unknown.join( ', ' ) }` );
	}

	const full = { ...defaults( metadata ), ...variant.attributes, ...probed, uniqueId: UID };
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

	const markup = renderSave( slug, full, { generatedClass: true } )
		.replace( new RegExp( `[${ LETTERS }]wbeslot(\\d+)(${ tailRe })`, 'g' ), ( m, n, tail ) => use( +n, tails.find( ( [ t ] ) => t === tail )[ 1 ] ) )
		.replace( new RegExp( `[${ LETTERS.toUpperCase() }]`, 'g' ), ( m ) => use( LETTERS.toUpperCase().indexOf( m ), 'initial' ) )
		.replace( new RegExp( `(?<!\\d)${ String( NUM_BASE ).slice( 0, -2 ) }(\\d\\d)(?!\\d)`, 'g' ), ( m, n ) => use( +n, 'num' ) );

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

	const tokens = mapLeaves( variant.content, ( leaf, path ) => ( slots[ path.join( '.' ) ] ? `{{${ path.join( '.' ) }}}` : leaf ) );

	return {
		description: variant.description,
		attributes: commentAttributes( metadata, { ...defaults( metadata ), ...variant.attributes, ...tokens, uniqueId: UID } ),
		markup,
		slots,
	};
}

/**
 * Fill a variant template with plain values (the reference for includes/abilities.php).
 *
 * @param {Object} variant Built variant.
 * @param {Object} values  Slot path => value; a missing or empty value keeps the slot's default.
 * @param {string} uid     Fresh uniqueId.
 * @return {Object} { attributes, markup }.
 */
export function fillVariant( variant, values, uid ) {
	const stored = {};
	Object.entries( variant.slots ).forEach( ( [ path, slot ] ) => {
		const value = undefined === values[ path ] || '' === values[ path ] ? slot.default : values[ path ];
		stored[ path ] = slot.html ? escText( String( value ) ) : value;
	} );
	const attributes = mapLeaves( variant.attributes, ( leaf ) => {
		if ( 'string' !== typeof leaf ) {
			return leaf;
		}
		const token = leaf.match( /^\{\{([\w.]+)\}\}$/ );
		return token && token[ 1 ] in stored ? stored[ token[ 1 ] ] : leaf.split( UID ).join( uid );
	} );
	const markup = variant.markup
		.split( UID )
		.join( uid )
		.replace( /\{\{([\w.]+)\|(\w+)\}\}/g, ( m, path, ctx ) => CONTEXTS[ ctx ]( stored[ path ] ) );
	return { attributes, markup };
}
