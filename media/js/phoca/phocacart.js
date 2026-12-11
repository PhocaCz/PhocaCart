/*
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

let phPageRequestController = null;
let phPageRequestTimer = null;
let phPageRequestSequence = 0;
const phPagePartRequestControllers = new Map();

function phRemoveUrlParameter(param, url) {
	let rtn = url.split("?")[0];
	//let param;
	let params_arr = [];
	let queryString = (url.indexOf("?") !== -1) ? url.split("?")[1] : "";
	if (queryString !== "") {
	   params_arr = queryString.split("&");
	   for (let i = params_arr.length - 1; i >= 0; i -= 1) {
		  let paramV = params_arr[i].split("=")[0];
		  if (paramV === param) {
			 params_arr.splice(i, 1);
		  }
	   }
	   rtn = rtn + "?" + params_arr.join("&");
	}
	return rtn;
 }

/**
 * Scrolls to the system message container (#ph-msg-ns parent) when present,
 * or to the requested target using the legacy animation mode.
 * @param {string} targetId Element ID to scroll to when no message box is shown
 * @param {number|string} animation 0 for instant, 1 for 1500 ms, 2 for 1000 ms
 */
function phScrollToElement(targetId, animation) {
	console.log(animation);

    const DURATIONS = { 1: 2000, 2: 1500 };
    const duration = DURATIONS[Number(animation)] || 0;

    // Target: ph-msg-ns takes precedence over targetId
    const msg = document.getElementById('ph-msg-ns');
    const target = (msg && msg.parentElement) || (targetId && document.getElementById(targetId));
    if (!target) {
        return;
    }

    const startTop = window.scrollY;
    const targetTop = target.getBoundingClientRect().top + startTop;

    // 'instant' ignores the CSS scroll-behavior: smooth
    function jumpTo(top) {
        window.scrollTo({ top: top, left: 0, behavior: 'instant' });
    }

    // Smooth motion, deceleration only near the end (exponent 2 = mild, 3 = medium)
    function easeOut(t) {
        return 1 - Math.pow(1 - t, 2);
    }

    // No animation requested, or already at the target: jump directly
    if (duration === 0 || Math.abs(targetTop - startTop) < 1) {
        jumpTo(targetTop);
        return;
    }

    // Prevent the browser from restoring the scroll position and overriding the animation
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    let startTime = null;

    function step(timestamp) {
        if (startTime === null) {
            startTime = timestamp;
        }
        const progress = Math.min((timestamp - startTime) / duration, 1);
        jumpTo(startTop + (targetTop - startTop) * easeOut(progress));

        if (progress < 1) {
            requestAnimationFrame(step);
        }
    }

    requestAnimationFrame(step);
}


/**
 * Returns a modal's content body using the active Phoca Cart UI framework.
 * @param {HTMLElement|null} modalElement Target modal element
 * @returns {HTMLElement|null}
 */
function phGetModalBody(modalElement) {
	if (!modalElement) {
		return null;
	}

	const phParams = Joomla.getOptions('phParamsPC') || {};
	const selector = phParams['theme'] === 'uikit' ? '.uk-modal-body' : '.modal-body';
	return modalElement.querySelector(selector);
}


function startOverlay(outputDiv) {

	const outputElement = document.querySelector(outputDiv);
	if (!outputElement) {
		return;
	}
	const existingOverlay = outputElement.querySelector('#phOverlayDiv');
	if (existingOverlay) {
		if (existingOverlay._phOverlayTimer) {
			clearTimeout(existingOverlay._phOverlayTimer);
		}
		existingOverlay.style.display = 'block';
		existingOverlay.dataset.phocaStartedAt = Date.now();
		existingOverlay.style.opacity = '0.7';
		return;
	}

	const phOverlay = document.createElement('div');
	phOverlay.id = 'phOverlayDiv';
	phOverlay.innerHTML = '<div id="phLoaderFull"> </div>';
	phOverlay.dataset.phocaStartedAt = Date.now();
	outputElement.appendChild(phOverlay);
	phOverlay.style.display = 'block';
	phOverlay.style.opacity = '0';
	requestAnimationFrame(function() {
		phOverlay.style.transition = 'opacity 400ms';
		phOverlay.style.opacity = '0.7';
	});

}

