/*
 * Phoca Attribute
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */

/* SELECT BOXES */
/* Changes Selects to color or image attributes*/

function phGetAttributeData(element, attributeName) {
	return element.getAttribute('data-' + attributeName);
}

function phGetFormValues(form, selector) {
	const values = [];
	form.querySelectorAll(selector).forEach(function(element) {
		if (!element.name || element.disabled || ((element.type === 'checkbox' || element.type === 'radio') && !element.checked)) {
			return;
		}
		if (element.tagName === 'SELECT' && element.multiple) {
			Array.from(element.selectedOptions).forEach(function(option) {
				values.push(encodeURIComponent(element.name) + '=' + encodeURIComponent(option.value));
			});
		} else {
			values.push(encodeURIComponent(element.name) + '=' + encodeURIComponent(element.value));
		}
	});
	return values.join('&');
}

function phChangeAttributeType(typeView) {

	typeView = typeof typeView !== 'undefined' ? '.phj' + typeView : '';
	let phProductAttribute = typeView + '.phjProductAttribute';// Find all select boxes which should be transformed to color or image
	let phCleanAttribute = typeView + '.phjCleanAttribute';// Clean previously transformed select boxes in case of ajax reload

	document.querySelectorAll(phCleanAttribute).forEach(function(element) {
		element.remove();
	});

	document.querySelectorAll(phProductAttribute).forEach(function(attributeElement) {

		let phClass = '';
		let phClassId = '';

		let attributeIdName = phGetAttributeData(attributeElement, 'attribute-id-name');
		let phSelectNameId = '#phItemAttribute' + attributeIdName;
		let phSelectNameIdT = '#phItemHiddenAttribute' + attributeIdName;
		let phSelectNameIdB = '#phItemBoxAttribute' + attributeIdName;
		let phSelectElement = document.querySelector(phSelectNameId);
		let phType = phGetAttributeData(attributeElement, 'attribute-type');// Type of attribute
		let phTypeView = phGetAttributeData(attributeElement, 'type-view');// Type of view, e.g. ItemQuickView is reloaded by ajax
		let phRequired = phGetAttributeData(attributeElement, 'required');// Whether the attribute is required

		if (phType == 3) {
			phClass = 'phSelectBoxImage';// Image
		} else if (phType == 2) {
			phClass = 'phSelectBoxButton';// Color
		} else if (phType == 13) {
			phClass = 'phSelectBoxText';// Text
		}

		// Transform only attributes which are select box image - 3 or select box color - 2
		if (phClass != '' && phSelectElement) {

			phClassId = phSelectNameIdT + ' .' + phClass;
			let phSelectName = phSelectElement.getAttribute('name');
			let phHiddenEl = document.createElement('input');
			phHiddenEl.type = 'hidden';
			phHiddenEl.name = phSelectName;
			phHiddenEl.value = phSelectElement.value;
			phSelectElement.insertAdjacentElement('afterend', phHiddenEl);

			// ON START DISPLAY OR HIDE
			// j Query(phSelectNameId).hide();
			// j Query(phSelectNameIdB).hide();
			// Cannot be hidden because of html5 required field and its message
			// Hide select box even its chosen alternative
			let hiddenAttributeElement = document.querySelector(phSelectNameIdT);
			let attributeBoxElement = document.querySelector(phSelectNameIdB);
			if (hiddenAttributeElement) {
				hiddenAttributeElement.style.display = 'block';
			}
			if (attributeBoxElement) {
				attributeBoxElement.style.display = 'visible';
				attributeBoxElement.style.position = 'absolute';
				attributeBoxElement.style.clip = 'rect(0,0,0,0)';
				attributeBoxElement.classList.add('phj' + phTypeView, 'phjCleanAttribute');
			}

			// ON START TRANSFORM
			phSelectElement.querySelectorAll('option').forEach(function(option) {

				/* Do not display default value (empty value), can be set by clicking back from other value */
				if (option.value != '') {

					let phSBtn = document.createElement('div');
					phSBtn.className = phClass;
					phSBtn.setAttribute('data-value', option.value);
					phSBtn.setAttribute('data-value-alias', phGetAttributeData(option, 'value-alias'));
					phSBtn.title = option.textContent;

					if (phType == 3) {
						// Image
						let image = document.createElement('img');
						image.src = phGetAttributeData(option, 'image');
						image.alt = option.textContent;
						phSBtn.appendChild(image);
					} else if (phType == 2) {
						// Color
						let color = phGetAttributeData(option, 'color');
						phSBtn.classList.add('color-' + color.replace('#', ''));
						phSBtn.style.backgroundColor = color;
						phSBtn.innerHTML = '&nbsp;';

					} else if (phType == 13) {
						// Text j Query(this).text() - j Query(this).data('text') 
						// Suffix will be displayed in title attribute (hover) not in html
						phSBtn.innerHTML = phGetAttributeData(option, 'text');
					}

					if (option.selected) {
						phSBtn.classList.add('on');
					}

					if (hiddenAttributeElement) {
						hiddenAttributeElement.appendChild(phSBtn);
					}
				}

			});

			// Change on Click event
			document.querySelectorAll(phClassId).forEach(function(attributeButton) {
				attributeButton.addEventListener('click', function(e) {

					e.preventDefault();// Bootstrap modal (close and open again duplicates events)

					let isActive = this.classList.contains('on');
					let selectElement = document.querySelector(phSelectNameId);
					let hiddenInput = document.querySelector('input[name="' + CSS.escape(phSelectName) + '"]');

					if (isActive) {

						if (phRequired == 1) {
							e.preventDefault();// Active item cannot be unselected when the select box is required
							return false;
						}
						this.classList.remove('on');
					if (hiddenInput) {
						 hiddenInput.value = '';
					}
					if (selectElement) {
						selectElement.value = '';
						selectElement.dispatchEvent(new Event('change', { bubbles: true }));// Because of required field
					}
					} else {
						document.querySelectorAll(phClassId).forEach(function(element) {
							element.classList.remove('on');//Remove when multiple
						});
						this.classList.add('on');
						if (hiddenInput) {
							hiddenInput.value = phGetAttributeData(this, 'value');
						}
						if (selectElement) {
							selectElement.value = phGetAttributeData(this, 'value');
							selectElement.dispatchEvent(new Event('change', { bubbles: true }));// Because of required field
						}
					}
				});
			});

		}

	});
}

