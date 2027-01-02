/**
 * A server without PHP's mbstring extension never gets half a letter: the database refuses to save it.
 */
const { execFileSync } = require( 'child_process' );
const path = require( 'path' );

const run = ( ...flags ) => JSON.parse( execFileSync( 'php', [ '-n', ...flags, path.join( __dirname, 'no-mbstring.php' ) ] ) );
const CUTS = [ 'a', 'a', 'aé', 'aé', 'aé', 'aé日', 'aé日', 'aé日', 'aé日', 'aé日😀', 'aé日😀' ];

test( 'letters stay whole without mbstring', () => {
	const out = run( '-d', 'disable_functions=mb_strtoupper,mb_strcut,mb_substr' );
	expect( out.mbstring ).toBe( false );
	expect( out.initials ).toEqual( [ 'É', '日', 'A', 'É', 'Ω' ] );
	expect( out.cuts ).toEqual( CUTS );
} );

test( 'and with whatever this PHP has', () => {
	const out = run();
	expect( out.initials ).toEqual( [ 'É', '日', 'A', 'É', 'Ω' ] );
	expect( out.cuts ).toEqual( CUTS );
	if ( out.mbstring ) {
		// Japanese has no spaces: cut by width, not by a word count that sees one word.
		expect( out.trim ).toEqual( [ 'one two', '日'.repeat( 19 ) + '…' ] );
	}
} );