function startFullOverlay(phA) {
	if (phA == 2) {

	} else {
		const phOverlay = document.createElement('div');
		phOverlay.id = 'phOverlay';
		phOverlay.innerHTML = '<div id="phLoaderFull"> </div>';
		document.body.appendChild(phOverlay);
		phOverlay.style.display = 'block';
		phOverlay.style.opacity = '0';
		requestAnimationFrame(function() {
			phOverlay.style.transition = 'opacity 400ms';
			phOverlay.style.opacity = '1';
		});

	}

}

function stopOverlay() {
	document.querySelectorAll('#phOverlay, #phOverlayDiv').forEach(function(phOverlay) {
		if (phOverlay._phOverlayTimer) {
			clearTimeout(phOverlay._phOverlayTimer);
		}
		phOverlay.style.transition = 'opacity 400ms';
		phOverlay.style.opacity = '0';
		phOverlay._phOverlayTimer = setTimeout(function() {
			phOverlay.remove();
		}, 400);
	});
}

function phSerializeCartForm(form) {
	const formData = new FormData(form);
	const formValues = new URLSearchParams();
	formData.forEach(function(value, name) {
		if (typeof value === 'string') {
			formValues.append(name, value);
		}
	});
	return formValues.toString();
}

function phRemoveParamFromUrl(key, sourceURL) {
    let rtn = sourceURL.split("?")[0],
        param,
        params_arr = [],
        queryString = (sourceURL.indexOf("?") !== -1) ? sourceURL.split("?")[1] : "";
    if (queryString !== "") {
        params_arr = queryString.split("&");
        for (let i = params_arr.length - 1; i >= 0; i -= 1) {
            param = params_arr[i].split("=")[0];
            if (param === key) {
                params_arr.splice(i, 1);
            }
        }
        rtn = rtn + "?" + params_arr.join("&");
    }
    return rtn;
}

function phUpdatePageAndParts(url, source, updateHistory = true) {

	const phVars 		= Joomla.getOptions('phVarsPC');
	const phParamsS 	= Joomla.getOptions('phParamsModPhocacartSearch');
	const phParamsF 	= Joomla.getOptions('phParamsModPhocacartFilter');
	let ds = '/';
	if (phVars['basePath'] == 'undefined' || phVars['basePath'] == '') {
		ds = '';
	}

	const rawUrl = new URL(url || window.location.pathname, window.location.href);
	if (updateHistory) {
		window.history.pushState({}, "", rawUrl.pathname + rawUrl.search + rawUrl.hash);
	}
	rawUrl.searchParams.set('format', 'raw');
	const urlMain = rawUrl.pathname + rawUrl.search + rawUrl.hash;

	// Remove possible conflict params in URL 
	let urlModule	= phRemoveParamFromUrl('option', urlMain);
	urlModule		= phRemoveParamFromUrl('view', urlModule);
	urlModule 		= phRemoveParamFromUrl('module', urlModule);

	urlModule = urlModule.substring(urlModule.indexOf('?') + 1);

	let urlSearchModule = phVars['basePath'] + ds + 'index.php?option=com_ajax&module=phocacart_search';
	let urlFilterModule = phVars['basePath'] + ds + 'index.php?option=com_ajax&module=phocacart_filter';

	const moduleParameters = new URLSearchParams(urlModule.replace(/^[?&]/, ''));
	const ajaxContext = phVars['ajaxContext'] || {};
	const contextParameters = [
		['ph_option', ajaxContext['option']],
		['ph_view', ajaxContext['view']],
		['ph_id', ajaxContext['id']],
		['ph_catid', ajaxContext['catid']],
		['Itemid', ajaxContext['Itemid']]
	];

	for (const [parameter, value] of contextParameters) {
		if (value !== undefined && value !== null && value !== '') {
			moduleParameters.set(parameter, value);
		}
	}

	const moduleQuery = moduleParameters.toString();
	if (moduleQuery !== '') {
		urlSearchModule += '&' + moduleQuery;
		urlFilterModule += '&' + moduleQuery;
	}

	if (typeof phParamsS != 'undefined' && phVars['mod_phocacart_search'] == 1 && parseInt(phParamsS['displayActiveParameters']) > 0) {
		// Update filter only when source comes from filter
		phRenderPagePart({}, 'phSearchActiveTags', urlSearchModule);// AJAX update search module
	}

	if (typeof phVars != 'undefined' && phVars['mod_phocacart_filter'] == 1 && typeof phParamsF != 'undefined' && phParamsF['limitToActiveCategory'] == 1 && (source == 1 || source == 2)) {
		// Update filter when source comes from search filter
		// But even if Limit To Active Category is enabled in filter module 
		// ... then the parameters in filter change too based on category
		phRenderPagePart({}, 'phFilterBox', urlFilterModule);// AJAX update filter module
	}
	phRenderPage({},urlMain );// AJAX update main page
}