function phAjaxChangeAttributeData(phProductId, phTypeView, phDataA1, phDataA2){

	const phParams = Joomla.getOptions('phParamsPC');
	const phVars = Joomla.getOptions('phVarsPC');
	let phUrl = phVars['urlCheckoutChangeData'];
    let phOptions = [];
    phOptions["id"] = phProductId;
    phOptions["id_item_price"] = "#phItemPriceBox" + phTypeView + phProductId;
	phOptions["id_item_price_gift"] = "#phItemPriceGiftBox" + phTypeView + phProductId;
    phOptions["id_item_stock"] = "#phItemStockBox" + phTypeView + phProductId;
	phOptions["id_item_id"] = "#phItemIdBox" + phTypeView + phProductId;
	phOptions["id_item_name"] = "V" + phTypeView + 'P' + phProductId;
    phOptions["product_add_to_cart_item"] = ".phProductAddToCart" + phTypeView + phProductId;// display or hide add to cart button
    phOptions["product_add_to_cart_item_icon"] = ".phProductAddToCartIcon" + phTypeView + phProductId;// display or hide add to cart icon
	phOptions["view"] = phTypeView;
	phOptions["method_price"] = phParams['dynamicChangePrice'];
	phOptions["method_stock"] = phParams['dynamicChangeStock'];
	phOptions["method_id"] = phParams['dynamicChangeId'];
	phOptions["method_image"] = phParams['dynamicChangeImage'];
	phOptions["task"] = "change";
	phOptions["type"] = "changedata";
	if (phTypeView == 'ItemQuick' || phTypeView == 'Pos' || phTypeView == 'Item') {
		phOptions["class"] = 'ph-item-data-box';
	} else {
		phOptions["class"] = 'ph-category-data-box';// Category, Items
	}
	let phData = 'id=' + phOptions["id"] + '&' + phDataA1 + '&' + phDataA2 + '&' + 'class=' + phOptions["class"] + '&' + 'typeview=' + phOptions["view"];
    phDoRequestMethods(phUrl, phData, phOptions);
}

