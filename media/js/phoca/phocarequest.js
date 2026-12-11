/*
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

// Set the HTML content of every element matching the selector.
function phSetRequestHtml(selector, html) {
	document.querySelectorAll(selector).forEach(function(element) {
		element.innerHTML = html;
	});
}

// Serialize successful form controls in the same URL-encoded format used by the requests.
function phSerializeRequestForm(form) {
	const formData = new FormData(form);
	const formValues = new URLSearchParams();

	formData.forEach(function(value, name) {
		if (typeof value === 'string') {
			formValues.append(name, value);
		}
	});

	return formValues.toString();
}

function phShowModal(element, options) {

	var phParams = Joomla.getOptions('phParamsPC');

	if (phParams['theme'] == 'uikit') {

		UIkit.modal(element, options);
		UIkit.modal(element).show();
	} else {
		var modal = new bootstrap.Modal(element, options);
		modal.show();
	}

}

/**
 * Hides a modal element using the active Phoca Cart UI framework (UIkit or Bootstrap).
 * @param {HTMLElement|null} element Target modal element
 */
function phHideModal(element) {
	if (!element) {
		return;
	}

	var phParams = Joomla.getOptions('phParamsPC') || {};

	if (phParams['theme'] == 'uikit') {
		if (typeof UIkit !== 'undefined' && UIkit.modal) {
			UIkit.modal(element).hide();
		}
	} else {
		if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
			var modal = bootstrap.Modal.getOrCreateInstance(element);
			modal.hide();
		}
	}
}

function phAppendContainerRequest() {
	if (document.querySelector('#phContainerRequest') === null) {
		let container = document.createElement('div');
		container.id = 'phContainerRequest';
		document.body.appendChild(container);
	}
	else {
		// phContainerRequest exists
	}

}

/* All popups can share one the same container but Quick View can be displayed together with another popup
 * so it must have own container
 */
function phAppendContainerRequestQickView() {
	if (document.querySelector('#phContainerRequestQuickView') === null) {
		let container = document.createElement('div');
		container.id = 'phContainerRequestQuickView';
		document.body.appendChild(container);
	}
	else {
		// phContainerRequest exists
	}

}