function phRenderPage(sFormData, phUrlJs) {

	const phVars 		= Joomla.getOptions('phVarsPC');
	const outputDiv 	= '#' + phVars['renderPageOutput'];
	const phUrl = typeof phUrlJs !== "undefined" ? phUrlJs : phVars['renderPageUrl'];
	const isPOS 		= phVars['isPOS'];
	const requestSequence = ++phPageRequestSequence;
	if (phPageRequestController) {
		phPageRequestController.abort();
	}
	if (phPageRequestTimer) {
		clearTimeout(phPageRequestTimer);
	}
	phPageRequestController = new AbortController();
	const requestController = phPageRequestController;

	startOverlay(outputDiv);

	const requestBody = typeof sFormData === 'string' ? sFormData : new URLSearchParams(sFormData).toString();
	fetch(phUrl, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			'X-Requested-With': 'XMLHttpRequest'
		},
		body: requestBody,
		signal: requestController.signal
	}).then(function(response) {
		if (!response.ok) {
			throw new Error('AJAX page request failed with status ' + response.status);
		}
		return response.text();
	}).then(function(responseText) {
		if (requestSequence !== phPageRequestSequence) {
			return;
		}
		const overlay = document.querySelector(outputDiv + ' #phOverlayDiv');
		const startedAt = overlay ? Number(overlay.dataset.phocaStartedAt || Date.now()) : Date.now();
		const remainingFadeIn = Math.max(0, 400 - (Date.now() - startedAt));
		phPageRequestTimer = setTimeout(function() {
			if (requestSequence !== phPageRequestSequence) {
				return;
			}
			document.querySelectorAll(outputDiv).forEach(function(element) {
				const currentOverlay = element.querySelector('#phOverlayDiv');
				if (currentOverlay) currentOverlay.remove();
				element.innerHTML = responseText;
				if (currentOverlay) element.appendChild(currentOverlay);
			});
			if (isPOS == 1) {
				phPosManagePage();
			}
			if (typeof phChangeAttributeType === "function") {
				phChangeAttributeType();
			}
			if (typeof phSyncFilterControlsFromUrl === "function") {
				phSyncFilterControlsFromUrl(window.location.href);
			}
			if (typeof phLazyLoadInstance !== "undefined" && phLazyLoadInstance) {
				phLazyLoadInstance.update();
			}
			requestAnimationFrame(stopOverlay);
		}, remainingFadeIn);
	}).catch(function(error) {
		if (error.name !== 'AbortError' && requestSequence === phPageRequestSequence) {
			stopOverlay();
		}
	});

	return false;
}

function phRenderPagePart(sFormData, outputDiv, phUrl) {

	const selector = '.' + outputDiv;
	const previousController = phPagePartRequestControllers.get(selector);
	if (previousController) {
		previousController.abort();
	}
	const controller = new AbortController();
	phPagePartRequestControllers.set(selector, controller);
	const requestBody = typeof sFormData === 'string' ? sFormData : new URLSearchParams(sFormData).toString();
	fetch(phUrl, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			'X-Requested-With': 'XMLHttpRequest'
		},
		body: requestBody,
		signal: controller.signal
	}).then(function(response) {
		if (!response.ok) {
			throw new Error('AJAX page part request failed with status ' + response.status);
		}
		return response.text();
	}).then(function(responseText) {
		if (phPagePartRequestControllers.get(selector) !== controller) {
			return;
		}
		document.querySelectorAll(selector).forEach(function(element) {
			element.innerHTML = responseText;
		});
		if (outputDiv === 'phFilterBox' && typeof phPriceFilterRange === 'function') {
			if (typeof phSyncFilterControlsFromUrl === 'function') {
				phSyncFilterControlsFromUrl(window.location.href);
			}
			phPriceFilterRange();
		}
		phPagePartRequestControllers.delete(selector);
	}).catch(function(error) {
		if (phPagePartRequestControllers.get(selector) === controller) {
			phPagePartRequestControllers.delete(selector);
		}
		if (error.name !== 'AbortError') {
			console.error(error);
		}
	});
}

