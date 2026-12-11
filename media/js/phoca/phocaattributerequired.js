/*
 * Phoca Attribute Required
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
 
/* CHECKBOXES */ 
 
/* Check if attribute is required (non standard attribute: not select but image checkboxes)
 * Image checkboxes cannot be checked by HTML5
 * The check must be done manually per javascript
 * There are different functions for different views because views can be in conflict - itemquick loaded in category
 */

function phSetRequiredAttributeCheckboxes(button, viewClass) {
	const form = button.closest('form');
	if (!form) {
		return;
	}

	form.querySelectorAll('.checkbox-group.required input[type="checkbox"]').forEach(function(checkbox) {// 1
		const attributeGroup = checkbox.closest('.checkbox-group');
		const attributeGroupId = attributeGroup ? attributeGroup.getAttribute('id') : null;// 2
		if (!attributeGroupId) {
			return;
		}

		const attributeGroupItems = document.querySelectorAll('.phjAddToCart.' + viewClass + ' #' + CSS.escape(attributeGroupId) + ' input[type="checkbox"]');// 3
		let hasCheckedItem = false;

		attributeGroupItems.forEach(function(attributeGroupItem) {
			attributeGroupItem.required = true;
			if (attributeGroupItem.checked) {
				hasCheckedItem = true;
			}
		});

		if (hasCheckedItem) {
			attributeGroupItems.forEach(function(attributeGroupItem) {
				attributeGroupItem.required = false;
			});
		}
	});
}

document.addEventListener('click', function(event) {
	const button = event.target.closest('.phjAddToCart.phjItem button[type="submit"]');
	if (button) {
		phSetRequiredAttributeCheckboxes(button, 'phjItem');
	}
});

document.addEventListener('click', function(event) {
	const button = event.target.closest('.phjAddToCart.phjCategory button[type="submit"]');
	if (button) {
		phSetRequiredAttributeCheckboxes(button, 'phjCategory');
	}
});

document.addEventListener('click', function(event) {
	const button = event.target.closest('.phjAddToCart.phjItems button[type="submit"]');
	if (button) {
		phSetRequiredAttributeCheckboxes(button, 'phjItems');
	}
});

document.addEventListener('click', function(event) {
	const button = event.target.closest('.phjAddToCart.phjItemQuick button[type="submit"]');
	if (button) {
		phSetRequiredAttributeCheckboxes(button, 'phjItemQuick');
	}
});

document.addEventListener('click', function(event) {
	const button = event.target.closest('.phjAddToCart.phjPos button[type="submit"]');
	if (button) {
		phSetRequiredAttributeCheckboxes(button, 'phjPos');
	}
});
