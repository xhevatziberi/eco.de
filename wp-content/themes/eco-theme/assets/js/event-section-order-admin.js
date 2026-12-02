(function () {
	'use strict';

	const config = window.ecoEventSectionOrder;
	if (!config || !Array.isArray(config.defaultOrder)) return;

	const selector = '.acf-field[data-name="event_section_order"] textarea';
	const defaults = config.defaultOrder;

	function normalize(value) {
		const keys = value.split(',').map(key => key.trim());
		return [...new Set(keys.concat(defaults).filter(key => defaults.includes(key)))];
	}

	function makeButton(text, action, label) {
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'button eco-event-order__button';
		button.textContent = text;
		button.dataset.action = action;
		button.setAttribute('aria-label', label);
		button.title = label;
		return button;
	}

	function enhance(input) {
		if (input.dataset.ecoEventOrderInit) return;

		const field = input.closest('.acf-field[data-name="event_section_order"]');
		if (!field) return;

		const wrapper = document.createElement('div');
		wrapper.className = 'eco-event-order';

		const list = document.createElement('ol');
		list.className = 'eco-event-order__list';
		wrapper.appendChild(list);

		const reset = makeButton(config.reset, 'reset', config.reset);
		wrapper.appendChild(reset);

		let dragged = null;
		let dropRow = null;

		function rows() {
			return Array.from(list.children);
		}

		function updateButtons() {
			const items = rows();
			items.forEach((row, index) => {
				row.querySelector('[data-action="up"]').disabled = index === 0;
				row.querySelector('[data-action="down"]').disabled = index === items.length - 1;
			});
		}

		function sync() {
			const value = rows().map(row => row.dataset.section).join(',');
			updateButtons();

			if (input.value !== value) {
				input.value = value;
				input.dispatchEvent(new Event('input', { bubbles: true }));
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		function build(order) {
			list.replaceChildren();
			order.forEach(key => {
				const row = document.createElement('li');
				row.className = 'eco-event-order__row';
				row.dataset.section = key;
				row.draggable = true;

				const grip = document.createElement('span');
				grip.className = 'dashicons dashicons-menu eco-event-order__grip';
				grip.setAttribute('aria-hidden', 'true');
				row.appendChild(grip);

				const label = document.createElement('span');
				label.className = 'eco-event-order__label';
				label.textContent = config.labels[key] || key;
				row.appendChild(label);

				row.appendChild(makeButton('↑', 'up', config.moveUp + ': ' + label.textContent));
				row.appendChild(makeButton('↓', 'down', config.moveDown + ': ' + label.textContent));
				list.appendChild(row);
			});
			sync();
		}

		function clearDrop() {
			if (dropRow) {
				dropRow.classList.remove('is-drop-before', 'is-drop-after');
				dropRow = null;
			}
		}

		function targetRow(event) {
			const row = event.target.closest('.eco-event-order__row');
			return row && row.parentElement === list ? row : null;
		}

		list.addEventListener('dragstart', event => {
			if (event.target.closest('button')) {
				event.preventDefault();
				return;
			}

			const row = targetRow(event);
			if (!row) return;

			dragged = row;
			row.classList.add('is-dragging');
			if (event.dataTransfer) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', row.dataset.section);
			}
		});

		list.addEventListener('dragover', event => {
			if (!dragged) return;
			event.preventDefault();

			const row = targetRow(event);
			clearDrop();
			if (!row || row === dragged) return;

			const rect = row.getBoundingClientRect();
			row.classList.add(event.clientY < rect.top + rect.height / 2 ? 'is-drop-before' : 'is-drop-after');
			dropRow = row;
			if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
		});

		list.addEventListener('drop', event => {
			if (!dragged) return;
			event.preventDefault();

			const row = targetRow(event);
			if (row && row !== dragged) {
				const rect = row.getBoundingClientRect();
				list.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? row : row.nextElementSibling);
				sync();
			}

			clearDrop();
		});

		list.addEventListener('dragend', () => {
			if (dragged) dragged.classList.remove('is-dragging');
			dragged = null;
			clearDrop();
		});

		wrapper.addEventListener('click', event => {
			const button = event.target.closest('button[data-action]');
			if (!button) return;

			if (button.dataset.action === 'reset') {
				build(defaults);
				return;
			}

			const row = button.closest('.eco-event-order__row');
			if (!row) return;

			if (button.dataset.action === 'up' && row.previousElementSibling) {
				list.insertBefore(row, row.previousElementSibling);
			} else if (button.dataset.action === 'down' && row.nextElementSibling) {
				list.insertBefore(row.nextElementSibling, row);
			}

			sync();
			const focusButton = button.disabled
				? row.querySelector(button.dataset.action === 'up' ? '[data-action="down"]' : '[data-action="up"]')
				: button;
			focusButton.focus();
		});

		// Keep the real SCF field as the submitted value; hide it only once
		// the accessible list is built. Without JS it stays a usable textarea.
		build(normalize(input.value));
		input.insertAdjacentElement('afterend', wrapper);
		input.dataset.ecoEventOrderInit = 'yes';
		input.hidden = true;
		field.classList.add('eco-event-order-ready');
	}

	function init() {
		document.querySelectorAll(selector).forEach(enhance);
	}

	function start() {
		init();

		// SCF can insert metabox fields after the initial page has loaded.
		const observer = new MutationObserver(records => {
			for (const record of records) {
				for (const node of record.addedNodes) {
					if (node.nodeType !== 1) continue;
					if (node.matches(selector)) enhance(node);
					node.querySelectorAll(selector).forEach(enhance);
				}
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start, { once: true });
	} else {
		start();
	}
})();
