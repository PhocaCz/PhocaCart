/*
 * Phoca Edit in Place
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
(() => {
    'use strict';

    const option = (key, fallback = '') => {
        if (!window.Joomla || typeof Joomla.getOptions !== 'function') {
            return fallback;
        }
        const values = Joomla.getOptions('phVars', {});
        return values[key] || fallback;
    };

    const language = (key, fallback) => {
        if (window.Joomla && Joomla.getOptions) {
            const values = Joomla.getOptions('phLang', {});
            return values[key] || fallback;
        }
        return fallback;
    };

    const editSelector = '.ph-editinplace-text.ph-eip-text, .ph-editinplace-text.ph-eip-autogrow, .ph-editinplace-text.ph-eip-date';

    const decodeHtml = (value) => {
        const parsed = new DOMParser().parseFromString(String(value || ''), 'text/html');
        return parsed.body.textContent || '';
    };

    const showError = (html) => {
        let notice = document.getElementById('ph-ajaxtop');
        if (!notice) {
            notice = document.createElement('div');
            notice.id = 'ph-ajaxtop';
            document.body.appendChild(notice);
        }

        const parsed = new DOMParser().parseFromString(String(html || ''), 'text/html');
        const messageText = parsed.body.textContent.trim() || String(html || '');
        const box = document.createElement('div');
        box.id = 'ph-ajaxtop-message';

        const close = document.createElement('button');
        close.type = 'button';
        close.id = 'ph-ajaxtop-close';
        close.setAttribute('aria-label', language('COM_PHOCACART_CLOSE', 'Close'));
        close.textContent = '×';

        const message = document.createElement('div');
        message.className = 'ph-result-txt ph-error-txt';
        message.textContent = messageText;

        const progress = document.createElement('div');
        progress.className = 'ph-progressbar-bottom';
        box.append(close, message, progress);
        notice.replaceChildren(box);
        notice.style.display = 'block';

        requestAnimationFrame(() => {
            progress.style.transition = 'width 3.5s linear';
            progress.style.width = '0%';
        });

        window.clearTimeout(notice.hideTimer);
        notice.hideTimer = window.setTimeout(() => {
            notice.style.display = 'none';
            notice.replaceChildren();
        }, 3500);
    };

    const flashSaved = (element) => {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark'
            || document.documentElement.getAttribute('data-color-scheme') === 'dark';
        const originalColor = element.style.backgroundColor;
        element.style.transition = 'background-color 700ms ease';
        element.style.backgroundColor = dark ? '#2f5b55' : '#d4e9e6';
        window.setTimeout(() => {
            element.style.backgroundColor = originalColor;
            window.setTimeout(() => {
                element.style.removeProperty('transition');
            }, 700);
        }, 700);
    };

    const setEditorHeight = (element, originalStyle) => {
        if (originalStyle === null) {
            element.removeAttribute('style');
        } else {
            element.setAttribute('style', originalStyle);
        }
    };

    const makeButton = (label, className) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        return button;
    };

    const formatDateInput = (input) => {
        const cursor = input.selectionStart || 0;
        const digitsBeforeCursor = input.value.slice(0, cursor).replace(/\D/g, '').length;
        const digits = input.value.replace(/\D/g, '').slice(0, 8);
        let formatted = digits.slice(0, 4);
        if (digits.length > 4) {
            formatted += '-' + digits.slice(4, 6);
        }
        if (digits.length > 6) {
            formatted += '-' + digits.slice(6, 8);
        }

        input.value = formatted;
        const hyphensBeforeCursor = (digitsBeforeCursor > 4 ? 1 : 0) + (digitsBeforeCursor > 6 ? 1 : 0);
        const newCursor = Math.min(formatted.length, digitsBeforeCursor + hyphensBeforeCursor);
        input.setSelectionRange(newCursor, newCursor);
    };

    const resizeTextarea = (textarea) => {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    };

    const restoreEditor = (element, originalMarkup, originalStyle) => {
        element.innerHTML = originalMarkup;
        element.setAttribute('data-phoca-edit-active', '0');
        delete element.phocaCancelEdit;
        setEditorHeight(element, originalStyle);
        element.focus();
    };

    const updateCombinedElement = (response) => {
        if (!response.idcombined || !response.resultcombined) {
            return;
        }
        const element = document.getElementById(response.idcombined);
        if (element) {
            element.textContent = decodeHtml(response.resultcombined);
            flashSaved(element);
        }
    };

    const setReloadMessage = (element) => {
        const id = element.getAttribute('data-id');
        if (!id) {
            return;
        }

        const className = 'phChangeEditInPlace' + id;
        document.querySelectorAll('.phChangeEditInPlace').forEach((target) => {
            if (target.classList.contains(className)) {
                target.textContent = language(
                    'PHOCA_PLEASE_RELOAD_PAGE_TO_SEE_UPDATED_INFORMATION',
                    'Reload the page to see the updated information.'
                );
            }
        });
    };

    const saveEdit = async (element, form, field, originalMarkup, originalStyle, editType) => {
        const submit = form.querySelector('.ph-edit-in-place-submit');
        const cancel = form.querySelector('.ph-edit-in-place-cancel');
        submit.disabled = true;
        cancel.disabled = true;

        const data = new URLSearchParams();
        data.set('id', element.id);
        data.set('value', field.value);
        data.set('type', editType);
        if (editType === 'date') {
            const dateFormat = option('dateformat');
            if (dateFormat) {
                data.set('dateformat', dateFormat);
            }
        }

        try {
            const response = await fetch(option('urleditinplace'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: data.toString()
            });
            if (!response.ok) {
                throw new Error('Request failed (' + response.status + ')');
            }

            const result = await response.json();
            if (Number(result.status) !== 1) {
                restoreEditor(element, originalMarkup, originalStyle);
                showError(result.error || '');
                return;
            }

            element.textContent = decodeHtml(result.result);
            element.setAttribute('data-phoca-edit-active', '0');
            delete element.phocaCancelEdit;
            setEditorHeight(element, originalStyle);
            element.focus();
            updateCombinedElement(result);
            flashSaved(element);
            setReloadMessage(element);
        } catch (error) {
            restoreEditor(element, originalMarkup, originalStyle);
            showError(error.message);
        }
    };

    const openEditor = (element) => {
        if (element.getAttribute('data-phoca-edit-active') === '1') {
            return;
        }

        element.setAttribute('data-phoca-edit-active', '1');
        const originalMarkup = element.innerHTML;
        const originalStyle = element.getAttribute('style');
        const originalValue = element.innerText;
        const editType = element.classList.contains('ph-eip-autogrow')
            ? 'autogrow'
            : (element.classList.contains('ph-eip-date') ? 'date' : 'text');
        const form = document.createElement('form');
        form.className = 'ph-edit-in-place-class';
        form.setAttribute('autocomplete', 'off');

        let field;
        if (editType === 'autogrow') {
            field = document.createElement('textarea');
            field.rows = 2;
            field.className = 'ph-edit-in-place-input ph-edit-in-place-textarea';
        } else {
            field = document.createElement('input');
            field.type = 'text';
            field.className = 'ph-edit-in-place-input';
            if (editType === 'date') {
                field.inputMode = 'numeric';
                field.maxLength = 10;
                field.placeholder = 'YYYY-MM-DD';
                field.classList.add('ph-edit-in-place-date');
            }
        }

        field.value = originalValue;
        field.setAttribute('aria-label', element.getAttribute('title') || language('PHOCA_CLICK_TO_EDIT', 'Click to edit'));
        field.setAttribute('autocapitalize', 'off');
        const controls = document.createElement('div');
        controls.className = 'ph-edit-in-place-actions';
        const cancel = makeButton(language('PHOCA_CANCEL', 'Cancel'), 'ph-edit-in-place-cancel');
        const submit = makeButton(language('PHOCA_SUBMIT', 'Save'), 'ph-edit-in-place-submit');
        submit.type = 'submit';
        cancel.setAttribute('aria-label', language('PHOCA_CANCEL', 'Cancel'));
        submit.setAttribute('aria-label', language('PHOCA_SUBMIT', 'Save'));
        controls.append(cancel, submit);
        form.append(field, controls);

        element.style.height = element.getBoundingClientRect().height + 'px';
        element.replaceChildren(form);
        element.phocaCancelEdit = () => restoreEditor(element, originalMarkup, originalStyle);

        if (editType === 'autogrow') {
            field.addEventListener('input', () => resizeTextarea(field));
            resizeTextarea(field);
        }
        if (editType === 'date') {
            field.addEventListener('input', () => formatDateInput(field));
        }

        field.focus();
        if (editType !== 'autogrow') {
            field.select();
        }

        cancel.addEventListener('click', () => restoreEditor(element, originalMarkup, originalStyle));
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            saveEdit(element, form, field, originalMarkup, originalStyle, editType);
        });
        form.addEventListener('click', (event) => event.stopPropagation());
        form.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                restoreEditor(element, originalMarkup, originalStyle);
            } else if (event.key === 'Enter' && field.tagName !== 'TEXTAREA') {
                event.preventDefault();
                form.requestSubmit();
            } else if (event.key === 'Enter' && field.tagName === 'TEXTAREA' && event.ctrlKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
    };

    const initialize = () => {
        document.querySelectorAll(editSelector).forEach((element) => {
            element.title = language('PHOCA_CLICK_TO_EDIT', 'Click to edit');
            element.tabIndex = 0;
            element.setAttribute('role', 'button');
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('#ph-ajaxtop-close')) {
                const notice = document.getElementById('ph-ajaxtop');
                if (notice) {
                    notice.style.display = 'none';
                }
                return;
            }

            const element = event.target.closest(editSelector);
            if (!element || element.getAttribute('data-phoca-edit-active') === '1') {
                return;
            }
            event.preventDefault();
            openEditor(element);
        });

        document.addEventListener('keydown', (event) => {
            const element = event.target.closest(editSelector);
            if (!element || element.getAttribute('data-phoca-edit-active') === '1') {
                return;
            }
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openEditor(element);
            }
        });

        document.addEventListener('pointerdown', (event) => {
            document.querySelectorAll(editSelector + '[data-phoca-edit-active="1"]').forEach((element) => {
                if (!element.contains(event.target) && typeof element.phocaCancelEdit === 'function') {
                    element.phocaCancelEdit();
                }
            });
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
