/*
 * Phoca Tree (Category Tree)
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
(() => {
    'use strict';

    const text = (key, fallback) => {
        if (window.Joomla && Joomla.Text && typeof Joomla.Text._ === 'function') {
            return Joomla.Text._(key) || fallback;
        }
        return fallback;
    };

    const labelBranchButton = (button, isOpen, title) => {
        const action = isOpen
            ? text('COM_PHOCACART_TREE_COLLAPSE', 'Collapse')
            : text('COM_PHOCACART_TREE_EXPAND', 'Expand');
        button.setAttribute('aria-label', action + ' ' + title);
        button.title = action + ' ' + title;
    };

    const setOpen = (item, button, childList, isOpen) => {
        item.classList.toggle('phoca-tree__item--open', isOpen);
        button.setAttribute('aria-expanded', String(isOpen));
        childList.hidden = !isOpen;
        labelBranchButton(button, isOpen, button.getAttribute('data-category-title'));
    };

    const initialize = (tree) => {
        if (tree.getAttribute('data-phoca-tree-initialized') === '1') {
            return;
        }

        const rootList = tree.querySelector(':scope > ul');
        if (!rootList) {
            return;
        }

        tree.setAttribute('data-phoca-tree-initialized', '1');
        rootList.classList.add('phoca-tree__list');

        tree.querySelectorAll('li').forEach((item) => {
            item.classList.add('phoca-tree__item');

            const anchor = Array.from(item.children).find((child) => child.tagName === 'A');
            const childList = Array.from(item.children).find((child) => child.tagName === 'UL');
            if (!anchor) {
                return;
            }

            if (!childList) {
                item.classList.add('phoca-tree__item--leaf');
            }

            const icon = document.createElement('span');
            icon.className = 'phoca-tree__folder';
            icon.setAttribute('aria-hidden', 'true');
            anchor.prepend(icon);

            if (childList) {
                childList.classList.add('phoca-tree__children');
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'phoca-tree__toggle';
                button.setAttribute('data-category-title', anchor.textContent.trim());
                button.setAttribute('aria-expanded', 'false');
                labelBranchButton(button, false, button.getAttribute('data-category-title'));
                item.insertBefore(button, anchor);
                childList.hidden = true;

                button.addEventListener('click', () => {
                    setOpen(item, button, childList, button.getAttribute('aria-expanded') !== 'true');
                });
            }

            let state = {};
            try {
                state = JSON.parse(item.getAttribute('data-jstree') || '{}');
            } catch (error) {
                state = {};
            }

            if (state.selected) {
                item.classList.add('phoca-tree__item--current');
                anchor.setAttribute('aria-current', 'page');
            }

            if (state.opened && childList) {
                const button = item.querySelector(':scope > .phoca-tree__toggle');
                setOpen(item, button, childList, true);
            }

            if (state.opened || state.selected) {
                let parent = item.parentElement.closest('li');
                while (parent) {
                    const parentList = Array.from(parent.children).find((child) => child.tagName === 'UL');
                    const parentButton = Array.from(parent.children).find((child) => child.classList.contains('phoca-tree__toggle'));
                    if (parentList && parentButton) {
                        parentList.classList.add('phoca-tree__children');
                        setOpen(parent, parentButton, parentList, true);
                    }
                    parent = parent.parentElement.closest('li');
                }
            }
        });
    };

    const start = () => {
        document.querySelectorAll('.phoca-tree--interactive').forEach(initialize);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }

    window.PhocaTree = { initialize };
})();