function phSetAttributeUrl(phSetValueByUser) {

	const phParams = Joomla.getOptions('phParamsPC');
	const phVars = Joomla.getOptions('phVarsPC');

	if (phParams['dynamicChangeUrlAttributes'] != 1) {
		return false;
	}

	if (phVars['view'] != 'item') {
		return false;
	}

	let phHash = location.hash;
	phHash = phReplaceAll('#', '', phHash)
	let phHashParams = phUrlDeParam(phHash);// phocacartfilter.js //j Query.deparam(phHash);
	let phProductAttribute = '.phjProductAttribute';
	let phHashNew = '';
	let phTypeView = '';
	let phProductId = '';

	// Change base64 return url - add attribute suffix to the URL so when products will be added to cart without running ajax
	// then it will be redirected back to the site with selected attribute
	let attributeForm = document.querySelector(phProductAttribute)?.closest('form');
	let attributeFormReturn = attributeForm ? attributeForm.querySelector('input[name="return"]') : null;
	let attributeFormReturnValue = '';
	if (attributeFormReturn && attributeFormReturn.value != '') {
		attributeFormReturnValue = Base64.decode(attributeFormReturn.value);
	}

	// Find all attributes in Item View
	document.querySelectorAll(phProductAttribute).forEach(function(attributeElement) {

		if (phHashNew != '') {
			phHashNew = phHashNew + '&';
		}

		let attributeId = attributeElement.id;
		let attributeAlias = phGetAttributeData(attributeElement, 'alias');
		let valueAlias = '';// One value for selectbox
		let valuesAlias = '';// One or more values for checkbox
		let phSelectNameIdT = '#phItemHiddenAttribute' + phGetAttributeData(attributeElement, 'attribute-id-name');

		if (phSetValueByUser == 1) {
			// 1) Set by user

			// SELECTBOX
			let selectedOption = attributeElement.querySelector(':checked');
			if (selectedOption && phGetAttributeData(selectedOption, 'value-alias') !== null) {
				valueAlias = phGetAttributeData(selectedOption, 'value-alias');
				phHashNew = phHashNew + 'a[' + attributeAlias + ']=' + valueAlias;
			}

			// CHECKBOX
			let checkedInputs = attributeElement.querySelectorAll('input:checked');
			if (checkedInputs.length > 0 && phGetAttributeData(checkedInputs[0], 'value-alias') !== null) {
				checkedInputs.forEach(function(input) {
					if (valuesAlias != '') {
						valuesAlias = valuesAlias + ',';
					}
					valuesAlias = valuesAlias + phGetAttributeData(input, 'value-alias');
				});

				if (valuesAlias != '') {
					phHashNew = phHashNew + 'a[' + attributeAlias + ']=' + valuesAlias;
				}
			}

		} else {

			// 2) Set on document load
			if (phHashParams.a !== undefined && attributeAlias !== undefined && phHashParams.a[attributeAlias] !== undefined) {

				// 2a) Set by the URL parameters - e.g. direct link - attributes will be set on the site by the URL

				phHashNew = phHashNew + 'a[' + attributeAlias + ']=' + phHashParams.a[attributeAlias];

				let arrayValues = phHashParams.a[attributeAlias].split(",");

				if (arrayValues !== undefined || arrayValues.length != 0) {

					// clear all selected values first
					attributeElement.querySelectorAll('option').forEach(function(option) { option.selected = false; option.removeAttribute('selected'); });// Select box
					document.querySelectorAll(phSelectNameIdT + " div").forEach(function(element) { element.classList.remove('on'); }); // Select Color or Image
					attributeElement.querySelectorAll('input').forEach(function(input) { input.checked = false; input.removeAttribute('checked'); });// Check box
					attributeElement.querySelectorAll('input[type="checkbox"]').forEach(function(input) {
						if (input.parentElement) { input.parentElement.classList.remove('on'); }
					});
					const hiddenInput = document.querySelector(phSelectNameIdT + ' input[type="hidden"]');
					if (hiddenInput) { hiddenInput.value = ''; }

					arrayValues.forEach(function(value) {
						attributeElement.querySelectorAll('option[data-value-alias="' + CSS.escape(value) + '"]').forEach(function(option) {
							option.selected = true;
							option.setAttribute('selected', 'selected');
							if (hiddenInput) { hiddenInput.value = option.value; }
						});// Select box
						document.querySelectorAll(phSelectNameIdT + ' div[data-value-alias="' + CSS.escape(value) + '"]').forEach(function(element) { element.classList.add('on'); }); // Select Color or Image
						attributeElement.querySelectorAll('input[data-value-alias="' + CSS.escape(value) + '"]').forEach(function(input) {
							input.checked = true;
							input.setAttribute('checked', 'checked');// Check box
							if (input.parentElement) { input.parentElement.classList.add('on'); }
						});
					});
				}
			} else {

				// 2b) Attribute not found in URL so change the URL be values set as default (default value for attribute)

				// SELECT BOX
				let selectedOption = attributeElement.querySelector(':checked');
				if (selectedOption && phGetAttributeData(selectedOption, 'value-alias') !== null) {
					valueAlias = phGetAttributeData(selectedOption, 'value-alias');
					phHashNew = phHashNew + 'a[' + attributeAlias + ']=' + valueAlias;
				}

				// CHECKBOX
				let checkedInputs = attributeElement.querySelectorAll('input:checked');
				if (checkedInputs.length > 0 && phGetAttributeData(checkedInputs[0], 'value-alias') !== null) {
					checkedInputs.forEach(function(input) {
						if (valuesAlias != '') {
							valuesAlias = valuesAlias + ',';
						}
						valuesAlias = valuesAlias + phGetAttributeData(input, 'value-alias');
					});

					if (valuesAlias != '') {
						phHashNew = phHashNew + 'a[' + attributeAlias + ']=' + valuesAlias;
					}

				}
			}

			// Accessible in each parameter - will be used for ajax if set in parameters
			phTypeView = phGetAttributeData(attributeElement, 'type-view');
			phProductId = phGetAttributeData(attributeElement, 'product-id');
		}
	});

	// URL parameter (hash) can change the setting of attributes, if changed then ajax which changes stock, price and ID (EAN, SKU), image needs to be run
	if (phParams['dynamicChangePrice'] == 0 && phParams['dynamicChangeStock'] == 0 && phParams['dynamicChangeId'] == 0 && (phParams['dynamicChangeImage'] == 0 || phParams['dynamicChangeImage'] == 1)) {
		//Interactive change is disabled
	} else {
		let phProductGroup = '.phjAddToCartV' + phTypeView + 'P' + phProductId;
		let productGroup = document.querySelector(phProductGroup);
		let phDataA1 = productGroup ? phGetFormValues(productGroup, 'select') : '';// All Selects
		let phDataA2 = productGroup ? phGetFormValues(productGroup, 'input[type="checkbox"]') : '';// All Checkboxes
		phAjaxChangeAttributeData(phProductId, phTypeView, phDataA1, phDataA2);
	}

	// Last character &
	if (phHashNew.lastIndexOf('&') == (phHashNew.length - 1)) {
		phHashNew = phHashNew.slice(0, -1);
	}

	// Update URL after #
	if (phSetValueByUser == 0 && phHashNew != '') {
		phHashNew = '#' + phHashNew;

		// Update even form return value to be returned back with selected attribute
		if (attributeFormReturnValue != '') {
			attributeFormReturn.value = Base64.encode(attributeFormReturnValue + phHashNew);
		}
		window.history.pushState({}, "", phHashNew);
	} else if (phSetValueByUser == 1) {
		phHashNew = '#' + phHashNew;

		// Update even form return value to be returned back with selected attribute
		if (attributeFormReturnValue != '') {
			attributeFormReturn.value = Base64.encode(attributeFormReturnValue + phHashNew);
		}
		window.history.pushState({}, "", phHashNew);
	}
}

