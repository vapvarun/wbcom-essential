/**
 * Palette picks are stored as preset variables, custom picks as the colour itself.
 */

import { toStoredColor, toShownColor } from '../src/shared/components/ThemeColorPalette';

jest.mock( '@wordpress/block-editor', () => ( {} ), { virtual: true } );
jest.mock( '@wordpress/components', () => ( {} ), { virtual: true } );

const origins = [ { name: 'Theme', colors: [ { slug: 'primary', color: '#1D76DA' }, { slug: 'accent', color: '#1d76da' } ] } ];

it( 'stores a swatch by its slug, even when two swatches share a colour', () => {
	expect( toStoredColor( '#1d76da', 1, 'accent', origins ) ).toBe( 'var(--wp--preset--color--accent)' );
} );

it( 'finds the swatch by colour on WordPress versions that pass no slug', () => {
	expect( toStoredColor( '#1d76da', 0, undefined, origins ) ).toBe( 'var(--wp--preset--color--primary)' );
} );

it( 'keeps a custom pick as hex, even when it equals a swatch', () => {
	expect( toStoredColor( '#1d76da', undefined, undefined, origins ) ).toBe( '#1d76da' );
	expect( toStoredColor( '#123456', undefined, undefined, origins ) ).toBe( '#123456' );
} );

it( 'stores nothing when cleared', () => {
	expect( toStoredColor( undefined, undefined, undefined, origins ) ).toBe( '' );
} );

it( 'shows a stored variable as its swatch colour and leaves hex alone', () => {
	expect( toShownColor( 'var(--wp--preset--color--accent)', origins ) ).toBe( '#1d76da' );
	expect( toShownColor( '#abcdef', origins ) ).toBe( '#abcdef' );
	expect( toShownColor( 'var(--wp--preset--color--gone)', origins ) ).toBe( 'var(--wp--preset--color--gone)' );
} );
