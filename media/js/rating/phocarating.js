/*
 * Phoca Rating - Review
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */

(() => {
    'use strict';

    const instances = new WeakMap();

    const create = (select, options = {}) => {
        if (!(select instanceof HTMLSelectElement)) {
            return null;
        }

        if (instances.has(select)) {
            return instances.get(select);
        }

        const settings = {
            initialRating: null,
            allowEmpty: null,
            emptyValue: '',
            showValues: false,
            showSelectedRating: true,
            deselectable: true,
            reverse: false,
            readonly: false,
            hoverState: true,
            onSelect: null,
            onClear: null,
            onDestroy: null,
            ...options
        };
        const originalValue = select.value;
        const originalText = select.selectedOptions[0]?.textContent || '';
        let emptyOption = Array.from(select.options).find((option) => option.value === String(settings.emptyValue));
        if (settings.allowEmpty === true && !emptyOption) {
            emptyOption = document.createElement('option');
            emptyOption.value = String(settings.emptyValue);
            emptyOption.textContent = '';
            select.insertBefore(emptyOption, select.firstChild);
        }
        const optionsByValue = Array.from(select.options);
        const allowEmpty = settings.allowEmpty === null ? Boolean(emptyOption) : Boolean(settings.allowEmpty);
        const ratingOptions = optionsByValue.filter((option) => option.value !== String(settings.emptyValue));
        const orderedOptions = settings.reverse ? ratingOptions.slice().reverse() : ratingOptions;
        const widget = document.createElement('div');
        const buttons = [];
        const label = select.getAttribute('aria-label')
            || select.closest('.ph-rating')?.parentElement?.querySelector('.ph-review-title')?.textContent.trim()
            || 'Rating';
        let previewValue = null;

        widget.className = 'phoca-rating__widget';
        widget.setAttribute('role', 'radiogroup');
        widget.setAttribute('aria-label', label);

        orderedOptions.forEach((option, index) => {
            const button = document.createElement('button');
            const icon = document.createElement('span');
            const valueText = option.textContent.trim();

            button.type = 'button';
            button.className = 'phoca-rating__button';
            button.setAttribute('data-rating-value', option.value);
            button.setAttribute('data-option-disabled', String(option.disabled));
            button.setAttribute('role', 'radio');
            button.setAttribute('aria-label', valueText || option.value);
            button.disabled = Boolean(settings.readonly || option.disabled);
            button.tabIndex = option.value === select.value || (!select.value && index === 0) ? 0 : -1;

            icon.className = 'phoca-rating__star';
            icon.setAttribute('aria-hidden', 'true');
            button.append(icon);

            if (settings.showValues) {
                const text = document.createElement('span');
                text.className = 'phoca-rating__value phoca-rating__value--visible';
                text.textContent = valueText;
                button.append(text);
            }

            widget.append(button);
            buttons.push(button);
        });

        let currentRating = select.value;
        if (settings.initialRating !== null && settings.initialRating !== '') {
            const initial = Number(settings.initialRating);
            if (Number.isFinite(initial)) {
                const lowerOptions = ratingOptions.filter((option) => Number(option.value) <= initial);
                const initialOption = ratingOptions.find((option) => Number(option.value) === initial)
                    || lowerOptions[lowerOptions.length - 1];
                if (initialOption) {
                    currentRating = initialOption.value;
                }
            }
        }

        let currentText = optionsByValue.find((option) => option.value === currentRating)?.textContent || originalText;
        const selectedText = document.createElement('span');
        selectedText.className = 'phoca-rating__selected-text';
        selectedText.hidden = !settings.showSelectedRating;
        widget.append(selectedText);

        const refresh = (preview = null) => {
            const rating = Number(currentRating);
            const activeRating = Number(preview ?? currentRating);

            buttons.forEach((button) => {
                const value = Number(button.getAttribute('data-rating-value'));
                const selected = button.getAttribute('data-rating-value') === currentRating;
                button.classList.toggle('is-selected', Number.isFinite(rating) && value <= rating);
                button.classList.toggle('is-active', Number.isFinite(activeRating) && value <= activeRating);
                button.setAttribute('aria-checked', String(selected));
                button.tabIndex = selected ? 0 : -1;
            });

            selectedText.textContent = preview === null ? currentText : (optionsByValue.find((option) => option.value === String(preview))?.textContent || '');
        };

        const setValue = (value, event, silent = false) => {
            const option = optionsByValue.find((item) => item.value === String(value));
            if (!option || option.disabled) {
                return false;
            }

            select.value = option.value;
            currentRating = option.value;
            currentText = option.textContent;
            refresh();
            select.dispatchEvent(new Event('change', { bubbles: true }));

            if (!silent && typeof settings.onSelect === 'function') {
                settings.onSelect.call(instance, currentRating, currentText, event);
            }
            if (!silent) {
                select.dispatchEvent(new CustomEvent('phoca-rating:select', {
                    bubbles: true,
                    detail: { value: currentRating, text: currentText }
                }));
            }

            return true;
        };

        const handleChange = () => {
            currentRating = select.value;
            currentText = select.selectedOptions[0]?.textContent || '';
            refresh();
        };

        const handleClick = (event) => {
            const button = event.currentTarget;
            const value = button.getAttribute('data-rating-value');

            if (allowEmpty && settings.deselectable && value === currentRating && emptyOption) {
                setValue(emptyOption.value, event);
                select.dispatchEvent(new CustomEvent('phoca-rating:clear', { bubbles: true }));
                return;
            }

            setValue(value, event);
        };

        const handlePointerEnter = (event) => {
            if (settings.hoverState && event.pointerType !== 'touch') {
                previewValue = event.currentTarget.getAttribute('data-rating-value');
                refresh(previewValue);
            }
        };

        const handleFocus = (event) => {
            if (settings.hoverState) {
                previewValue = event.currentTarget.getAttribute('data-rating-value');
                refresh(previewValue);
            }
        };

        const clearPreview = () => {
            previewValue = null;
            refresh();
        };

        const handleKeydown = (event) => {
            const index = buttons.indexOf(event.currentTarget);
            let nextIndex = index;

            if (event.key === 'ArrowRight' || event.key === 'ArrowUp') {
                nextIndex = Math.min(buttons.length - 1, index + 1);
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') {
                nextIndex = Math.max(0, index - 1);
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = buttons.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            buttons[nextIndex]?.focus();
            buttons[nextIndex]?.click();
        };

        buttons.forEach((button) => {
            button.addEventListener('click', handleClick);
            button.addEventListener('pointerenter', handlePointerEnter);
            button.addEventListener('focus', handleFocus);
            button.addEventListener('blur', clearPreview);
            button.addEventListener('keydown', handleKeydown);
        });
        widget.addEventListener('pointerleave', clearPreview);
        select.addEventListener('change', handleChange);
        select.insertAdjacentElement('afterend', widget);
        select.classList.add('phoca-rating__source');

        if (currentRating !== select.value) {
            select.value = currentRating;
        }
        refresh();

        const instance = {
            set(value, silent = false) {
                setValue(value, null, silent);
                return instance;
            },
            clear(silent = false) {
                setValue(originalValue, null, true);
                if (!silent && typeof settings.onClear === 'function') {
                    settings.onClear.call(instance, currentRating, currentText);
                }
                if (!silent) {
                    select.dispatchEvent(new CustomEvent('phoca-rating:clear', { bubbles: true }));
                }
                return instance;
            },
            readonly(value = true) {
                settings.readonly = Boolean(value);
                buttons.forEach((button) => {
                    button.disabled = settings.readonly || button.getAttribute('data-option-disabled') === 'true';
                });
                widget.classList.toggle('is-readonly', settings.readonly);
                return instance;
            },
            destroy() {
                buttons.forEach((button) => {
                    button.removeEventListener('click', handleClick);
                    button.removeEventListener('pointerenter', handlePointerEnter);
                    button.removeEventListener('focus', handleFocus);
                    button.removeEventListener('blur', clearPreview);
                    button.removeEventListener('keydown', handleKeydown);
                });
                widget.removeEventListener('pointerleave', clearPreview);
                select.removeEventListener('change', handleChange);
                widget.remove();
                select.classList.remove('phoca-rating__source');
                instances.delete(select);
                if (typeof settings.onDestroy === 'function') {
                    settings.onDestroy.call(instance, currentRating, currentText);
                }
            },
            get value() {
                return currentRating;
            }
        };

        instances.set(select, instance);
        return instance;
    };

    const initialize = () => {
        document.querySelectorAll('select#phitemrating, select[data-phoca-rating]')
            .forEach((select) => create(select, { showSelectedRating: false }));
    };

    window.PhocaRating = {
        create,
        get(select) {
            return instances.get(select) || null;
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
