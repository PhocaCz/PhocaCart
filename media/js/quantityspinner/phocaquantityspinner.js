/*
 * Phoca Quantity Spinner
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
(() => {
    'use strict';

    const wrapperClass = 'phoca-quantity-spinner';
    const inputClass = 'phoca-quantity-spinner__input';

    const getLabel = (key, fallback) => {
        if (window.Joomla && Joomla.Text && typeof Joomla.Text._ === 'function') {
            return Joomla.Text._(key) || fallback;
        }
        return fallback;
    };

    const makeButton = (direction, mode) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'phoca-quantity-spinner__button phoca-quantity-spinner__button--' + direction;
        button.setAttribute('aria-label', getLabel(
            direction === 'up' ? 'COM_PHOCACART_QUANTITY_INCREASE' : 'COM_PHOCACART_QUANTITY_DECREASE',
            direction === 'up' ? 'Increase quantity' : 'Decrease quantity'
        ));
        button.title = button.getAttribute('aria-label');
        button.innerHTML = mode === 2
            ? (direction === 'up' ? '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3 10 5-5 5 5"/></svg>' : '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>')
            : (direction === 'up' ? '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 3v10M3 8h10"/></svg>' : '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10"/></svg>');
        return button;
    };

    const adjust = (input, direction) => {
        const step = Number(input.step) > 0 ? Number(input.step) : 1;
        const min = input.min !== '' ? Number(input.min) : 0;
        const max = input.max !== '' ? Number(input.max) : Infinity;
        const current = Number(input.value);
        const value = Number.isFinite(current) ? current : (Number.isFinite(min) ? min : 0);
        const decimals = Math.max(
            (String(step).split('.')[1] || '').length,
            (String(value).split('.')[1] || '').length
        );
        const next = Math.min(max, Math.max(min, Number((value + direction * step).toFixed(decimals))));

        if (next === value) {
            return;
        }

        input.value = String(next);
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const initInput = (input, mode) => {
        if (input.getAttribute('data-phoca-quantity-spinner') === '1' || input.type === 'hidden' || input.disabled || input.readOnly) {
            return;
        }

        input.setAttribute('data-phoca-quantity-spinner', '1');
        input.classList.add(inputClass);

        const inputGroup = input.closest('.input-group');
        if (inputGroup) {
            inputGroup.classList.add('phoca-quantity-input-group');
        }

        const wrapper = document.createElement('span');
        wrapper.className = wrapperClass;
        wrapper.setAttribute('data-icon-mode', String(mode));
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(makeButton('down', mode));
        wrapper.appendChild(input);
        wrapper.appendChild(makeButton('up', mode));

        const updateButtons = () => {
            const value = Number(input.value);
            const down = wrapper.querySelector('.phoca-quantity-spinner__button--down');
            const up = wrapper.querySelector('.phoca-quantity-spinner__button--up');
            const min = input.min !== '' ? Number(input.min) : 0;
            down.disabled = value <= min;
            up.disabled = input.max !== '' && value >= Number(input.max);
        };

        wrapper.addEventListener('click', (event) => {
            const button = event.target.closest('.phoca-quantity-spinner__button');
            if (!button || !wrapper.contains(button)) {
                return;
            }
            adjust(input, button.classList.contains('phoca-quantity-spinner__button--up') ? 1 : -1);
        });
        input.addEventListener('input', updateButtons);
        input.addEventListener('change', updateButtons);
        updateButtons();
    };

    const init = (root = document, mode = null, name = null) => {
        if (!root) {
            return;
        }

        const settings = window.Joomla && typeof Joomla.getOptions === 'function'
            ? Joomla.getOptions('phocaQuantitySpinner', {})
            : {};
        const iconMode = Number(mode || settings.mode) === 2 ? 2 : 1;
        const inputName = name || settings.name || 'quantity';
        const selector = 'input[name]';
        const inputs = [];

        if (root.matches && root.matches(selector)) {
            inputs.push(root);
        }
        if (root.querySelectorAll) {
            inputs.push(...root.querySelectorAll(selector));
        }
        inputs.filter((input) => input.name === inputName).forEach((input) => initInput(input, iconMode));
    };

    window.PhocaQuantitySpinner = { init };

    const start = () => {
        init();
        if (document.body && window.MutationObserver) {
            const observer = new MutationObserver((records) => {
                records.forEach((record) => {
                    record.addedNodes.forEach((node) => {
                        if (node.nodeType === Node.ELEMENT_NODE) {
                            init(node);
                        }
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
