/*
 * Phoca Color Picker
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
(() => {
    'use strict';

    const paletteColors = [
        '#000000', '#333333', '#666666', '#999999', '#cccccc', '#ffffff',
        '#ff0000', '#00ff00', '#0000ff', '#ffff00', '#00ffff', '#ff00ff'
    ];

    for (let blue = 0; blue <= 5; blue += 1) {
        for (let red = 0; red <= 5; red += 1) {
            for (let green = 0; green <= 5; green += 1) {
                const channel = (value) => Math.round(value * 255 / 5).toString(16).padStart(2, '0');
                paletteColors.push('#' + channel(red) + channel(green) + channel(blue));
            }
        }
    }

    const text = (key, fallback) => {
        if (window.Joomla && Joomla.Text && typeof Joomla.Text._ === 'function') {
            return Joomla.Text._(key) || fallback;
        }
        return fallback;
    };

    const validColor = (value) => /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value);
    let activePicker = null;

    const updateTarget = (target, value) => {
        target.value = value;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const makeButton = (label, className, title = '') => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.setAttribute('aria-label', label);
        if (title) {
            button.title = title;
        }
        return button;
    };

    const closePicker = (restoreFocus = false, restoreColor = false) => {
        if (!activePicker) {
            return;
        }

        const picker = activePicker;
        activePicker = null;
        window.removeEventListener('resize', picker.closeOnViewportChange);
        window.removeEventListener('scroll', picker.closeOnViewportChange, true);
        if (restoreColor) {
            updateTarget(picker.target, picker.initialColor);
        }
        picker.trigger.setAttribute('aria-expanded', 'false');
        picker.trigger.removeAttribute('aria-controls');
        picker.panel.remove();
        if (restoreFocus) {
            picker.trigger.focus();
        }
    };

    const positionPicker = (panel, trigger) => {
        const rect = trigger.getBoundingClientRect();
        const gap = 8;
        const width = panel.offsetWidth;
        const height = panel.offsetHeight;
        const left = Math.max(gap, Math.min(rect.left, window.innerWidth - width - gap));
        let top = rect.bottom + gap;
        if (top + height > window.innerHeight - gap) {
            top = Math.max(gap, rect.top - height - gap);
        }
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
    };

    const openPicker = (trigger) => {
        const target = document.getElementById(trigger.getAttribute('data-color-target'));
        if (!target) {
            return;
        }

        if (activePicker && activePicker.trigger === trigger) {
            closePicker();
            return;
        }
        closePicker();

        const initialColor = validColor(target.value) ? target.value : '';
        const panel = document.createElement('div');
        panel.className = 'phoca-colorpicker';
        panel.id = 'phoca-colorpicker-panel';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'false');
        panel.setAttribute('aria-label', text('COM_PHOCACART_FORM_SELECT_COLOR', 'Select color'));

        const header = document.createElement('div');
        header.className = 'phoca-colorpicker__header';
        const preview = document.createElement('span');
        preview.className = 'phoca-colorpicker__preview';
        preview.setAttribute('aria-hidden', 'true');
        const output = document.createElement('output');
        output.className = 'phoca-colorpicker__value';
        output.setAttribute('aria-live', 'polite');
        const tools = document.createElement('div');
        tools.className = 'phoca-colorpicker__tools';

        const colorLabel = document.createElement('label');
        colorLabel.className = 'phoca-colorpicker__custom';
        const colorLabelText = document.createElement('span');
        colorLabelText.textContent = text('COM_PHOCACART_FORM_SELECT_COLOR', 'Custom color');
        const colorInput = document.createElement('input');
        colorInput.type = 'color';
        colorInput.value = initialColor || '#ffffff';
        colorInput.setAttribute('aria-label', colorLabelText.textContent);
        colorLabel.append(colorLabelText, colorInput);

        const clearButton = makeButton(text('COM_PHOCACART_CLEAR', 'Clear'), 'phoca-colorpicker__clear');
        const closeButton = makeButton('×', 'phoca-colorpicker__close', text('COM_PHOCACART_CLOSE', 'Close'));
        tools.append(colorLabel, clearButton, closeButton);
        header.append(preview, output, tools);

        const basicColors = document.createElement('div');
        basicColors.className = 'phoca-colorpicker__basic';
        basicColors.setAttribute('role', 'group');
        basicColors.setAttribute('aria-label', text('COM_PHOCACART_FORM_SELECT_COLOR', 'Select color'));

        const spectrum = document.createElement('div');
        spectrum.className = 'phoca-colorpicker__spectrum';
        spectrum.setAttribute('role', 'group');
        spectrum.setAttribute('aria-label', text('COM_PHOCACART_FORM_SELECT_COLOR', 'Color palette'));

        const swatches = [];
        const renderSwatch = (color, container, index) => {
            const swatch = document.createElement('button');
            swatch.type = 'button';
            swatch.className = 'phoca-colorpicker__swatch';
            swatch.setAttribute('data-color', color);
            swatch.style.setProperty('--phoca-swatch-color', color);
            swatch.title = color;
            swatch.setAttribute('aria-label', color);
            swatch.setAttribute('aria-pressed', String(color.toLowerCase() === target.value.toLowerCase()));
            swatch.tabIndex = index === 0 ? 0 : -1;
            swatch.addEventListener('pointerenter', () => updatePreview(color));
            swatch.addEventListener('focus', () => updatePreview(color));
            swatch.addEventListener('click', () => {
                updateTarget(target, color);
                closePicker(true);
            });
            container.appendChild(swatch);
            swatches.push(swatch);
        };

        const updatePreview = (color) => {
            preview.style.setProperty('--phoca-preview-color', color);
            output.textContent = color.toUpperCase();
        };

        paletteColors.slice(0, 12).forEach((color, index) => renderSwatch(color, basicColors, index));
        paletteColors.slice(12).forEach((color, index) => renderSwatch(color, spectrum, index + 12));
        panel.append(header, basicColors, spectrum);
        document.body.appendChild(panel);
        positionPicker(panel, trigger);

        const activeColor = validColor(target.value) ? target.value.toLowerCase() : '#cccccc';
        updatePreview(activeColor);
        colorInput.value = validColor(target.value) ? target.value : '#ffffff';

        colorInput.addEventListener('input', () => {
            updatePreview(colorInput.value);
            updateTarget(target, colorInput.value);
            swatches.forEach((swatch) => swatch.setAttribute('aria-pressed', String(swatch.getAttribute('data-color') === colorInput.value.toLowerCase())));
        });

        clearButton.addEventListener('click', () => {
            updateTarget(target, '');
            closePicker(true);
        });
        closeButton.addEventListener('click', () => closePicker(true));
        panel.addEventListener('click', (event) => event.stopPropagation());
        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closePicker(true, true);
                return;
            }

            const index = swatches.indexOf(event.target);
            if (index < 0) {
                return;
            }
            let nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = Math.min(swatches.length - 1, index + 1);
            if (event.key === 'ArrowLeft') nextIndex = Math.max(0, index - 1);
            if (event.key === 'ArrowDown') nextIndex = Math.min(swatches.length - 1, index + 18);
            if (event.key === 'ArrowUp') nextIndex = Math.max(0, index - 18);
            if (event.key === 'Home') nextIndex = 0;
            if (event.key === 'End') nextIndex = swatches.length - 1;
            if (nextIndex !== index) {
                event.preventDefault();
                swatches[index].tabIndex = -1;
                swatches[nextIndex].tabIndex = 0;
                swatches[nextIndex].focus();
            }
        });

        const closeOnViewportChange = () => closePicker();
        activePicker = { trigger, target, panel, initialColor, closeOnViewportChange };
        trigger.setAttribute('aria-expanded', 'true');
        trigger.setAttribute('aria-controls', panel.id);
        window.addEventListener('resize', closeOnViewportChange);
        window.addEventListener('scroll', closeOnViewportChange, true);
        const selected = swatches.find((swatch) => swatch.getAttribute('data-color').toLowerCase() === activeColor) || swatches[0];
        swatches.forEach((swatch) => {
            swatch.tabIndex = -1;
        });
        selected.tabIndex = 0;
        selected.focus();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-color-target].phColorTextPickerButton');
        if (trigger) {
            event.preventDefault();
            openPicker(trigger);
            return;
        }

        if (activePicker && !activePicker.panel.contains(event.target)) {
            closePicker();
        }
    });

    window.PhocaColorPicker = { open: (id, trigger) => {
        const button = trigger || Array.from(document.querySelectorAll('[data-color-target]'))
            .find((candidate) => candidate.getAttribute('data-color-target') === id);
        if (button) {
            openPicker(button);
        }
    }};
})();