function phDoRequestSuccess(data, options) {


	if (options['type'] == 'cart') {
		/* Add to cart, update cart */
		phSetRequestHtml(options['class'], data.item);
		phSetRequestHtml(options['class'] + "Count", data.count);
		phSetRequestHtml(options['class'] + "Total", data.total);

		const hasOpcRefresh = Number(options['view']) === 1
			&& data.opc
			&& data.opc.sections
			&& Object.keys(data.opc.sections).length > 0;
		if (hasOpcRefresh) {
			document.dispatchEvent(new CustomEvent('phoca:checkout:externalAdd', { detail: data.opc }));
		}

		if (options['pos'] == 1) {
			var phUrlPos 	= phAddSuffixToUrl(window.location.href, 'format=raw');
			var phDataInput = phPosCurrentData("main.input");
			phDoSubmitFormUpdateInputBox(phDataInput, phUrlPos);// refresh input box
			phSetRequestHtml(".ph-pos-message-box", data.message);// clear message box
			phPosManagePage();
		}

		if (options['method'] == 2) {
			phAppendContainerRequest();
			phSetRequestHtml("#phContainerRequest", data.popup);
			//j Query("#phAddToCartPopup").modal();
			//var modal = new bootstrap.Modal(document.getElementById("phAddToCartPopup"), {});
			//modal.show();
			phShowModal(document.getElementById("phAddToCartPopup"), {});

		}

		if (options['method'] == 1) {
			// If no popup is displayed we can reload the page when we are in specific view. If popup, this will be done when clicking continue
			if (options['view'] == 1 && !hasOpcRefresh) {
				startFullOverlay(1);
				setTimeout(function() {location.reload();}, 1);
			}
		}



	} else if (options['type'] == 'compare') {
		/* Comparison Add, Remove */
		phSetRequestHtml(".phItemCompareBox", data.item);
		phSetRequestHtml(".phItemCompareBoxCount", data.count);
		if (options['method'] == 2) {

			phAppendContainerRequest();
			phSetRequestHtml("#phContainerRequest", data.popup);

			if (options['task'] == "add") {
				//j Query("#phAddToComparePopup").modal();
				//var modal = new bootstrap.Modal(document.getElementById("phAddToComparePopup"), {});
				//modal.show();
				phShowModal(document.getElementById("phAddToComparePopup"), {});
			} else if (options['task'] == "remove") {
				//j Query("#phRemoveFromComparePopup").modal();
				//var modal = new bootstrap.Modal(document.getElementById("phRemoveFromComparePopup"), {});
				//modal.show();
				phShowModal(document.getElementById("phRemoveFromComparePopup"), {});
			}

		}
		if (options['method'] == 1) {
			// If no popup is displayed we can reload the page when we are in specific view. If popup, this will be done when clicking continue
			if (options['view'] == 1) {
				startFullOverlay(1);
				setTimeout(function() {location.reload();}, 1);
			}
		}
	} else if (options['type'] == 'wishlist') {
		/* Wishlist Add, Remove */
		phSetRequestHtml(".phItemWishListBox", data.item);
		phSetRequestHtml(".phItemWishListBoxCount", data.count);
		if (options['method'] == 2) {
			phAppendContainerRequest();
			phSetRequestHtml("#phContainerRequest", data.popup);
			if (options['task'] == "add") {
				//j Query("#phAddToWishListPopup").modal();
				//var modal = new bootstrap.Modal(document.getElementById("phAddToWishListPopup"), {});
				//modal.show();
				phShowModal(document.getElementById("phAddToWishListPopup"), {});
			} else if (options['task'] == "remove") {
				//j Query("#phRemoveFromWishListPopup").modal();
				//var modal = new bootstrap.Modal(document.getElementById("phRemoveFromWishListPopup"), {});
				//modal.show();
				phShowModal(document.getElementById("phRemoveFromWishListPopup"), {});
			}

		}
		if (options['method'] == 1) {
			// If no popup is displayed we can reload the page when we are in specific view. If popup, this will be done when clicking continue
			if (options['view'] == 1) {
				startFullOverlay(1);
				setTimeout(function() {location.reload();}, 1);
			}
		}
	} else if (options['type'] == 'quickview') {
		/* Quick View */

		document.querySelectorAll(".phjItemQuick.phjProductAttribute").forEach(function(element) {
			element.remove();// Clear attributes from dom when ajax reload
		});
		//j Query("body").append(j Query("#phContainer"));
		phAppendContainerRequestQickView();
		phSetRequestHtml("#phContainerRequestQuickView", data.popup);
		//j Query("#phContainer").html(data.popup);
		//j Query("body").append(j Query("#phQuickViewPopup"));
		//j Query("#phQuickViewPopup").modal();
		//var modal = new bootstrap.Modal(document.getElementById("phQuickViewPopup"), {});
		//modal.show();
		phShowModal(document.getElementById("phQuickViewPopup"), {});
		/*if (options['load_chosen'] > 0) {
			j Query('select').chosen('destroy').chosen({disable_search_threshold : 10,allow_single_deselect : true});
		}*/
		phChangeAttributeType('ItemQuick');

		if (options['quantity_input_spinner'] > 0 && window.PhocaQuantitySpinner) {
			window.PhocaQuantitySpinner.init(document.getElementById("phQuickViewPopup"), options['quantity_input_spinner']);
		}
	} else if (options['type'] == 'changedata') {


		/* Change Image */
		if( data.item.image !== undefined && data.item.image !== '' ) {


			if (options['method_image'] == 2) {
				var phProductImg	= '.phjProductImage' + options["id_item_name"];
				var phProductSource	= '.phjProductSource' + options["id_item_name"];// Webp source
				var phProductHref	= '.phjProductHref' + options["id_item_name"] + '.phImageGalleryHref';


				// New image found - change to new image
				document.querySelectorAll(phProductHref).forEach(function(element) { element.setAttribute('href', data.item.image); });
				document.querySelectorAll(phProductImg).forEach(function(element) { element.setAttribute('src', data.item.image); });
				document.querySelectorAll(phProductSource).forEach(function(element) { element.setAttribute('srcset', data.item.image); });//webp
			}
		}

		/* Change Price */
		if( data.item.price !== undefined ) {
			phSetRequestHtml(options["id_item_price"], data.item.price);
			// Change also Gift voucher if displayed
			phSetRequestHtml(options["id_item_price_gift"], data.item.priceitems.bruttoformat);

		}

		/* Change ID (SKU, EAN, ...) */
		if( data.item.id !== undefined ) {
			phSetRequestHtml(options["id_item_id"], data.item.id);
		}

		if( data.item.stock !== undefined ) {
			if (options['method_stock'] == 1) {

				//if (data.item.stockvalue < 1) {
				if (data.item.hideaddtocart == 1) {
					//j Query(phProductAddToCart).hide();';
					document.querySelectorAll(options["product_add_to_cart_item"]).forEach(function(element) { element.style.visibility = 'hidden'; });
					document.querySelectorAll(options["product_add_to_cart_item_icon"]).forEach(function(element) { element.style.display = 'none'; });

				} else {
					//j Query(phProductAddToCart).show();';
					document.querySelectorAll(options["product_add_to_cart_item"]).forEach(function(element) { element.style.visibility = 'visible'; });
					document.querySelectorAll(options["product_add_to_cart_item_icon"]).forEach(function(element) { element.style.display = 'block'; });
				}
			}

			phSetRequestHtml(options["id_item_stock"], data.item.stock);
		}

	} /*else if (options['type'] == 'changeprice') {
		/* Change Price *//*
		j Query(options["id_item"]).html(data.item);
	}  else if (options['type'] == 'changeid') {
		/* Change ID (SKU, EAN, ...) *//*
		j Query(options["id_item"]).html(data.item);
	} else if (options['type'] == 'changestock') {
		/* Change Stock *//*


		if (options['method'] == 1) {

			if (data.stock < 1) {
            	//j Query(phProductAddToCart).hide();';
            	j Query(options["product_add_to_cart_item"]).css('visibility', 'hidden');
            	j Query(options["product_add_to_cart_item_icon"]).css('display', 'none');

            } else {
            	//j Query(phProductAddToCart).show();';
            	j Query(options["product_add_to_cart_item"]).css('visibility', 'visible');
            	j Query(options["product_add_to_cart_item_icon"]).css('display', 'block');
            }
		}

		j Query(options["id_item"]).html(data.item);
	}*/
}

