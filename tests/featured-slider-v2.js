/**
 * Dependency-free tests for the slider's native JavaScript.
 * Run: node tests/featured-slider-v2.js
 */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const code = fs.readFileSync(path.join(__dirname, '../wp-content/plugins/elementor-eco/assets/js/featured-slider-v2.js'), 'utf8');

function element(dataset = {}, active = false) {
	const handlers = {};
	return {
		dataset,
		active,
		attributes: {},
		handlers,
		inert: false,
		isConnected: true,
		classList: {
			contains(name) { return name === 'is-active' && this.owner.active; },
			toggle(name, value) { this.owner.active = value; },
			owner: null,
		},
		setAttribute(name, value) { this.attributes[name] = value; },
		addEventListener(name, handler) { (handlers[name] ||= []).push(handler); },
		emit(name, properties = {}) {
			const event = {
				detail: 1,
				defaultPrevented: false,
				propagationStopped: false,
				preventDefault() { this.defaultPrevented = true; },
				stopPropagation() { this.propagationStopped = true; },
				...properties,
			};
			for (const fn of handlers[name] || []) fn(event);
			return event;
		},
	};
}

function setup({ count = 3, autoplay = true, arrows = true, dots = true } = {}) {
	const slider = element({ autoplay: autoplay ? 'yes' : '', interval: '7000' });
	const viewport = element();
	const panels = Array.from({ length: count }, (_, i) => {
		const node = element({}, i === 0);
		node.classList.owner = node;
		return node;
	});
	const dotNodes = dots ? Array.from({ length: count }, (_, i) => {
		const node = element({ index: String(i) }, i === 0);
		node.classList.owner = node;
		return node;
	}) : [];
	const arrowNodes = arrows ? [element({ direction: 'prev' }), element({ direction: 'next' })] : [];
	slider.contains = (target) => [slider, viewport, ...panels, ...dotNodes, ...arrowNodes].includes(target);
	slider.querySelector = (selector) => selector.endsWith('__viewport') ? viewport : null;
	slider.querySelectorAll = (selector) => {
		if (selector.endsWith('__panel')) return panels;
		if (selector.endsWith('__dot')) return dotNodes;
		if (selector.endsWith('__arrow')) return arrowNodes;
		return [];
	};

	const document = {
		activeElement: null,
		readyState: 'complete',
		querySelectorAll() { return slider.dataset.ecoFeaturedSliderV2Ready === 'yes' ? [] : [slider]; },
	};
	const timers = new Map();
	let nextId = 0;
	const window = {
		setInterval(fn, ms) { assert.equal(ms, 7000); timers.set(++nextId, fn); return nextId; },
		clearInterval(id) { timers.delete(id); },
	};

	vm.runInNewContext(code, { document, window, Date });
	const current = () => panels.findIndex((panel) => panel.active);
	const active = (index) => {
		assert.equal(current(), index);
		assert.equal(panels.filter((panel) => panel.active).length, 1);
		panels.forEach((panel, i) => {
			assert.equal(panel.attributes['aria-hidden'], i === index ? 'false' : 'true');
			assert.equal(panel.inert, i !== index);
		});
		dotNodes.forEach((dot, i) => {
			assert.equal(dot.attributes['aria-current'], i === index ? 'true' : 'false');
			assert.equal(dot.active, i === index);
		});
	};
	const touch = (name, x, y, extra = {}) => viewport.emit(name, {
		pointerType: 'touch', isPrimary: true, pointerId: 1, clientX: x, clientY: y, ...extra,
	});
	const tick = () => {
		assert.equal(timers.size, 1);
		[...timers.values()][0]();
	};
	return { slider, viewport, panels, dots: dotNodes, arrows: arrowNodes, timers, window, document, active, touch, tick };
}

let checks = 0;
function test(name, fn) {
	fn();
	checks++;
	console.log('PASS: ' + name);
}

test('Arrows wrap both directions and synchronize dots and panels', () => {
	const s = setup({ autoplay: false });
	s.active(0);
	s.arrows[0].emit('click');
	s.active(2);
	s.arrows[1].emit('click');
	s.active(0);
	s.arrows[1].emit('click');
	s.active(1);
	s.dots[2].emit('click');
	s.active(2);
	assert.equal(s.timers.size, 0);
});

test('Manual dots work even without arrows or autoplay', () => {
	const s = setup({ autoplay: false, arrows: false });
	s.dots[2].emit('click');
	s.active(2);
	assert.equal(s.timers.size, 0);
});

