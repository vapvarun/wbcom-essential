(function($) {
	"use strict";

	var wbcom_teamCarousel = function($scope) {
		var $container = $scope.find('.wbcom-team-carousel');

		$container.each(function() {
			var $this = $(this);
			// Pagination lives outside the swiper root (.wbcom-team-carousel-outer)
			// so its clipping never hides the dots; look it up as a sibling.
			var $outer = $this.closest('.wbcom-team-carousel-outer');
			var elementSettings = $this.data('settings');

			if (!elementSettings) {
				return;
			}

			var slidesToShow = +elementSettings.slides_to_show || 3,
				isSingleSlide = (slidesToShow === 1),
				elementorBreakpoints = elementorFrontend.config.responsive.activeBreakpoints;

			// Swiper (v5) loop mode clones slides to fake infinite scrolling.
			// With fewer than 2x slidesPerView real slides those clones
			// desync the pagination bullets from the real slide count, so
			// fall back to non-loop rather than ship broken pagination.
			var totalSlides = $this.find('.swiper-slide').length;
			var canLoop = totalSlides >= slidesToShow * 2;
			var useLoop = elementSettings.infinite === 'yes' && canLoop;

			var swiperOptions = {
				slidesPerView: slidesToShow,
				slidesPerGroup: 1,
				loop: useLoop,
				speed: elementSettings.speed || 300,
				// Centering the active slide (the scale-up "pop" effect in
				// team-carousel.css) only works cleanly in loop mode. Without
				// wraparound neighbors, Swiper can't scroll far enough to
				// center the first/last ~half of slidesPerView slides, so it
				// clamps those positions — collapsing 2 pagination bullets at
				// each end onto their neighbor and making them unclickable.
				// Only centered when looped; non-loop keeps the classic
				// left-aligned active slide, where every bullet still maps
				// 1:1 to a real slide.
				centeredSlides: useLoop,
				centeredSlidesBounds: useLoop,
				autoplay: elementSettings.autoplay === 'yes' ? {
					delay: elementSettings.autoplay_speed || 5000,
					disableOnInteraction: false
				} : false,
				spaceBetween: 20,
				// team-carousel.css reveals each card via .swiper-slide-active/
				// -visible (opacity 0 -> 1). Swiper only assigns the -visible
				// class when watchSlidesVisibility is on (watchSlidesProgress
				// alone unlocks the layout/progress math but NOT the class
				// itself) — without it, every slide but the single "active"
				// one stays stuck at opacity: 0 in a multi-column layout.
				watchSlidesVisibility: true,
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
			if (isSingleSlide) {
				swiperOptions.effect = 'fade';
				swiperOptions.fadeEffect = { crossFade: true };
				$this.addClass('noanim');
			}

			// Navigation Arrows
			if (elementSettings.navigation === 'arrows' || elementSettings.navigation === 'both') {
				swiperOptions.navigation = {
					prevEl: $this.find('.elementor-swiper-button-prev').get(0),
					nextEl: $this.find('.elementor-swiper-button-next').get(0)
				};
			}

			// Dots Pagination
			if (elementSettings.navigation === 'dots' || elementSettings.navigation === 'both') {
				swiperOptions.pagination = {
					el: $outer.find('.swiper-pagination').get(0),
					type: 'bullets',
					clickable: true
				};
			}

			// Reduced motion: no autoplay, and each move is instant (speed 0 does not wait for transitionend).
			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				swiperOptions.speed = 0;
				swiperOptions.autoplay = false;
			}
			var swiperInstance = new Swiper($this.get(0), swiperOptions);

			// Pause on Hover
			if (elementSettings.autoplay === 'yes' && swiperOptions.autoplay) {
				$this.on('mouseenter', function() {
					if (swiperInstance.autoplay) {
						swiperInstance.autoplay.stop();
					}
				}).on('mouseleave', function() {
					if (swiperInstance.autoplay) {
						swiperInstance.autoplay.start();
					}
				});
			}

			// Featherlight gallery init
			$this.find('.wbcom-team-member > a.has-lightbox').featherlightGallery({
				gallery: {
					fadeIn: 300,
					fadeOut: 300
				},
				previousIcon: '<i class="fas fa-arrow-left"></i>',
				nextIcon: '<i class="fas fa-arrow-right"></i>',
				closeIcon: '<i class="fas fa-times"></i>',
				openSpeed: 300,
				closeSpeed: 300
			});

			// Hover animations for team overlay
			$this.find('.wbcom-team-overlay').hover(
				function() {
					var $overlay = $(this);
					var $title = $overlay.find('.wbcom-team-title.animated');
					var $subtitle = $overlay.find('.wbcom-team-subtitle.animated');

					$title.removeClass('wbcom-hide');
					$subtitle.removeClass('wbcom-hide');

					$title.removeClass($title.data('exit')).addClass($title.data('animation'));
					$subtitle.removeClass($subtitle.data('exit')).addClass($subtitle.data('animation'));
				},
				function() {
					var $overlay = $(this);
					var $title = $overlay.find('.wbcom-team-title.animated');
					var $subtitle = $overlay.find('.wbcom-team-subtitle.animated');

					$title.removeClass($title.data('animation')).addClass($title.data('exit'));
					$subtitle.removeClass($subtitle.data('animation')).addClass($subtitle.data('exit'));
				}
			);

			// Show carousel after init
			setTimeout(function() {
				$this.css('opacity', '1');
			}, 500);
		});
	};

	$(window).on('elementor/frontend/init', function() {
		elementorFrontend.hooks.addAction('frontend/element_ready/wbcom-team-carousel.default', wbcom_teamCarousel);
	});

})(jQuery);
