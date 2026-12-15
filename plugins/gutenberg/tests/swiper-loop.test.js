import guardLoop from '../src/shared/utils/swiper-loop';

function carousel( slides ) {
	const el = document.createElement( 'div' );
	el.innerHTML = '<div class="swiper-wrapper">' + '<div class="swiper-slide"></div>'.repeat( slides ) + '</div>';
	return el;
}

describe( 'guardLoop', () => {
	it( 'turns loop off when every slide fits in one view', () => {
		const config = guardLoop( carousel( 1 ), { loop: true, breakpoints: { 0: { slidesPerView: 1 }, 1024: { slidesPerView: 2 } } } );
		expect( config.loop ).toBe( false );
		expect( config.watchOverflow ).toBe( true );
	} );

	it( 'keeps loop when there are more slides than the widest view', () => {
		const config = guardLoop( carousel( 3 ), { loop: true, breakpoints: { 0: { slidesPerView: 1 }, 1024: { slidesPerView: 2 } } } );
		expect( config.loop ).toBe( true );
	} );

	it( 'reads a flat slidesPerView', () => {
		expect( guardLoop( carousel( 3 ), { loop: true, slidesPerView: 3 } ).loop ).toBe( false );
	} );

	it( 'adds focus handling and keeps an existing init handler', () => {
		const observed = [];
		global.IntersectionObserver = class {
			observe( el ) { observed.push( el ); }
			disconnect() {}
		};
		const userInit = jest.fn();
		const el = carousel( 3 );
		const config = guardLoop( el, { loop: true, slidesPerView: 1, on: { init: userInit } } );
		config.on.init.call( {} );
		expect( userInit ).toHaveBeenCalled();
		expect( observed ).toHaveLength( 3 );
		expect( typeof config.on.beforeDestroy ).toBe( 'function' );
		delete global.IntersectionObserver;
	} );

	it( 'resumes autoplay only when focus paused it', () => {
		const el = carousel( 3 );
		guardLoop( el, { loop: true, slidesPerView: 1 } );
		const autoplay = { running: true, stop: jest.fn( () => { autoplay.running = false; } ), start: jest.fn() };
		el.swiper = { autoplay, params: { autoplay: { enabled: true } } };
		el.dispatchEvent( new FocusEvent( 'focusin' ) );
		el.dispatchEvent( new FocusEvent( 'focusout' ) );
		expect( autoplay.start ).toHaveBeenCalledTimes( 1 );
		// Stopped by the visitor, not by focus: focus leaving must not restart it.
		autoplay.running = false;
		el.dispatchEvent( new FocusEvent( 'focusin' ) );
		el.dispatchEvent( new FocusEvent( 'focusout' ) );
		expect( autoplay.start ).toHaveBeenCalledTimes( 1 );
	} );
} );