function phInitializeAttributeScript() {

	phChangeAttributeType();// Change select to color or image, change checkbox to color or image
	phSetAttributeUrl(0);// Change URL (# attributes) or change attributes by URL at start

	/* Interactive change - price, stock, ID (EAN, SKU, ...) */
	let phSelectboxA = "select.phjProductAttribute";
	//let phSelectboxASelected = phSelectboxA + ":selected";
	// Select box
	document.addEventListener('change', function(event) {
		if (!event.target.matches(phSelectboxA)) {
			return;
		}

		const phParams = Joomla.getOptions('phParamsPC');
		if (phParams['dynamicChangePrice'] == 0 && phParams['dynamicChangeStock'] == 0 && phParams['dynamicChangeId'] == 0 && (phParams['dynamicChangeImage'] == 0 || phParams['dynamicChangeImage'] == 1)) {

			// Interactive Change is disabled (ajax)
			// But interactive URL change can be enabled
			if (phParams['dynamicChangeUrlAttributes'] == 1) {
				phSetAttributeUrl(1);
			}

			return false;
		}

		//j Query(this).off("change");';
		let phTypeView = phGetAttributeData(event.target, 'type-view');
		let phProductId = phGetAttributeData(event.target, 'product-id');
		let phProductGroup = '.phjAddToCartV' + phTypeView + 'P' + phProductId;
		let productGroup = document.querySelector(phProductGroup);
		let phDataA1 = productGroup ? phGetFormValues(productGroup, 'select') : '';// All Selects
		let phDataA2 = productGroup ? phGetFormValues(productGroup, 'input[type="checkbox"]') : '';// All Checkboxes

		phAjaxChangeAttributeData(phProductId, phTypeView, phDataA1, phDataA2);
		phSetAttributeUrl(1);
	});

	/* CHECKBOXES */

	/* Display a check mark for selected visual attributes */
	let phCheckboxA = ".ph-checkbox-attribute.phjProductAttribute";
	document.addEventListener('click', function(e) {
		let attributeElement = e.target.closest(phCheckboxA);
		if (!attributeElement) { return; }

		if (e.target.tagName.toUpperCase() === "LABEL") { return;}// Prevent from twice running

		if (e.target.tagName.toUpperCase() === "IMG") { return;}// Let the checkbox input handle the label click

		 // If REQUIRED, don't allow to untick all checkboxes
		 let phRequired = phGetAttributeData(attributeElement, 'required');
		 let phCheckboxAInput = attributeElement.querySelectorAll('input[type="checkbox"]');
		 let phACheckedLength = attributeElement.querySelectorAll('input[type="checkbox"]:checked').length;

		 if (phRequired === '1' && phACheckedLength == 0) {
			 let phThisLabel = e.target.parentElement;//  checkboxes - colors, images
			 if (phThisLabel) { phThisLabel.classList.add("on"); }//  checkboxes - colors, images
			 e.preventDefault();
			 return false;
		}

		 phCheckboxAInput.forEach(function(input) {
			 let phThisLabel = input.parentElement;
			 if (input.checked) {
				 if (phThisLabel) { phThisLabel.classList.add("on"); }// Checkboxes - colors, images
			 } else {
				 if (phThisLabel) { phThisLabel.classList.remove("on"); }// Checkboxes - colors, images
			 }
		 });
	});

	/* Interactive change */
	document.addEventListener('click', function(e) {
		let attributeElement = e.target.closest(phCheckboxA);
		if (!attributeElement) { return; }

		const phParams = Joomla.getOptions('phParamsPC');

		if (phParams['dynamicChangePrice'] == 0 && phParams['dynamicChangeStock'] == 0 && phParams['dynamicChangeId'] == 0 && (phParams['dynamicChangeImage'] == 0 || phParams['dynamicChangeImage'] == 1)) {

			// Interactive Change is disabled (ajax)
			// But interactive URL change can be enabled
			if (phParams['dynamicChangeUrlAttributes'] == 1) {
				phSetAttributeUrl(1);
			}

			return;
		}

		if (e.target.tagName.toUpperCase() === "LABEL") { return;}// Prevent from twice running

		if (e.target.tagName.toUpperCase() === "IMG") { return;}// Let the checkbox input handle the label click

		let phProductId = phGetAttributeData(attributeElement, 'product-id');
		let phTypeView = phGetAttributeData(attributeElement, 'type-view');
		let phProductGroup = '.phjAddToCartV' + phTypeView + 'P' + phProductId;
		let productGroup = document.querySelector(phProductGroup);
		let phDataA1 = productGroup ? phGetFormValues(productGroup, 'select') : '';// All Selects
		let phDataA2 = productGroup ? phGetFormValues(productGroup, 'input[type="checkbox"]') : '';// All Checkboxes
		phAjaxChangeAttributeData(phProductId, phTypeView, phDataA1, phDataA2);
		phSetAttributeUrl(1);
	});

	// Gift coupon
	document.addEventListener('input', function(event) {
		if (!event.target.matches('.phAOGift')) { return; }
		let giftElement = event.target;
		let phAOType = '.' + phGetAttributeData(giftElement, 'type');

		if (phAOType == '.phAOGiftType') {

			let title = phGetAttributeData(giftElement, 'title');
			document.querySelectorAll('.phAOGiftTitle').forEach(function(element) { element.textContent = title; });
			let image = phGetAttributeData(giftElement, 'image');
			document.querySelectorAll('.phAOGiftImage').forEach(function(element) { element.setAttribute('src', image); });
			let date = phGetAttributeData(giftElement, 'date');
			document.querySelectorAll('.phAOGiftDate').forEach(function(element) { element.textContent = date; });

			let description = phGetAttributeData(giftElement, 'description');
			if (description != '') {
				description = Base64.decode(description);
			}
			document.querySelectorAll('.phAOGiftDescription').forEach(function(element) { element.innerHTML = description; });

			let className = phGetAttributeData(giftElement, 'class-name');
			document.querySelectorAll(phAOType).forEach(function(element) { element.setAttribute('class', 'phAOGiftType ph-gift-voucher-box ' + className); });

		} else {
			document.querySelectorAll(phAOType).forEach(function(element) { element.textContent = giftElement.value; });
		}
	});

}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializeAttributeScript);
} else {
	phInitializeAttributeScript();
}