function phDoRequestError(data, options) {

	if (options['type'] == 'cart') {
		/* Add to cart, update cart */

		if (options['pos'] == 1) {
			phSetRequestHtml(".ph-pos-message-box", data.error);// clear message box
			phPosManagePage();
		}

		if (options['method'] != 2) {
			phSetRequestHtml(".phItemCartBox", data.error);
		}

		if (options['method'] == 2) {
			phAppendContainerRequest();
			phSetRequestHtml("#phContainerRequest", data.popup);
			//j Query("#phAddToCartPopup").modal();
			//var modal = new bootstrap.Modal(document.getElementById("phAddToCartPopup"), {});
			//modal.show();
			phShowModal(document.getElementById("phAddToCartPopup"), {});


		}

		if (options['method'] == 1) {
			// If no popup is displayed we can reload the page when we are in specific view. If popup, this will be done when clicking continue
			if (options['view'] == 1) {
				startFullOverlay(1);
				setTimeout(function() {location.reload();}, 1);
			}
		}
	}
}

function phDoSubmitFormAddToCart(sFormData) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['addToCartMethod']) || 0;

	if (method <= 0 || !phVars['urlAddToCart']) {
		return;
	}

	const options = {
		view: Number(phParams['isCheckoutView']) || 0,
		method: method,
		task: 'add',
		type: 'cart',
		class: phParams['addToCartClass'],
		pos: Number(phVars['isPOS']) || 0
	};

	return phDoRequestMethods(phVars['urlAddToCart'], sFormData, options);
}