function phDisableRequirement() {

	const phParams 	= Joomla.getOptions('phParamsPC');
	//const loadChosen= phParams['loadChosen'];
	const selectC = document.querySelector("#jform_country_phs");
	const selectR = document.querySelector("#jform_region_phs");
	const billingSameAsShipping = document.querySelector('#phCheckoutBillingSameAsShipping');
	const checked = billingSameAsShipping ? billingSameAsShipping.checked : false;
	if (checked) {

		document.querySelectorAll(".phShippingFormFields").forEach(function(element) { element.readOnly = true; });
		if (selectC) { selectC.disabled = true; }
		if (selectR) { selectR.disabled = true; }
		document.querySelectorAll(".phShippingFormFieldsRequired").forEach(function(element) {
			element.removeAttribute('aria-required');
			element.removeAttribute('required');
		});

		/*if (loadChosen > 0) {
			j Query(".phShippingFormFieldsRequired").trigger("chosen:updated");
			j Query(".phShippingFormFields").trigger("chosen:updated");
		}*/

		const shippingAddress = document.querySelector('#phShippingAddress');
		if (shippingAddress) { shippingAddress.classList.add('ph-disabled'); }
	} else {
		document.querySelectorAll(".phShippingFormFieldsRequired").forEach(function(element) {
			element.setAttribute('aria-required', 'true');
			element.required = true;
		});
		document.querySelectorAll(".phShippingFormFields").forEach(function(element) { element.readOnly = false; });
		if (selectC) { selectC.disabled = false; }
		if (selectR) { selectR.disabled = false; }

		/*if (loadChosen > 0) {
			j Query(".phShippingFormFieldsRequired").trigger("chosen:updated");
			j Query(".phShippingFormFields").trigger("chosen:updated");
		}*/
		const shippingAddress = document.querySelector('#phShippingAddress');
		if (shippingAddress) { shippingAddress.classList.remove('ph-disabled'); }
	}
}

function phRenderBillingAndShippingSame() {
	phDisableRequirement();
	const billingSameAsShipping = document.querySelector("#phCheckoutBillingSameAsShipping");
	if (billingSameAsShipping) {
		billingSameAsShipping.addEventListener('click', function() {
			phDisableRequirement();
		});
	}
}

// ------
// Events
// ------
function phEventChangeFormPagination(sForm, sItem) {

	const phVars 	= Joomla.getOptions('phVarsPC');
	const phParams 	= Joomla.getOptions('phParamsPC');

	let phA = 1;// Full Overlay Yes

	// If pagination changes on top (ordering or display num then the bottom pagination is reloaded by ajax
	// But if bottom pagination changes, the top pagination is not reloaded
	// so we need to copy the bottom values from ordering and display num selectbox
	// and set it to top
	// top id: itemorderingtop, limittop
	// bottom id: itemordering, limit
	let phSelectBoxVal = sItem.value;
	let phSelectBox = document.getElementById(sItem.id + "top");
	if (phSelectBox) { phSelectBox.value = phSelectBoxVal; }

	let formName = sForm.getAttribute("name");

	if (phParams['ajaxPaginationCategory'] == 1 || phVars['isPOS'] == 1) {
		// Everything is AJAX - pagination top even pagination bottom
		let phUrl = window.location.href;
		phRenderPage(phSerializeCartForm(sForm), phUrl);
	} else {
		// Only top pagination is ajax, bottom pagination is not ajax start prev 1 2 3 next end
		if (formName == "phitemstopboxform") {// AJAX - Top pagination always ajax
			let phUrl = window.location.href;
			phRenderPage(phSerializeCartForm(sForm), phUrl);
		} else {
			sForm.submit();// STANDARD
			startFullOverlay(phA);
		}
	}
}

