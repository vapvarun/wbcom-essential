/**
 * FAQ Accordion: a question or answer containing </script> must not end the FAQPage script early,
 * and content saved before 4.7.4 (unescaped script body) must still validate through the deprecation.
 */

import { createElement, renderToString } from '@wordpress/element';
import { renderSave, defaults } from './save-harness';
import { saveUnescaped } from '../src/blocks/faq-accordion/save';

const metadata = require( '../src/blocks/faq-accordion/block.json' );

const attributes = {
	...defaults( metadata ),
	uniqueId: 'faq12345',
	enableSchema: true,
	faqs: [ { question: 'Use </script> carefully & check > this', answer: 'Answer with </script> & more > less' } ],
};

const scriptBody = ( html ) => html.match( /<script type="application\/ld\+json">([\s\S]*)<\/script>/ )[ 1 ];

describe( 'faq-accordion schema', () => {
	it( 'escapes <, > and & in the script body and still parses to the same text', () => {
		const body = scriptBody( renderSave( 'faq-accordion', attributes ) );
		expect( body ).not.toMatch( /[<>&]/ );
		const schema = JSON.parse( body );
		expect( schema[ '@type' ] ).toBe( 'FAQPage' );
		expect( schema.mainEntity[ 0 ].name ).toBe( attributes.faqs[ 0 ].question );
		expect( schema.mainEntity[ 0 ].acceptedAnswer.text ).toBe( attributes.faqs[ 0 ].answer );
	} );

	it( 'keeps the pre-4.7.4 markup reproducible for the deprecation', () => {
		const old = renderToString( createElement( saveUnescaped, { attributes } ) );
		expect( old ).toContain( '"name":"Use </script> carefully & check > this"' );
		const outputs = deprecatedSaves().map( ( save ) => renderToString( createElement( save, { attributes } ) ) );
		expect( outputs ).toContain( old );
	} );
} );

/**
 * The save functions the block registers as deprecations (index.js), read without the editor.
 *
 * @return {Array<Function>} Deprecated save functions.
 */
function deprecatedSaves() {
	let settings;
	jest.isolateModules( () => {
		jest.doMock( '@wordpress/blocks', () => ( { registerBlockType: ( name, s ) => ( settings = s ) } ), { virtual: true } );
		jest.doMock( '../src/blocks/faq-accordion/edit', () => () => null );
		jest.doMock( '../src/blocks/faq-accordion/style.css', () => ( {} ) );
		jest.doMock( '../src/blocks/faq-accordion/editor.css', () => ( {} ) );
		require( '../src/blocks/faq-accordion/index.js' );
	} );
	return settings.deprecated.map( ( d ) => d.save );
}
