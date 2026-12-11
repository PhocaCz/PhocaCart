/*
 * Phoca Select - product search
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */

(() => {
    'use strict';

    const language = Joomla.getOptions('phLang', {});
    const translations = {
        noResults: language.COM_PHOCACART_NO_MATCHES_FOUND || 'No results found',
        searching: language.COM_PHOCACART_SEARCHING || 'Searching',
        loading: language.COM_PHOCACART_LOADING_MORE_RESULTS || 'Loading',
        maxSelection: language.COM_PHOCACART_YOU_CAN_ONLY_SELECT || 'You can only select',
        item: language.COM_PHOCACART_S_ITEM || 'item',
        sku: Joomla.Text._('COM_PHOCACART_SKU'),
        ean: Joomla.Text._('COM_PHOCACART_EAN')
    };

    const parseInitialItems = (select) => Array.from(select.options)
        .filter((option) => option.selected && option.value)
        .map((option) => ({
            id: option.value,
            title: option.textContent,
            categories_title: option.getAttribute('data-categories-title') || '',
            categories: option.getAttribute('data-categories') || '',
            image: option.getAttribute('data-image') || '',
            sku: option.getAttribute('data-sku') || '',
            ean: option.getAttribute('data-ean') || ''
        }));

    const updateMenuCategories = (product) => {
        if (!product.categories) {
            return;
        }

        const categorySelect = document.querySelector('#jform_request_catid');
        if (!categorySelect) {
            return;
        }

        categorySelect.replaceChildren();
        product.categories.split(',').forEach((category) => {
            const separator = category.indexOf(':');
            if (separator < 1) {
                return;
            }

            const option = document.createElement('option');
            option.value = category.slice(0, separator);
            option.textContent = category.slice(separator + 1);
            categorySelect.append(option);
        });

        categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
        categorySelect.dispatchEvent(new Event('liszt:updated', { bubbles: true }));
    };

    const createResultTemplate = () => ({
        choice(config, choice, selectText, groupName) {
            const template = Choices.defaults.templates.choice.call(this, config, {
                ...choice,
                label: ''
            }, selectText, groupName);
            const product = choice.customProperties || {};
            const result = document.createElement('span');
            result.className = 'phoca-select-result';

            if (product.image) {
                const image = document.createElement('img');
                image.className = 'phoca-select-result__image';
                image.src = `${Joomla.getOptions('phVars', {}).uriRoot || ''}${product.image}`;
                image.alt = '';
                image.loading = 'lazy';
                result.append(image);
            } else {
                const placeholder = document.createElement('span');
                placeholder.className = 'phoca-select-result__image phoca-select-result__placeholder';
                placeholder.setAttribute('aria-hidden', 'true');
                result.append(placeholder);
            }

            const details = document.createElement('span');
            details.className = 'phoca-select-result__details';
            const title = document.createElement('span');
            title.className = 'phoca-select-result__title';
            title.textContent = choice.label;
            details.append(title);

            const codes = [
                product.sku ? `${translations.sku}: ${product.sku}` : '',
                product.ean ? `${translations.ean}: ${product.ean}` : ''
            ].filter(Boolean);
            if (codes.length) {
                const codeLine = document.createElement('span');
                codeLine.className = 'phoca-select-result__codes';
                codeLine.textContent = codes.join(' · ');
                details.append(codeLine);
            }

            if (product.categories_title) {
                const categoryLine = document.createElement('span');
                categoryLine.className = 'phoca-select-result__categories';
                categoryLine.textContent = product.categories_title;
                details.append(categoryLine);
            }

            result.append(details);
            template.append(result);
            return template;
        }
    });

    const initialize = (select) => {
        const multiple = select.multiple;
        const maxItems = Number.parseInt(select.getAttribute('data-max-items') || '0', 10);
        const originalName = select.getAttribute('data-value-name') || '';
        const split = select.getAttribute('data-split') || ',';
        const selected = parseInitialItems(select);

        const choices = new Choices(select, {
            allowHTML: false,
            addChoices: false,
            addItems: false,
            duplicateItemsAllowed: false,
            removeItemButton: multiple,
            maxItemCount: maxItems > 0 ? maxItems : -1,
            searchChoices: false,
            searchFloor: 1,
            searchResultLimit: 10,
            shouldSort: false,
            itemSelectText: '',
            noResultsText: translations.noResults,
            noChoicesText: translations.noResults,
            loadingText: translations.searching + '…',
            maxItemText: (limit) => `${translations.maxSelection} ${limit} ${translations.item}${limit === 1 ? '' : 's'}`,
            callbackOnCreateTemplates: createResultTemplate
        });

        let timer = null;
        let request = null;
        let searchSequence = 0;
        const searchInput = select.closest('.choices')?.querySelector('.choices__input--cloned');

        if (!searchInput) {
            return;
        }

        const search = async () => {
            const term = searchInput.value.trim();
            const sequence = ++searchSequence;
            if (request) {
                request.abort();
                request = null;
            }

            if (term.length < 1) {
                choices.setChoices([], 'id', 'title', true, false);
                return;
            }

            request = new AbortController();
            select.closest('.choices')?.classList.add('phoca-select--loading');

            try {
                const url = new URL(select.getAttribute('data-url'), window.location.href);
                url.searchParams.set('q', term);
                if (select.getAttribute('data-product-id')) {
                    url.searchParams.set('product_id', select.getAttribute('data-product-id'));
                }
                url.searchParams.set('page_limit', '10');
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    signal: request.signal
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                if (sequence !== searchSequence) {
                    return;
                }

                if (Number(data.status) === 0) {
                    choices.setChoices([{
                        id: '',
                        title: (data.error || '').replace(/<[^>]*>/g, '').trim() || translations.noResults,
                        disabled: true
                    }], 'id', 'title', true, false);
                } else {
                    const products = Array.isArray(data.items) ? data.items : [];
                    choices.setChoices(products.map((product) => ({
                        id: String(product.id),
                        title: product.title || '',
                        customProperties: {
                            image: product.image || '',
                            sku: product.sku || '',
                            ean: product.ean || '',
                            categories: product.categories || '',
                            categories_title: product.categories_title || ''
                        }
                    })), 'id', 'title', true, false);
                }
            } catch (error) {
                if (error.name !== 'AbortError' && sequence === searchSequence) {
                    choices.setChoices([{
                        id: '',
                        title: translations.noResults,
                        disabled: true
                    }], 'id', 'title', true, false);
                }
            } finally {
                if (sequence === searchSequence) {
                    select.closest('.choices')?.classList.remove('phoca-select--loading');
                    request = null;
                }
            }
        };

        searchInput.addEventListener('input', () => {
            window.clearTimeout(timer);
            searchSequence += 1;
            if (request) {
                request.abort();
                request = null;
            }
            timer = window.setTimeout(search, 250);
        });

        select.addEventListener('addItem', (event) => {
            updateMenuCategories({
                categories: event.detail.customProperties?.categories || ''
            });
        });

        select.addEventListener('removeItem', (event) => {
            choices.removeChoice(String(event.detail.value));
        });

        const syncLegacyValue = () => {
            if (!originalName) {
                return;
            }

            const values = Array.from(select.selectedOptions).map((option) => option.value);
            let hidden = select.parentElement.querySelector(`input[data-phoca-select-value="${CSS.escape(select.id)}"]`);
            if (!hidden) {
                hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = originalName;
                hidden.setAttribute('data-phoca-select-value', select.id);
                select.parentElement.append(hidden);
            }
            hidden.value = values.join(split);
        };

        if (originalName) {
            select.removeAttribute('name');
            syncLegacyValue();
            select.addEventListener('change', syncLegacyValue);
        }

        selected.forEach((product) => {
            if (product.id) {
                updateMenuCategories(product);
            }
        });
    };

    const start = () => document.querySelectorAll('select[data-phoca-select="product"]')
        .forEach(initialize);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
