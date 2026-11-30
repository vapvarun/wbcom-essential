/**
 * Saved-markup snapshots for every static block.
 *
 * A static block's save() output is stored in post content. If it changes without a deprecation, every existing
 * block on every site shows "This block contains unexpected or invalid content" in the editor. These snapshots
 * turn that silent breakage into a failing test: a change to save() must either keep the markup identical or come
 * with a deprecation and a deliberately updated snapshot (npm run test:unit -- -u).
 *
 * save() is rendered by save-harness.js (shared with the AI component catalog test).
 */

import { STATIC_BLOCKS, defaults as blockDefaults, renderSave } from './save-harness';

/**
 * Attribute values from block.json defaults, with a fixed uniqueId so class names are stable.
 *
 * @param {Object} metadata block.json.
 * @return {Object} Attributes.
 */
function defaults( metadata ) {
	return { ...blockDefaults( metadata ), uniqueId: 'snap1234' };
}

describe.each( STATIC_BLOCKS )( 'static block %s', ( slug ) => {
	const metadata = require( `../src/blocks/${ slug }/block.json` );
	const render = ( attributes ) => renderSave( slug, attributes );

	it( 'saves the same markup at its defaults', () => {
		expect( render( defaults( metadata ) ) ).toMatchSnapshot();
	} );

	it( 'saves an owner-picked colour', () => {
		const attributes = defaults( metadata );
		Object.keys( attributes ).forEach( ( name ) => {
			if ( /Color$|Bg$/.test( name ) && '' === attributes[ name ] ) {
				attributes[ name ] = '#123456';
			}
		} );
		expect( render( attributes ) ).toMatchSnapshot();
	} );
} );