function phNumberFormat (number, decimals, decPoint, thousandsSep) {

	number = (number + '').replace(/[^0-9+\-Ee.]/g, '')
	let n = !isFinite(+number) ? 0 : +number
	let prec = !isFinite(+decimals) ? 0 : Math.abs(decimals)
	let sep = (typeof thousandsSep === 'undefined') ? ',' : thousandsSep
	let dec = (typeof decPoint === 'undefined') ? '.' : decPoint
	let s = ''

	let toFixedFix = function (n, prec) {
	  let k = Math.pow(10, prec)
	  return '' + (Math.round(n * k) / k)
		.toFixed(prec)
	}

	// @to do: for IE parseFloat(0.55).toFixed(0) = 0;
	s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.')
	if (s[0].length > 3) {
	  s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep)
	}
	if ((s[1] || '').length < prec) {
	  s[1] = s[1] || ''
	  s[1] += new Array(prec - s[1].length + 1).join('0')
	}

	return s.join(dec)
}

function phGetPriceFormat(price) {
	const phParams = Joomla.getOptions('phParamsPC') || {};
	const priceFormat = phParams['priceFormat'] || {};
	const numericPrice = Number(price);
	const isNegative = numericPrice < 0;
	const formattedPrice = phNumberFormat(
		isNegative ? Math.abs(numericPrice) : price,
		priceFormat['decimals'],
		priceFormat['decSymbol'],
		priceFormat['thousandsSep']
	);
	const currencySymbol = priceFormat['currencySymbol'] || '';

	let priceWithCurrency;
	switch (Number(priceFormat['format'])) {
		case 1:
			priceWithCurrency = formattedPrice + currencySymbol;
			break;
		case 2:
			priceWithCurrency = currencySymbol + formattedPrice;
			break;
		case 3:
			priceWithCurrency = currencySymbol + ' ' + formattedPrice;
			break;
		default:
			priceWithCurrency = formattedPrice + ' ' + currencySymbol;
			break;
	}

	const prefix = priceFormat['prefix'] || '';
	const suffix = priceFormat['suffix'] || '';
	return (isNegative ? '- ' : '') + prefix + priceWithCurrency + suffix;
}


// ------
// Events
// ------
function phInitializeCartEvents() {
	window.addEventListener('popstate', function() {
		const phVars = Joomla.getOptions('phVarsPC') || {};
		const phParams = Joomla.getOptions('phParamsPC') || {};
		const isCatalogView = phVars.view === 'items' || phVars.view === 'category';
		const ajaxCatalogEnabled = Number(phParams.ajaxSearchingFilteringItems) === 1 || Number(phParams.ajaxPaginationCategory) === 1;
		if (isCatalogView && ajaxCatalogEnabled) {
			phUpdatePageAndParts(window.location.pathname + window.location.search, 1, false);
		}
	});

	// ::EVENT (CLICK) Change Layout Type Clicking on Grid, Gridlist, List
	document.addEventListener('click', function(e) {
		const layoutButton = e.target.closest('.phItemSwitchLayoutType');
		if (!layoutButton) {
			return;
		}

		const phDataL = layoutButton.getAttribute("data-layouttype");// Get the right button (list, grid, gridlist)
		const sForm = layoutButton.closest("form");// Find in which form the right button was clicked
		if (!sForm) {
			return;
		}
		const sFormData = phSerializeCartForm(sForm) + "&layouttype=" + encodeURIComponent(phDataL);

		document.querySelectorAll(".phItemSwitchLayoutType").forEach(function(element) {
			element.classList.remove("active");
		});
		document.querySelectorAll(".phItemSwitchLayoutType." + CSS.escape(phDataL)).forEach(function(element) {
			element.classList.add("active");
		});
		let phUrl = window.location.href;
		phRenderPage(sFormData, phUrl);
	});

	// ::EVENT (CLICK) Pagination - Clicking on Start Prev 1 2 3 Next End
	document.addEventListener('click', function(e) {
		const paginationLink = e.target.closest(".phPaginationBox .pagination li a");
		if (!paginationLink) {
			return;
		}

		const phVars 	= Joomla.getOptions('phVarsPC');
		const phParams 	= Joomla.getOptions('phParamsPC');

		if (phParams['ajaxPaginationCategory'] == 1 || phVars['isPOS'] == 1) {
			let phUrl = paginationLink.getAttribute("href");
			const sForm = paginationLink.closest("form");// Find in which form the right button was clicked
			if (!sForm) {
				return;
			}
			const sFormData = phSerializeCartForm(sForm);

			phRenderPage(sFormData, phUrl);

			// Don't set format for url bar (e.g. pagination uses ajax with raw - such cannot be set in url bar)
			// we use ajax and pagination for different views inside one view (customers, products, orders) so we cannot set this parameter in url, because of ajax
			//if (phVars['isPOS'] == 1) {
				phUrl = phRemoveUrlParameter("format", phUrl);
				phUrl = phRemoveUrlParameter("start", phUrl);
			//}

			window.history.pushState("", "", phUrl);// change url bar
			e.preventDefault();
		}
	});
	phRenderBillingAndShippingSame();
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializeCartEvents);
} else {
	phInitializeCartEvents();
}