function phDoSubmitFormUpdateCart(sFormData) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['updateCartMethod']) || 0;

	if (!phVars['urlUpdateCart']) {
		return;
	}

	const options = {
		view: Number(phParams['isCheckoutView']) || 0,
		method: method,
		task: 'update',
		type: 'cart',
		class: phParams['updateCartClass'],
		pos: Number(phVars['isPOS']) || 0
	};

	return phDoRequestMethods(phVars['urlUpdateCart'], sFormData, options);
}

function phSubmitRequestForm(formId, url, options) {
	const form = document.getElementById(formId);
	if (!form || !url) {
		return;
	}

	return phDoRequestMethods(url, phSerializeRequestForm(form), options);
}

function phItemCompareBoxFormAjax(phItemId) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['addCompareMethod']) || 0;

	if (method <= 0) {
		return;
	}

	return phSubmitRequestForm(phItemId, phVars['urlAddToCompare'], {
		view: Number(phParams['isComparisonView']) || 0,
		method: method,
		task: 'add',
		type: 'compare'
	});
}

function phItemRemoveCompareFormAjax(phItemId) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['addCompareMethod']) || 0;

	if (method <= 0) {
		return;
	}

	return phSubmitRequestForm(phItemId, phVars['urlRemoveFromCompare'], {
		view: Number(phParams['isComparisonView']) || 0,
		method: method,
		task: 'remove',
		type: 'compare'
	});
}

function phItemWishListBoxFormAjax(phItemId) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['addWishlistMethod']) || 0;

	if (method <= 0) {
		return;
	}

	return phSubmitRequestForm(phItemId, phVars['urlAddToWishList'], {
		view: Number(phParams['isWishlistView']) || 0,
		method: method,
		task: 'add',
		type: 'wishlist'
	});
}

function phItemRemoveWishListFormAjax(phItemId) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const method = Number(phParams['addWishlistMethod']) || 0;

	if (method <= 0) {
		return;
	}

	return phSubmitRequestForm(phItemId, phVars['urlRemoveFromWishList'], {
		view: Number(phParams['isWishlistView']) || 0,
		method: method,
		task: 'remove',
		type: 'wishlist'
	});
}

function phItemQuickViewBoxFormAjax(phItemId) {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	const phParams = Joomla.getOptions('phParamsPC') || {};

	return phSubmitRequestForm(phItemId, phVars['urlQuickView'], {
		view: '',
		method: '',
		task: '',
		type: 'quickview',
		quantity_input_spinner: Number(phParams['quantityInputSpinner']) || 0
	});
}


/*
 * type ... compare
 * view ... is compare view or not
 * task ... add/remove
 * method ... popup method: no ajax, ajax without popup, ajax with popup
 * url ... ajax url
 * data ... ajax data
 */
/*
function phDoRequestMethods(url, data, options) {

	
	console.log(url);
	j Query.ajax({
		type: "POST",
		url: url,
		async: "false",
		cache: "false",
		data: data,
		dataType:"JSON",
		success: function(data){

			console.log(data);
			if (data.status == 1){
				phDoRequestSuccess(data, options);
		   	} else if (data.status == 0){
				phDoRequestError(data, options);
			} else {
				// No change
		   	}
		}
	})
	return false;
}
*/
function phDoRequestMethods(url, data, options) {
	const request = new XMLHttpRequest();
	request.open("POST", url, false);
	request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
	request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
	request.send(data);

	if (request.status >= 200 && request.status < 300) {
		let response;
		try {
			response = JSON.parse(request.responseText);
		} catch (error) {
			console.error("AJAX error:", "parsererror", error);
			console.error("Status code:", request.status);
			console.error("Response text:", request.responseText);
			return false;
		}
		if (response && response.status == 1) {
			phDoRequestSuccess(response, options);
		} else if (response && response.status == 0) {
			phDoRequestError(response, options);
		}
	} else {
		console.error("AJAX error:", request.statusText, request.status);
		console.error("Status code:", request.status);
		console.error("Response text:", request.responseText);
	}

	return false;
}


