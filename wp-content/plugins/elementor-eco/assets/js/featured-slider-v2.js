(function () {
	function initEcoFeaturedSliderV2(scope) {
		const root = scope || document;
		const selector = '.eco-featured-slider-v2:not([data-eco-featured-slider-v2-ready="yes"])';
		const sliders = Array.from(root.querySelectorAll(selector));

		if (root.matches && root.matches(selector)) {
			sliders.unshift(root);
		}

		sliders.forEach((slider) => {
			slider.dataset.ecoFeaturedSliderV2Ready = 'yes';

			const viewport = slider.querySelector('.eco-featured-slider-v2__viewport');
			const panels = Array.from(slider.querySelectorAll('.eco-featured-slider-v2__panel'));
			const dots = Array.from(slider.querySelectorAll('.eco-featured-slider-v2__dot'));
			const arrows = Array.from(slider.querySelectorAll('.eco-featured-slider-v2__arrow'));
			const autoplay = slider.dataset.autoplay === 'yes';
			const interval = Math.max(1500, parseInt(slider.dataset.interval || '6000', 10) || 6000);

			if (!panels.length) {
				return;
			}

			let activeIndex = Math.max(0, panels.findIndex((panel) => panel.classList.contains('is-active')));
			let timer = null;
			let hovered = false;
			let focused = slider.contains(document.activeElement);
			let gesture = null;
			let suppressClickUntil = 0;

			function goTo(index) {
				if (!Number.isInteger(index) || index < 0 || index >= panels.length) {
					return;
				}

				activeIndex = index;

				panels.forEach((panel, panelIndex) => {
					const active = panelIndex === activeIndex;
					panel.classList.toggle('is-active', active);
					panel.setAttribute('aria-hidden', active ? 'false' : 'true');
					panel.inert = !active;
				});

				dots.forEach((dot, dotIndex) => {
					dot.classList.toggle('is-active', dotIndex === activeIndex);
					dot.setAttribute('aria-current', dotIndex === activeIndex ? 'true' : 'false');
				});
			}

			function step(direction) {
				goTo((activeIndex + direction + panels.length) % panels.length);
			}

			function stop() {
				if (timer !== null) {
					window.clearInterval(timer);
					timer = null;
				}
			}

			function start() {
				stop();

				if (!autoplay || panels.length <= 1 || hovered || focused || gesture || !slider.isConnected) {
					return;
				}

				timer = window.setInterval(() => {
					if (!slider.isConnected) {
						stop();
						return;
					}
					step(1);
				}, interval);
			}

			dots.forEach((dot) => {
				dot.addEventListener('click', () => {
					goTo(parseInt(dot.dataset.index || '0', 10));
					start();
				});
			});

			arrows.forEach((arrow) => {
				arrow.addEventListener('click', () => {
					step(arrow.dataset.direction === 'prev' ? -1 : 1);
					start();
				});
			});

			slider.addEventListener('pointerenter', (event) => {
				if (event.pointerType === 'mouse' || event.pointerType === 'pen') {
					hovered = true;
					stop();
				}
			});
			slider.addEventListener('pointerleave', (event) => {
				if (event.pointerType === 'mouse' || event.pointerType === 'pen') {
					hovered = false;
					start();
				}
			});

			slider.addEventListener('focusin', () => {
				focused = true;
				stop();
			});
			slider.addEventListener('focusout', (event) => {
				focused = slider.contains(event.relatedTarget);
				start();
			});

			// Native touch/pointer swipe; vertical scroll and pinch zoom remain available.
			if (viewport && panels.length > 1) {
				viewport.addEventListener('pointerdown', (event) => {
					suppressClickUntil = 0;
					if (event.pointerType !== 'touch' || !event.isPrimary) {
						// A second finger cancels the swipe (e.g. during pinch zoom).
						gesture = null;
						start();
						return;
					}
					gesture = { id: event.pointerId, x: event.clientX, y: event.clientY };
					stop();
				}, { passive: true });

				viewport.addEventListener('pointerup', (event) => {
					if (!gesture || event.pointerId !== gesture.id) {
						return;
					}
					const dx = event.clientX - gesture.x;
					const dy = event.clientY - gesture.y;
					gesture = null;

					if (Math.abs(dx) >= 50 && Math.abs(dx) > Math.abs(dy) * 1.25) {
						// Do not follow a card or CTA link as a side effect of swiping.
						suppressClickUntil = Date.now() + 500;
						step(dx < 0 ? 1 : -1);
					}
					start();
				}, { passive: true });

				viewport.addEventListener('pointercancel', (event) => {
					if (gesture && event.pointerId === gesture.id) {
						gesture = null;
						start();
					}
				}, { passive: true });

				viewport.addEventListener('click', (event) => {
					if (event.detail !== 0 && Date.now() < suppressClickUntil) {
						event.preventDefault();
						event.stopPropagation();
						suppressClickUntil = 0;
					}
				}, true);
			}

			goTo(activeIndex);
			start();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => initEcoFeaturedSliderV2(document));
	} else {
		initEcoFeaturedSliderV2(document);
	}

	window.ecoFeaturedSliderV2Init = initEcoFeaturedSliderV2;

	if (window.jQuery && window.elementorFrontend) {
		window.jQuery(window).on('elementor/frontend/init', () => {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/eco-featured-slider-v2.default', ($scope) => {
				const node = $scope && $scope[0] ? $scope[0] : document;
				initEcoFeaturedSliderV2(node);
			});
		});
	}
})();
