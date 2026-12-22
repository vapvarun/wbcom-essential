/**
 * Turn Swiper's loop off when there are not enough slides to scroll.
 *
 * Swiper 5 loop mode clones the slides, so 1 review at 2 per view shows the
 * same card twice and 3 groups at 3 per view show 9 cards. With loop off and
 * watchOverflow on, Swiper locks a carousel that fits in one view and adds
 * the swiper-*-lock classes that hide its arrows and dots.
 *
 * Also applies reduced motion. Call before `new Swiper`; it changes `config` in place.
 *
 * @param {HTMLElement} swiperEl The .swiper element.
 * @param {Object}      config   Swiper options.
 * @return {Object} The same config.
 */
export default function guardLoop( swiperEl, config ) {
	const count = swiperEl.querySelectorAll( '.swiper-wrapper > .swiper-slide:not(.swiper-slide-duplicate)' ).length;
	const perView = [ config.slidesPerView, ...Object.values( config.breakpoints || {} ).map( ( bp ) => bp && bp.slidesPerView ) ]
		.map( ( n ) => parseFloat( n ) || 1 );

	config.watchOverflow = true;
	// Reduced motion: no autoplay, and instant moves (speed 0 does not wait for transitionend).
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		config.autoplay = false;
		config.speed = 0;
	}
	if ( count <= Math.max( ...perView ) ) {
		config.loop = false;
	}
	keepFocusInView( swiperEl, config );
	return config;
}

/**
 * Slides outside the view must not take keyboard focus, and autoplay stops while focus is inside.
 *
 * Observed rather than driven by Swiper events or options, so it works on the bundled Swiper 5
 * and on Elementor's Swiper 8, which may be registered under the same handle.
 *
 * @param {HTMLElement} swiperEl The .swiper element.
 * @param {Object}      config   Swiper options; `on` is merged, not replaced.
 */
function keepFocusInView( swiperEl, config ) {
	if ( typeof IntersectionObserver !== 'undefined' ) {
		const io = new IntersectionObserver(
			( entries ) => entries.forEach( ( entry ) => {
				entry.target.inert = entry.intersectionRatio < 0.98;
			} ),
			{ root: swiperEl, threshold: [ 0, 0.98 ] }
		);
		const on = config.on || {};
		config.on = Object.assign( {}, on, {
			// Loop clones exist by now, so they are observed too.
			init( ...args ) {
				swiperEl.querySelectorAll( '.swiper-slide' ).forEach( ( slide ) => io.observe( slide ) );
				if ( on.init ) {
					on.init.apply( this, args );
				}
			},
			// fit-carousel rebuilds the instance on resize; a new observer comes with the new config.
			beforeDestroy( ...args ) {
				io.disconnect();
				if ( on.beforeDestroy ) {
					on.beforeDestroy.apply( this, args );
				}
			},
		} );
	}

	if ( swiperEl._wbeFocusPause ) {
		return;
	}
	swiperEl._wbeFocusPause = true;
	// Restart only what focus paused: a visitor's own stop (disableOnInteraction) stays stopped.
	let pausedByFocus = false;
	swiperEl.addEventListener( 'focusin', () => {
		const swiper = swiperEl.swiper;
		if ( swiper && swiper.autoplay && swiper.autoplay.running ) {
			swiper.autoplay.stop();
			pausedByFocus = true;
		}
	} );
	swiperEl.addEventListener( 'focusout', ( event ) => {
		const swiper = swiperEl.swiper;
		if ( ! pausedByFocus || swiperEl.contains( event.relatedTarget ) ) {
			return;
		}
		pausedByFocus = false;
		if ( swiper && swiper.autoplay ) {
			swiper.autoplay.start();
		}
	} );
}