// ------
// JS Phoca Cart Events
// ------

function phHandleAddToCartEvent(form) {

    const formData = new FormData(form);
	const productId = formData.get('id');
	const quantity = parseInt(formData.get('quantity')) || 1;
	const basepricenetto = formData.get('basepricenetto') || '';
	const basepricetax = formData.get('basepricetax') || '';
	const basepricebrutto = formData.get('basepricebrutto') || '';
	const sku = formData.get('sku') || '';
	const ean = formData.get('ean') || '';
	const title = formData.get('title') || '';
   
    document.dispatchEvent(new CustomEvent('PhocaCart.addToCart', {
		detail: {
			items: [{
				id: productId,
				sku: sku,
				ean: ean,
				title: title,
				basepricenetto: basepricenetto,
				basepricetax: basepricetax,
				basepricebrutto: basepricebrutto,
				quantity: quantity
			}]
		}
    }));
}

function phHandleAddPaymentEvent(form) {

    const formData = new FormData(form);

	const selectedOption = form.querySelector('input[name="phpaymentopt"]:checked');
	if (selectedOption) {
  		const selectedTitle = selectedOption.getAttribute('data-payment-title');
  		formData.append('paymentTitle', selectedTitle);
	}

	const id = formData.get('phpaymentopt') || '';
	const title = formData.get('paymentTitle') || '';

    document.dispatchEvent(new CustomEvent('PhocaCart.addPaymentInfo', {
		detail: {
			items: [{
				id: id,
				title: title
			}]
		}
    }));
}

function phHandleAddShippingEvent(form) {

    const formData = new FormData(form);

	const selectedOption = form.querySelector('input[name="phshippingopt"]:checked');
	if (selectedOption) {
  		const selectedTitle = selectedOption.getAttribute('data-shipping-title');
  		formData.append('shippingTitle', selectedTitle);
	}

	const id = formData.get('phshippingopt') || '';
	const title = formData.get('shippingTitle') || '';

    document.dispatchEvent(new CustomEvent('PhocaCart.addShippingInfo', {
		detail: {
			items: [{
				id: id,
				title: title
			}]
		}
    }));
}

document.addEventListener('DOMContentLoaded', function() {
    
    document.addEventListener('submit', function(e) {

		const phParams	= Joomla.getOptions('phParamsPC');
        if (e.target && e.target.matches('form.phItemCartBoxForm')) {
            e.preventDefault(); 

            phHandleAddToCartEvent(e.target);
			// If not ajax and not ajax popup is used submit the form
			// Let some time for browser to send FB request before reloading
			if (phParams['addToCartMethod'] == 0) {
            	setTimeout(function() {
                    e.target.submit();
                }, 200);
			}
        }

		if (e.target && e.target.matches('form.phCheckoutPaymentBoxForm')) {
			if (e.target.closest('[data-ph-opc="1"]')) return;

            e.preventDefault(); 

            phHandleAddPaymentEvent(e.target);
			// If not ajax and not ajax popup is used submit the form
			// Let some time for browser to send FB request before reloading
			setTimeout(function() {
				e.target.submit();
			}, 200);
			
        }

		if (e.target && e.target.matches('form.phCheckoutShippingBoxForm')) {
			if (e.target.closest('[data-ph-opc="1"]')) return;

            e.preventDefault(); 

            phHandleAddShippingEvent(e.target);
			// If not ajax and not ajax popup is used submit the form
			// Let some time for browser to send FB request before reloading
			setTimeout(function() {
				e.target.submit();
			}, 200);
			
        }
		
    }, true);
});

