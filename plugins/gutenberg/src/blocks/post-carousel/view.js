/**
 * Post Carousel Block - Frontend Script
 *
 * Initializes Swiper for carousel and slider display modes.
 *
 * @package wbcom-essential
 */

import { __ } from '@wordpress/i18n';
import swiperA11y from '../../shared/utils/swiper-a11y';
import guardLoop from '../../shared/utils/swiper-loop';
import initFitCarousel from '../../shared/utils/fit-carousel';

( function () {
	'use strict';

	/**
	 * Initialize all post carousels.
	 */
	function initPostCarousels() {
		const blocks = document.querySelectorAll(
			'.wbe-post-carousel--carousel .swiper, .wbe-post-carousel--slider .swiper'
		);

		if ( ! blocks.length ) {
			return;
		}

		if ( typeof Swiper === 'undefined' ) {
			return;
		}

		blocks.forEach( ( el ) => {
			if ( el._swiperInstance ) {
				return;
			}

			const autoplayEnabled = el.dataset.autoplay === 'true';
			const delay            = parseInt( el.dataset.delay, 10 ) || 5000;
			const loop             = el.dataset.loop !== 'false';
			const slides           = parseInt( el.dataset.slides, 10 ) || 3;
			const mode             = el.dataset.mode || 'carousel';
			const isSlider         = mode === 'slider';

			const swiperConfig = {
				loop,
				autoplay: autoplayEnabled
					? { delay, disableOnInteraction: false, pauseOnMouseEnter: true }
					: false,
				pagination: {
					el: el.querySelector( '.swiper-pagination' ),
					clickable: true,
				},
				navigation: {
					prevEl: el.parentElement.querySelector( '.swiper-button-prev' ),
					nextEl: el.parentElement.querySelector( '.swiper-button-next' ),
				},
				grabCursor: true,
				a11y: swiperA11y(
					__( 'Previous post', 'wbcom-essential' ),
					__( 'Next post', 'wbcom-essential' )
				),
			};

			if ( ! isSlider ) {
				// Responsive carousel: the owner's count per screen size is the maximum, and the
				// container decides how many cards of at least 160px fit (Columns, sidebars).
				swiperConfig.breakpoints = {
					0: { slidesPerView: parseInt( el.dataset.slidesMobile, 10 ) || 1, spaceBetween: 16 },
					640: { slidesPerView: parseInt( el.dataset.slidesTablet, 10 ) || Math.min( slides, 2 ), spaceBetween: 20 },
					1024: { slidesPerView: slides, spaceBetween: 28 },
				};
				initFitCarousel( el, swiperConfig, 160, true );
				return;
			}

			// Full-width 1-at-a-time slider.
			swiperConfig.slidesPerView = 1;
			swiperConfig.spaceBetween = 0;
			swiperConfig.effect = 'slide';

			// Respect prefers-reduced-motion.
			if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				swiperConfig.autoplay = false;
				swiperConfig.speed = 0;
			}

			const instance = new Swiper( el, guardLoop( el, swiperConfig ) );
			el._swiperInstance = instance;
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initPostCarousels );
	} else {
		initPostCarousels();
	}
} )();
