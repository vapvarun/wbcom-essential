/**
 * Hero: heading level and content width change the saved markup only when the owner picks them,
 * so Heroes saved before 4.8.0 (H1, 860px) stay valid without a deprecation.
 */

import { defaults, renderSave } from './save-harness';

const metadata = require( '../src/blocks/hero/block.json' );
const base = { ...defaults( metadata ), uniqueId: 'hero1234' };

it( 'saves an H1 and no width style at the defaults', () => {
	const html = renderSave( 'hero', base );
	expect( html ).toContain( '<h1 class="wbe-hero__heading"' );
	expect( html ).not.toContain( 'max-width' );
} );

it( 'saves the picked heading level and content width', () => {
	const html = renderSave( 'hero', { ...base, headingLevel: 'h2', contentWidth: 1000 } );
	expect( html ).toContain( '<h2 class="wbe-hero__heading"' );
	expect( html ).not.toContain( '<h1' );
	expect( html ).toContain( 'max-width:1000px' );
} );
