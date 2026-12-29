/**
 * An empty field prints nothing on the live page: new items start empty, and what is left empty is hidden or removed.
 */

import fs from 'fs';
import path from 'path';
import { execFileSync } from 'child_process';
import { SRC, BLOCKS } from './save-harness';

const REGISTRAR = path.join( __dirname, '../BlockRegistrar.php' );
const source = ( block, file ) => fs.readFileSync( path.join( SRC, block, file ), 'utf8' );

/**
 * Run BlockRegistrar::drop_empty_items() on some markup.
 *
 * @param {string} html Rendered block HTML.
 * @return {string} What the page gets.
 */
const dropEmptyItems = ( html ) =>
	execFileSync(
		'php',
		[
			'-n',
			'-r',
			"define( 'ABSPATH', '/' ); function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); } require $argv[1];" +
				" echo ( new ReflectionClass( 'WBCOM_ESSENTIAL\\Gutenberg\\BlockRegistrar' ) )->newInstanceWithoutConstructor()->drop_empty_items( stream_get_contents( STDIN ) );",
			REGISTRAR,
		],
		{ input: html, encoding: 'utf8' }
	);

const adders = BLOCKS.filter( ( block ) => fs.existsSync( path.join( SRC, block, 'edit.js' ) ) ).flatMap( ( block ) =>
	[ ...source( block, 'edit.js' ).matchAll( /\n\tconst (add[A-Z]\w*) = [\s\S]*?\n\t};/g ) ].map( ( [ code, name ] ) => [ block, name, code ] )
);

test( 'the scan sees the Add buttons', () => {
	expect( adders.length ).toBeGreaterThanOrEqual( 10 );
} );

test.each( adders )( '%s: %s adds an empty item, not sample text', ( block, name, code ) => {
	expect( code ).not.toContain( '__(' );
	expect( code ).not.toMatch( /\b(number|percentage|date|icon|price): (?!'')/ );
} );

test( 'a pricing feature without text loses its check mark, the others stay', () => {
	const li = ( text ) => `<li class="wbe-pricing-cards__feature" style="color:red"><span class="wbe-pricing-cards__feature-check" aria-hidden="true">✓</span>${ text }</li>`;
	expect( dropEmptyItems( `<ul>${ li( 'One seat' ) }${ li( '' ) }</ul>` ) ).toBe( `<ul>${ li( 'One seat' ) }</ul>` );
} );

test( 'an unanswered question is not sent to search engines', () => {
	const script = ( items ) =>
		`<script type="application/ld+json">${ JSON.stringify( {
			'@type': 'FAQPage',
			mainEntity: items.map( ( [ name, text ] ) => ( { '@type': 'Question', name, acceptedAnswer: { '@type': 'Answer', text } } ) ),
		} ) }</script>`;
	expect( dropEmptyItems( script( [ [ 'Where?', 'Here / "now" é' ], [ '', '' ] ] ) ) ).toBe( script( [ [ 'Where?', 'Here / "now" é' ] ] ) );
	expect( dropEmptyItems( script( [ [ '', '' ] ] ) ) ).toBe( '' );
} );

test( 'the headline ticker stays on one line with reduced motion', () => {
	const css = source( 'posts-ticker', 'style.css' );
	expect( css ).toContain( '.wbe-posts-ticker--static' );
	expect( css ).not.toMatch( /flex-wrap:\s*wrap/ );
} );
