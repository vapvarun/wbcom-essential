/**
 * Blocks saved before a save() or default change still validate, and keep their look.
 *
 * fixtures/saved-before-4.8.0.json holds markup as earlier releases saved it (from the save snapshots before the
 * change) with the attributes its block comment carries; saved-before-theme-colors.json comes from the tagged 4.8.1,
 * before Hero, FAQ and Progress Bar followed the theme. Like the editor, each case first tries the current
 * block type and then each deprecation, every one with its own attribute defaults; one must reproduce the saved
 * markup exactly. When a deprecation matches, its migrate() must give attributes the current save() turns back
 * into the same markup, so the upgraded block looks the same.
 */

import { createElement, renderToString } from '@wordpress/element';
import { defaults, renderSave } from './save-harness';

const FIXTURES = { ...require( './fixtures/saved-before-4.8.0.json' ), ...require( './fixtures/saved-before-theme-colors.json' ) };

/**
 * The block's registered settings (index.js), read without the editor.
 *
 * @param {string} slug Block folder.
 * @return {Object} Settings passed to registerBlockType.
 */
function settingsOf( slug ) {
	let settings;
	jest.isolateModules( () => {
		jest.doMock( '@wordpress/blocks', () => ( { registerBlockType: ( name, s ) => ( settings = s ) } ), { virtual: true } );
		jest.doMock( `../src/blocks/${ slug }/edit`, () => () => null );
		jest.doMock( `../src/blocks/${ slug }/style.css`, () => ( {} ) );
		jest.doMock( `../src/blocks/${ slug }/editor.css`, () => ( {} ) );
		require( `../src/blocks/${ slug }/index.js` );
	} );
	return settings;
}

describe.each( Object.entries( FIXTURES ) )( 'saved %s', ( key, { attrs, html } ) => {
	const slug = key.split( ' | ' )[ 0 ];
	const metadata = require( `../src/blocks/${ slug }/block.json` );

	it( 'validates now or through a deprecation, and migrates to the same markup', () => {
		const current = { ...defaults( metadata ), ...attrs };
		if ( renderSave( slug, current ) === html ) {
			return;
		}
		const match = ( settingsOf( slug ).deprecated || [] ).find(
			( d ) => renderToString( createElement( d.save, { attributes: { ...defaults( d ), ...attrs } } ) ) === html
		);
		expect( match ).toBeDefined();
		const old = { ...defaults( match ), ...attrs };
		const migrated = match.migrate ? match.migrate( old ) : old;
		expect( renderSave( slug, { ...defaults( metadata ), ...migrated } ) ).toBe( html );
	} );
} );