test('Arrow-only slideshow is navigable without dots', () => {
	const s = setup({ autoplay: false, dots: false });
	s.arrows[1].emit('click');
	s.active(1);
});

test('Autoplay works without manual navigation and wraps', () => {
	const s = setup({ arrows: false, dots: false });
	s.active(0);
	s.tick();
	s.active(1);
	s.tick();
	s.active(2);
	s.tick();
	s.active(0);
});

test('Hover and focus independently pause autoplay; navigation respects both', () => {
	const s = setup();
	s.slider.emit('pointerenter', { pointerType: 'mouse' });
	assert.equal(s.timers.size, 0);
	s.slider.emit('focusin');
	s.arrows[1].emit('click');
	s.active(1);
	assert.equal(s.timers.size, 0);
	s.slider.emit('pointerleave', { pointerType: 'mouse' });
	assert.equal(s.timers.size, 0);
	s.slider.emit('focusout', { relatedTarget: s.dots[0] });
	assert.equal(s.timers.size, 0);
	s.slider.emit('focusout', { relatedTarget: null });
	s.tick();
	s.active(2);
});

test('Horizontal left/right touch swipes change slides and wrap', () => {
	const s = setup({ autoplay: false });
	s.touch('pointerdown', 200, 40);
	s.touch('pointerup', 80, 45);
	s.active(1);
	s.touch('pointerdown', 80, 50);
	s.touch('pointerup', 200, 45);
	s.active(0);
	s.touch('pointerdown', 80, 50);
	s.touch('pointerup', 200, 45);
	s.active(2);
});

test('Vertical, diagonal and short gestures leave the slide unchanged', () => {
	const s = setup({ autoplay: false });
	for (const to of [[75, 210], [10, 115], [80, 20]]) {
		s.touch('pointerdown', 100, 20);
		s.touch('pointerup', ...to);
		s.active(0);
	}
});

test('Swipe-generated click is suppressed; new tap and keyboard click are allowed', () => {
	const s = setup({ autoplay: false });
	s.touch('pointerdown', 200, 20);
	s.touch('pointerup', 70, 25);
	const unwanted = s.viewport.emit('click');
	assert.equal(unwanted.defaultPrevented, true);
	assert.equal(unwanted.propagationStopped, true);
	s.touch('pointerdown', 100, 20);
	s.touch('pointerup', 101, 20);
	assert.equal(s.viewport.emit('click').defaultPrevented, false);
	s.touch('pointerdown', 200, 20);
	s.touch('pointerup', 60, 20);
	assert.equal(s.viewport.emit('click', { detail: 0 }).defaultPrevented, false);
});

test('Touch gestures pause autoplay; pointer cancellation resumes it', () => {
	const s = setup();
	s.touch('pointerdown', 200, 20);
	assert.equal(s.timers.size, 0);
	s.touch('pointercancel', 100, 20);
	s.active(0);
	assert.equal(s.timers.size, 1);
});

test('Second touch cancels swipe; mouse drag is not treated as touch', () => {
	const s = setup({ autoplay: false });
	s.touch('pointerdown', 200, 20);
	s.touch('pointerdown', 100, 20, { isPrimary: false, pointerId: 2 });
	s.touch('pointerup', 10, 20);
	s.active(0);
	s.touch('pointerdown', 200, 20, { pointerType: 'mouse' });
	s.touch('pointerup', 10, 20, { pointerType: 'mouse' });
	s.active(0);
});

test('Single slide starts no timer or swipe listeners', () => {
	const s = setup({ count: 1, arrows: false, dots: false });
	s.active(0);
	assert.equal(s.timers.size, 0);
	assert.equal(s.viewport.handlers.pointerdown, undefined);
});

test('Reinitialization does not duplicate event listeners or timers', () => {
	const s = setup();
	s.window.ecoFeaturedSliderV2Init(s.document);
	assert.equal(s.arrows[1].handlers.click.length, 1);
	assert.equal(s.timers.size, 1);
	s.arrows[1].emit('click');
	s.active(1);
	assert.equal(s.timers.size, 1);
});

test('Detached Elementor widget stops its autoplay timer', () => {
	const s = setup();
	s.slider.isConnected = false;
	s.tick();
	assert.equal(s.timers.size, 0);
});

console.log('Success: ' + checks + ' featured slider JavaScript regressions passed.');
