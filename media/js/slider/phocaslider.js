/*
 * Phoca Slider (Price Filter Slider)
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
(function (window, document) {
	'use strict';

	class PhocaSlider {
		static create(element, options) {
			// A page without the slider element has nothing to initialize.
			if (!element) {
				return null;
			}

			if (element.phocaSlider) {
				element.phocaSlider.configure(options);
				return element.phocaSlider;
			}

			element.phocaSlider = new PhocaSlider(element, options);
			return element.phocaSlider;
		}

		constructor(element, options) {
			this.element = element;
			this.onInput = () => {};
			this.activeInput = null;
			this.build();
			this.configure(options);
		}

		build() {
			this.element.classList.add('phoca-slider');
			this.element.innerHTML = '';

			this.rail = document.createElement('div');
			this.rail.className = 'phoca-slider__rail';
			this.rail.setAttribute('aria-hidden', 'true');
			this.fill = document.createElement('span');
			this.fill.className = 'phoca-slider__fill';
			this.rail.append(this.fill);

			this.lowerInput = this.createInput('lower');
			this.upperInput = this.createInput('upper');
			this.element.append(this.rail, this.lowerInput, this.upperInput);

			this.lowerInput.addEventListener('input', () => this.handleInput(this.lowerInput));
			this.upperInput.addEventListener('input', () => this.handleInput(this.upperInput));
			this.element.addEventListener('pointerdown', (event) => this.startTrackPointer(event));
		}

		createInput(endpoint) {
			const input = document.createElement('input');
			input.type = 'range';
			input.className = `phoca-slider__input phoca-slider__input--${endpoint}`;
			input.step = '1';
			input.setAttribute('data-endpoint', endpoint);
			return input;
		}

		configure(options) {
			this.min = Number(options.min);
			this.max = Number(options.max);
			if (!Number.isFinite(this.min)) this.min = 0;
			if (!Number.isFinite(this.max) || this.max < this.min) this.max = this.min;
			this.labels = options.labels || {};
			this.step = Number(options.step) > 0 ? Number(options.step) : 1;
			this.onInput = typeof options.onInput === 'function' ? options.onInput : () => {};

			[this.lowerInput, this.upperInput].forEach((input) => {
				input.min = String(this.min);
				input.max = String(this.max);
				input.step = String(this.step);
				input.disabled = this.max <= this.min;
			});
			this.lowerInput.setAttribute('aria-label', this.labels.min || 'Minimum');
			this.upperInput.setAttribute('aria-label', this.labels.max || 'Maximum');
			this.setValues(options.values || [this.min, this.max]);
		}

		setValues(values) {
			let lower = this.clamp(Number(values[0]));
			let upper = this.clamp(Number(values[1]));
			if (!Number.isFinite(lower)) lower = this.min;
			if (!Number.isFinite(upper)) upper = this.max;
			if (lower > upper) lower = upper;

			this.lowerInput.value = String(lower);
			this.upperInput.value = String(upper);
			this.render();
		}

		getValues() {
			return [Number(this.lowerInput.value), Number(this.upperInput.value)];
		}

		clamp(value) {
			return Math.min(this.max, Math.max(this.min, value));
		}

		handleInput(input) {
			let [lower, upper] = this.getValues();
			if (input === this.lowerInput && lower > upper) lower = upper;
			if (input === this.upperInput && upper < lower) upper = lower;
			this.lowerInput.value = String(lower);
			this.upperInput.value = String(upper);
			this.activeInput = input;
			this.render();
			this.onInput([lower, upper]);
		}

		startTrackPointer(event) {
			if (event.target === this.lowerInput || event.target === this.upperInput || event.button !== 0 || this.max <= this.min) {
				return;
			}

			event.preventDefault();
			const [lower, upper] = this.getValues();
			const value = this.valueFromPointer(event.clientX);
			this.activeInput = Math.abs(value - lower) <= Math.abs(value - upper) ? this.lowerInput : this.upperInput;
			this.setPointerValue(event.clientX);
			this.onPointerMove = (moveEvent) => this.setPointerValue(moveEvent.clientX);
			this.onPointerUp = () => {
				document.removeEventListener('pointermove', this.onPointerMove);
				document.removeEventListener('pointerup', this.onPointerUp);
				document.removeEventListener('pointercancel', this.onPointerUp);
				this.onPointerMove = null;
				this.onPointerUp = null;
			};
			document.addEventListener('pointermove', this.onPointerMove);
			document.addEventListener('pointerup', this.onPointerUp, { once: true });
			document.addEventListener('pointercancel', this.onPointerUp, { once: true });
		}

		valueFromPointer(clientX) {
			const bounds = this.rail.getBoundingClientRect();
			if (bounds.width <= 0) return this.min;
			const ratio = Math.min(1, Math.max(0, (clientX - bounds.left) / bounds.width));
			return this.min + ratio * (this.max - this.min);
		}

		setPointerValue(clientX) {
			const rawValue = this.valueFromPointer(clientX);
			const value = this.clamp(this.min + Math.round((rawValue - this.min) / this.step) * this.step);
			let [lower, upper] = this.getValues();
			if (this.activeInput === this.lowerInput) lower = Math.min(value, upper);
			else upper = Math.max(value, lower);
			this.lowerInput.value = String(lower);
			this.upperInput.value = String(upper);
			this.render();
			this.onInput([lower, upper]);
		}

		render() {
			const [lower, upper] = this.getValues();
			const range = this.max - this.min || 1;
			const start = ((lower - this.min) / range) * 100;
			const end = ((upper - this.min) / range) * 100;
			this.element.style.setProperty('--phoca-slider-start', `${start}%`);
			this.element.style.setProperty('--phoca-slider-end', `${end}%`);
			this.element.classList.toggle('is-lower-active', this.activeInput === this.lowerInput);
			this.element.classList.toggle('is-upper-active', this.activeInput === this.upperInput);
			if (typeof window.phGetPriceFormat === 'function') {
				this.lowerInput.setAttribute('aria-valuetext', window.phGetPriceFormat(lower));
				this.upperInput.setAttribute('aria-valuetext', window.phGetPriceFormat(upper));
			}
		}
	}

	window.PhocaSlider = PhocaSlider;
})(window, document);