// ------
// Events
// ------
function phInitializeRequestEvents() {

	/* Compare, wishlist and quick view actions */
	document.addEventListener("click", function(e) {
		const button = e.target.closest(".ph-js-request-submit");
		if (!button) {
			return;
		}

		const type = button.getAttribute("data-request-type");
		const task = button.getAttribute("data-request-task");
		const method = Number(button.getAttribute("data-method")) || 0;
		const formId = button.getAttribute("data-form-id");
		const handlers = {
			compare: {
				add: window.phItemCompareBoxFormAjax,
				remove: window.phItemRemoveCompareFormAjax
			},
			wishlist: {
				add: window.phItemWishListBoxFormAjax,
				remove: window.phItemRemoveWishListFormAjax
			},
			quickview: {
				add: window.phItemQuickViewBoxFormAjax
			}
		};
		const urls = {
			compare: {
				add: 'urlAddToCompare',
				remove: 'urlRemoveFromCompare'
			},
			wishlist: {
				add: 'urlAddToWishList',
				remove: 'urlRemoveFromWishList'
			},
			quickview: {
				add: 'urlQuickView'
			}
		};

		if (type !== "quickview" && method <= 0) {
			return;
		}

		const handler = handlers[type] && handlers[type][task];
		const urlKey = urls[type] && urls[type][task];
		const phVars = Joomla.getOptions('phVarsPC') || {};
		const form = formId ? document.getElementById(formId) : null;

		if (!form || !urlKey || !phVars[urlKey]) {
			console.error("Cannot submit Phoca Cart action: missing form or request URL.", {
				type: type,
				task: task,
				formId: formId
			});
			return;
		}

		if (typeof handler !== "function") {
			console.error("Phoca Cart request handler is unavailable.", {
				type: type,
				task: task
			});
			return;
		}

		e.preventDefault();
		handler(formId);
	});

	/* Add to cart, update cart */
	// :: EVENT (SUBMIT) Item View
	//j Query(".phItemCartBoxForm").on(\'submit\', function (e) {// Not working when form is added by ajax
	document.addEventListener("submit", function(e) {
		if (!e.target.matches("form.phItemCartBoxForm")) {
			return;
		}

		const phParams = Joomla.getOptions('phParamsPC') || {};
		if (Number(phParams['addToCartMethod']) > 0 && typeof phDoSubmitFormAddToCart === "function") {
			e.preventDefault();
			var sFormData = phSerializeRequestForm(e.target);
			phDoSubmitFormAddToCart(sFormData);
		}
	});

	/* Update cart  only in POS */
	// ::EVENT (CLICK) Change Layout Type Clicking on Grid, Gridlist, List
	document.addEventListener("click", function(e) {
		let button = e.target.closest("#ph-pc-pos-site form.phItemCartUpdateBoxForm button");
		if (!button) {
			return;
		}

		if (typeof phDoSubmitFormUpdateCart === "function") {
			e.preventDefault();
			var sForm = button.closest("form");// Find in which form the right button was clicked
			var phAction = button.value;
			var sFormData = phSerializeRequestForm(sForm) + "&action=" + encodeURIComponent(phAction);
			phDoSubmitFormUpdateCart(sFormData);
		}
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializeRequestEvents);
} else {
	phInitializeRequestEvents();
}