/** Loads a fresh iframe into a framework-aware modal from a delegated link. */
function phLoadModalIframe(link, allowGeolocation) {
	const modalId = link.getAttribute('data-id');
	const src = link.getAttribute('data-src');
	const modal = modalId ? document.getElementById(modalId) : null;
	const modalBody = phGetModalBody(modal);

	if (!src || !modalBody) {
		console.error('Cannot load Phoca Cart modal iframe.', {
			modalId: modalId,
			hasSource: Boolean(src)
		});
		return;
	}

	const iframe = document.createElement('iframe');
	iframe.setAttribute('frameborder', '0');
	iframe.setAttribute('height', '100%');
	iframe.setAttribute('width', '100%');

	if (allowGeolocation) {
		iframe.setAttribute('allow', 'geolocation');
	}

	modalBody.replaceChildren(iframe);
	iframe.setAttribute('src', src);
}

/** Syncs floating-label input values to their HTML attributes. */
function phUpdatePlaceholderValue(event) {
	const input = event.target;
	if (!input.matches('.ph-form-input-box input')) {
		return;
	}

	input.setAttribute('value', input.value);
}

/**
 * Initializes shared frontend interactions for dynamic forms and modal links.
 */
function phInitializeFrontendCommonEvents() {
	const phVars = Joomla.getOptions('phVarsPC') || {};
	if (Object.prototype.hasOwnProperty.call(phVars, 'scrollTo')) {
		console.log(phVars);
		phScrollToElement(phVars['scrollTo'], phVars['scrollAnimation']);
	}

	document.addEventListener('click', function(event) {
		const link = event.target.closest('a.phModalContainerButton, a.phModalContainerCommonIframeButton');
		if (!link) {
			return;
		}

		let allowGeolocation = false;
		if (link.classList.contains('phModalContainerCommonIframeButton')) {
			const phParams = Joomla.getOptions('phParamsPC') || {};
			const dataAllowGeolocation = link.getAttribute('data-allow-geolocation');
			allowGeolocation = dataAllowGeolocation === null
				? Number(phParams['modalCommonIframeAllowGeolocation']) === 1
				: ['1', 'true'].includes(dataAllowGeolocation.toLowerCase());
		}

		phLoadModalIframe(link, allowGeolocation);
	});

	document.addEventListener('input', phUpdatePlaceholderValue);
	document.addEventListener('keyup', phUpdatePlaceholderValue);

	document.addEventListener('change', function(event) {
		const select = event.target;
		if (select.matches('select.ph-js-pagination-change')) {
			if (!select.form) {
				console.error('Pagination select has no form.');
				return;
			}

			phEventChangeFormPagination(select.form, select);
			return;
		}

		if (select.matches('select.ph-js-auto-submit') || select.getAttribute('data-auto-submit') === '1') {
			if (!select.form) {
				console.error('Auto-submit select has no form.');
				return;
			}

			select.form.submit();
		}
	});

	document.addEventListener('submit', function(event) {
		const form = event.target;
		if (!form.matches('form.ph-js-cancellation-form')) {
			return;
		}

		const checkbox = form.querySelector('#ph-cancellation-confirm-checkbox');
		if (!checkbox) {
			console.error('Cancellation form is missing its confirmation checkbox.');
			event.preventDefault();
			return;
		}

		if (!checkbox.checked) {
			event.preventDefault();
			return;
		}

		const submitButton = form.querySelector('#ph-cancellation-submit-btn');
		if (submitButton) {
			submitButton.disabled = true;
		}
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializeFrontendCommonEvents);
} else {
	phInitializeFrontendCommonEvents();
}
