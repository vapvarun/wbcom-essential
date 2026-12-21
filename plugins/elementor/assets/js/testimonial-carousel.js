(function($) {
	"use strict";

	var wbcom_testimonialCarousel = function($scope) {
		$scope.find('.wbcom-testimonials-carousel').each(function() {
			var $container = $(this);
			var elementSettings = $container.data('settings');

			if (!elementSettings) {
				return;
			}

			var slidesToShow = +elementSettings.slides_to_show || 3,
				elementorBreakpoints = elementorFrontend.config.responsive.activeBreakpoints;

			var swiperOptions = {
				slidesPerView: slidesToShow,
				slidesPerGroup: 1,
				loop: elementSettings.infinite === 'yes',
				speed: elementSettings.speed || 300,
				autoplay: elementSettings.autoplay === 'yes' ? {
					delay: elementSettings.autoplay_speed || 5000,
					disableOnInteraction: false
				} : false,
				spaceBetween: 20,
				breakpoints: {
					0: {
						slidesPerView: 1,
						slidesPerGroup: 1
					},
					[elementorBreakpoints.mobile.value]: {
						slidesPerView: Math.min(slidesToShow, 2),
						slidesPerGroup: 1
					},
					[elementorBreakpoints.tablet.value]: {
						slidesPerView: slidesToShow,
						slidesPerGroup: 1
					}
				}
			};

			// Single slide: enable fade effect
			if (slidesToShow === 1) {
				swiperOptions.effect = 'fade';
				swiperOptions.fadeEffect = { crossFade: true };
			}

			// Navigation Arrows
			if (elementSettings.navigation === 'arrows' || elementSettings.navigation === 'both') {
				swiperOptions.navigation = {
					prevEl: $container.find('.elementor-swiper-button-prev').get(0),
					nextEl: $container.find('.elementor-swiper-button-next').get(0)
				};
			}

			// Dots Pagination
			if (elementSettings.navigation === 'dots' || elementSettings.navigation === 'both') {
				swiperOptions.pagination = {
					el: $container.find('.swiper-pagination').get(0),
					type: 'bullets',
					clickable: true
				};
			}

			// Reduced motion: no autoplay, and each move is instant (speed 0 does not wait for transitionend).
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				swiperOptions.speed = 0;
				swiperOptions.autoplay = false;
			}
			var swiperInstance = new Swiper($container.get(0), swiperOptions);

			// Pause on Hover
			if (elementSettings.autoplay === 'yes' && swiperOptions.autoplay) {
				$container.on('mouseenter', function() {
					if (swiperInstance.autoplay) {
						swiperInstance.autoplay.stop();
					}
				}).on('mouseleave', function() {
					if (swiperInstance.autoplay) {
						swiperInstance.autoplay.start();
					}
				});
			}

			// Show container after init (always reveal, even if Swiper init above failed silently).
			setTimeout(function() {
				$container.css('opacity', '1');
			}, 500);
		});
	};

	$(window).on('elementor/frontend/init', function() {
		elementorFrontend.hooks.addAction('frontend/element_ready/wbcom-testimonial-carousel.default', wbcom_testimonialCarousel);
	});

})(jQuery);
