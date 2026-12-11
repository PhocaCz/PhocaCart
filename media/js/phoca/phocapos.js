/*
 * @package   Phoca Cart
 * @author    Jan Pavelka - https://www.phoca.cz
 * @copyright Copyright (C) Jan Pavelka https://www.phoca.cz
 * @license   http://www.gnu.org/licenses/gpl-2.0.html GNU/GPLv2 and later
 * @cms       Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 */

/*
 * Replace the j Query.ajax calls used by this standalone POS script.
 * Form data stays URL encoded, matching the old j Query POST requests.
 */
function phPosRequest(url, method, data, responseType, success) {
	var requestOptions = {
		method: method,
		credentials: "same-origin",
		cache: "no-store",
		headers: {}
	};

	if (typeof data !== "undefined" && data !== null) {
		requestOptions.body = typeof data === "string" ? data : new URLSearchParams(data).toString();
		requestOptions.headers["Content-Type"] = "application/x-www-form-urlencoded; charset=UTF-8";
	}

	return fetch(url, requestOptions)
		.then(function (response) {
			if (!response.ok) {
				throw new Error("POS request failed with status " + response.status);
			}

			if (responseType === "json") {
				return response.json();
			}

			return response.text();
		})
		.then(success);
}

/* Convert a form to the same URL-encoded name/value format used by j Query.serialize(). */
function phPosSerializeForm(form) {
	return new URLSearchParams(new FormData(form)).toString();
}

/* Update parameter */
function phUpdateUrlParameter(param, value, urlChange) {
	var url = typeof urlChange !== "undefined" ? urlChange : window.location.href;
	var urlParts = url.split("#");
	var hash = urlParts.length > 1 ? "#" + urlParts.slice(1).join("#") : "";
	var urlWithoutHash = urlParts[0];
	var queryIndex = urlWithoutHash.indexOf("?");
	var baseUrl = queryIndex >= 0 ? urlWithoutHash.substring(0, queryIndex) : urlWithoutHash;
	var queryString = queryIndex >= 0 ? urlWithoutHash.substring(queryIndex + 1) : "";
	var query = new URLSearchParams(queryString);

	query.delete(param);
	if (value !== "") {
		query.append(param, value);
	}

	var updatedUrl = baseUrl + (query.toString() !== "" ? "?" + query.toString() : "") + hash;

	if (typeof urlChange !== "undefined") {
		return updatedUrl;
	}

	window.history.pushState(null, "", updatedUrl);
}

/* Update input box after change */
function phDoSubmitFormUpdateInputBox(sFormData, phUrlAjax) {
	phPosRequest(phUrlAjax, "POST", sFormData, "html", function (data) {
		var inputBox = document.querySelector("#phPosInputBox");
		if (inputBox) {
			inputBox.innerHTML = data;
		}
	});
	return false;
}

/* Update categories box after change (users can have different access rights for different categories, so when selecting user, categories must be changed) */
function phDoSubmitFormUpdateCategoriesBox(sFormData, phUrlAjax) {
	// Change categories only when customer changed
	var pageInput = document.querySelector("#phPosPaginationBox input[name=page]");
	var page = pageInput ? pageInput.value : "";
	if (page !== "main.content.customers") {
		return false;
	}

	phPosRequest(phUrlAjax, "POST", sFormData, "html", function (data) {
		var categoriesBox = document.querySelector("#phPosCategoriesBox");
		if (categoriesBox) {
			categoriesBox.innerHTML = data;
		}
	});
	return false;
}

/*
 * Main content box can be variable: products/customers/payment/shippment
 * Get info about current ticket id and page (page: products, customers, payment, shipping)
 */
function phPosCurrentData(forcepage, format, id) {
	var phVars = Joomla.getOptions("phVarsPC");
	var phToken = phVars.token;
	var pageInput = document.querySelector("#phPosPaginationBox input[name=page]");
	var ticketInput = document.querySelector("#phPosPaginationBox input[name=ticketid]");
	var unitInput = document.querySelector("#phPosPaginationBox input[name=unitid]");
	var sectionInput = document.querySelector("#phPosPaginationBox input[name=sectionid]");
	var page = typeof forcepage !== "undefined" ? forcepage : (pageInput ? pageInput.value : "");
	var formatSuffix = typeof format !== "undefined" ? format : "raw";
	var idSuffix = typeof id !== "undefined" ? "&id=" + encodeURIComponent(id) : "";
	var ticketId = ticketInput ? ticketInput.value : "";
	var unitId = unitInput ? unitInput.value : "";
	var sectionId = sectionInput ? sectionInput.value : "";

	return "format=" + encodeURIComponent(formatSuffix)
		+ "&tmpl=component&page=" + encodeURIComponent(page)
		+ idSuffix
		+ "&ticketid=" + encodeURIComponent(ticketId)
		+ "&unitid=" + encodeURIComponent(unitId)
		+ "&sectionid=" + encodeURIComponent(sectionId)
		+ "&" + encodeURIComponent(phToken) + "=1";
}

/*
 * When chaning main page, clear all filters (e.g. going from product list to customer list)
 * Category - remove url parameters in url bar, then empty all checkboxes
 * Search - remove url parameters in url bar, then empty search input field
 */
function phPosClearFilter() {
	phUpdateUrlParameter("category", "");
	document.querySelectorAll("input.phPosCategoryCheckbox:checked").forEach(function (checkbox) {
		checkbox.checked = false;
	});
	document.querySelectorAll("label.phCheckBoxCategory.active").forEach(function (label) {
		label.classList.remove("active");
	});
	phUpdateUrlParameter("search", "");
	var searchInput = document.querySelector("#phPosSearch");
	if (searchInput) {
		searchInput.value = "";
	}
}

/* Focus on form input if asked (sku, loyalty card, coupon, tendered amount) */
function phPosManagePageFocus(page) {
	var phParams = Joomla.getOptions("phParamsPC");
	var posFocusInputFields = phParams.posFocusInputFields;
	var focusTargets = {
		"main.content.products": "#phPosSku",
		"main.content.customers": "#phPosCard",
		"main.content.paymentmethods": "#phcoupon",
		"main.content.applybenefits": "#phcoupon",
		"main.content.payment": "#phAmountTendered"
	};

	if (posFocusInputFields != 1) {
		return true;
	}

	if (page === "main.content.payment") {
		var paymentInput = document.querySelector(focusTargets[page]);
		if (paymentInput) {
			paymentInput.focus();
		}
		return;
	}

	if (Object.prototype.hasOwnProperty.call(focusTargets, page)) {
		var searchInput = document.querySelector("#phPosSearch");
		var searchHasFocus = searchInput && document.activeElement === searchInput;
		var targetInput = document.querySelector(focusTargets[page]);
		if (!searchHasFocus && targetInput) {
			targetInput.focus();
		}
	}
}

/*
 * Manage view after ajax request (hide or display different parts on site)
 * 1) Hide categories for another views than products
 * we use ajax and start parameter can be used for more items (products, customers, orders) so we cannot leave it in url
 * because if there are 100 products and 10 customers - switching to customers per ajax will leave e.g. 50 which is will display zero results
 * START IS SET ONLY WHEN CLICKING ON PAGINATION LINKS (see: renderSubmitPaginationTopFor, it is removed directly by click)
 */
function phPosManagePage() {
	var pageInput = document.querySelector("#phPosPaginationBox input[name=page]");
	var page = pageInput ? pageInput.value : "";
	var pageVisibility = {
		"main.content.products": [true, true, false, true, false],
		"main.content.customers": [false, false, true, true, false],
		"main.content.order": [false, false, false, false, false],
		"main.content.orders": [false, false, false, false, true],
		"main.content.paymentmethods": [false, false, false, false, false],
		"main.content.applybenefits": [false, false, false, false, false],
		"main.content.payment": [false, false, false, false, false]
	};
	var selectors = [".ph-pos-checkbox-box", ".ph-pos-sku-product-box", ".ph-pos-card-user-box", ".ph-pos-search-box", ".ph-pos-date-order-box"];
	var visibility = pageVisibility[page] || [false, false, false, false, false];

	selectors.forEach(function (selector, index) {
		document.querySelectorAll(selector).forEach(function (element) {
			element.style.display = visibility[index] ? "" : "none";
		});
	});

	if (Object.prototype.hasOwnProperty.call(pageVisibility, page) && page !== "main.content.order" && page !== "main.content.orders") {
		phPosManagePageFocus(page);// Focus on start
	}
}

/* When adding new parameter to url bar, check if ? is there to set ? or & */
function phAddSuffixToUrl(action, suffix) {
	return action + (action.indexOf("?") !== -1 ? "&" : "?") + suffix;
}

/* Edit something in main view and then reload cart, main page, input page */
function phAjaxEditPos(sFormData, phUrlAjax, forcepageSuccess, forcepageError) {
	var phUrl = phAddSuffixToUrl(window.location.href, "format=raw");
	var phDataInput = phPosCurrentData("main.input");
	var phDataCats = phPosCurrentData("main.categories");
	var phDataCart = phPosCurrentData("main.cart", "json");

	phPosRequest(phUrlAjax, "POST", sFormData, "json", function (data) {
		if (data.status == 1) {
			var id = typeof data.id !== "undefined" ? data.id : "";
			var phDataMain = phPosCurrentData(forcepageSuccess, "raw", id);
			phDoSubmitFormUpdateCategoriesBox(phDataCats, phUrl);// refresh categories box (when chaning users, users can have different access to categories)
			phRenderPage(phDataMain, phUrl);// reload main box to default (list of products)
			phDoSubmitFormUpdateInputBox(phDataInput, phUrl);// refresh input box
			phDoSubmitFormUpdateCart(phDataCart);// reload updated cart
			phPosSetHtml(".ph-pos-message-box", data.message);
		} else if (data.status == 0) {
			var phDataMain = phPosCurrentData(forcepageError);
			phRenderPage(phDataMain, phUrl);// reload main box to default (list of products)
			phDoSubmitFormUpdateInputBox(phDataInput, phUrl);// refresh input box
			phDoSubmitFormUpdateCart(phDataCart);// reload updated cart
			phPosSetHtml(".ph-pos-message-box", data.error);
		}
	});
	return false;
}

/* Set inner HTML on all matching POS message boxes. */
function phPosSetHtml(selector, html) {
	document.querySelectorAll(selector).forEach(function (element) {
		element.innerHTML = html || "";
	});
}

/*
 * Search by key type - typing of charcters into the search field FIND MEMBER FUNCTION
 *
 * Must be loaded:
 * renderSubmitPaginationTopForm()
 * changeUrlParameter()
 * editPos()
 */
function phFindMember(typeValue) {
	var phData = "search=" + encodeURIComponent(typeValue) + "&" + phPosCurrentData();
	phUpdateUrlParameter("search", typeValue);
	var phUrl = phAddSuffixToUrl(window.location.href, "format=raw");//get the url after update
	phRenderPage(phData, phUrl);
	phPosSetHtml(".ph-pos-message-box", "");// clear message box
}

/* POS Scroll cart */
function phScrollPosCart(cartElement) {
	if (!cartElement) {
		return;
	}

	var targetScrollTop = document.querySelector("#ph-msg-ns") ? 0 : cartElement.scrollHeight;
	var startScrollTop = cartElement.scrollTop;
	var startTime = null;
	var animationDuration = 1500;

	function animateScroll(timestamp) {
		if (startTime === null) {
			startTime = timestamp;
		}

		var elapsed = timestamp - startTime;
		var progress = Math.min(elapsed / animationDuration, 1);
		cartElement.scrollTop = startScrollTop + (targetScrollTop - startScrollTop) * progress;

		if (progress < 1) {
			window.requestAnimationFrame(animateScroll);
		}
	}

	window.requestAnimationFrame(animateScroll);
}

function phConfirm(submitForm, dataPost, txt) {
	//var phLang 	= Joomla.getOptions('phLangPC');
	//var phLangOk = phLang['COM_PHOCACART_OK'];
	//var phLangCancel = phLang['COM_PHOCACART_CANCEL'];

	var dialog = document.querySelector("#phDialogConfirm");
	if (!dialog) {
		return false;
	}

	var dialogBody = dialog.querySelector(".modal-body");
	if (dialogBody) {
		dialogBody.innerHTML = txt;
	}

	var modal = new bootstrap.Modal(dialog, { keyboard: false });
	modal.show();

	//j Query('#phDialogConfirm').modal();
	//j Query('#phDialogConfirm').modal({ keyboard: false });
	//j Query('#phDialogConfirm').modal('show') ;

	var saveButton = document.querySelector("#phDialogConfirmSave");
	if (saveButton) {
		saveButton.addEventListener("click", function () {
			phPosCloseTicketFormConfirmed = true;
			if (submitForm !== "") {
				var form = document.querySelector(submitForm);
				if (form) {
					form.requestSubmit();
				}
			} else if (typeof dataPost !== "undefined" && dataPost !== "") {
				//phDoRequest(dataPost);
			}
			return true;
		}, { once: true });
	}

	return false;
}

var phPosCloseTicketFormConfirmed = false;

function phChangeAmountTendered(typeValue) {
	var totalInput = document.querySelector("#phTotalAmount");
	var changeOutput = document.querySelector("#phAmountChange");

	if (!totalInput || !changeOutput) {
		console.error("POS cash amount fields are missing.");
		return;
	}

	var change = Math.round((Number(typeValue) - Number(totalInput.value)) * 100) / 100;
	changeOutput.textContent = phGetPriceFormat(change);
}

// ------
// Events
// ------
function phPosInitialize() {
	var phVarsPC = Joomla.getOptions("phVarsPC") || {};
	var posUrlParams = phVarsPC.posUrlParams || {};
	Object.keys(posUrlParams).forEach(function (param) {
		phUpdateUrlParameter(param, posUrlParams[param]);
	});

	/* Declare it on start (event associated to phPosManagePage function) */
	phPosManagePage();

	document.addEventListener("change", function (event) {
		if (!event.target.matches("#phPosDateOrders")) {
			return;
		}

		var form = event.target.form || document.querySelector("#phPosDateOrdersForm");
		if (!form) {
			console.error("POS Orders date form was not found.");
			return;
		}

		if (typeof form.requestSubmit !== "function") {
			console.error("POS Orders date form cannot be submitted from the calendar change event.");
			return;
		}

		form.requestSubmit();
	});

	var phPosAmountTenderedTimer = null;
	document.addEventListener("input", function (event) {
		var amountInput = event.target;
		if (!amountInput.matches("#phAmountTendered")) {
			return;
		}

		window.clearTimeout(phPosAmountTenderedTimer);
		phPosAmountTenderedTimer = window.setTimeout(function () {
			if (document.getElementById("phAmountTendered") !== amountInput) {
				return;
			}

			phChangeAmountTendered(amountInput.value);
		}, 500);
	});

	/*
	 * Clear form input after submit - for example, if vendor add products per
	 * bar scanner, after scanning the field must be empty for new product scan
	 * PRODUCTS, LOYALTY CARD
	 */
	document.addEventListener("submit", function (event) {
		if (event.target.matches("#phPosSkuProductForm")) {
			window.setTimeout(function () {
				var skuInput = document.querySelector("#phPosSku");
				if (skuInput) {
					skuInput.value = "";
				}
			}, 100);
		}

		if (event.target.matches("#phPosCardUserForm")) {
			window.setTimeout(function () {
				var cardInput = document.querySelector("#phPosCard");
				if (cardInput) {
					cardInput.value = "";
				}
			}, 100);
		}
	});

	/* Test Bootstrap JS libraries */
	var phLang = Joomla.getOptions("phLangPC");
	var phScriptsLoaded = document.getElementsByTagName("script");
	var bootstrapScriptCount = 0;

	Array.prototype.forEach.call(phScriptsLoaded, function (script) {
		var scriptUrl = script.src;
		var queryIndex = scriptUrl.indexOf("?");
		if (queryIndex !== -1) {
			scriptUrl = scriptUrl.substring(0, queryIndex);
		}

		var filename = scriptUrl.split("\\").pop().split("/").pop();
		if (filename === "bootstrap.min.js" || filename === "bootstrap.js") {
			bootstrapScriptCount++;
		}
	});

	if (bootstrapScriptCount > 1) {
		var warningBox = document.querySelector("#phPosWarningMsgBox");
		if (warningBox) {
			warningBox.textContent = phLang.COM_PHOCACART_WARNING_BOOTSTRAP_JS_LOADED_MORE_THAN_ONCE;
			warningBox.hidden = false;
		}
	}

	// Close Metismenu when button iside Metismenu is clicked and no reload (ajax)
	/*document.addEventListener("click", function (event) {
		if (event.target.closest(".closeMM")) {
			document.querySelector(".phPOSMMButton").click();
		}
	});*/

	/* Load main content by links - e.g. in input box we call list of customers, payment methods or shipping methods */
	document.addEventListener("click", function (event) {
		var button = event.target.closest(".loadMainContent");
		if (!button) {
			return;
		}

		phPosClearFilter();
		var phUrl = phAddSuffixToUrl(window.location.href, "format=raw");
		var form = button.closest("form");// Find in which form the right button was clicked
		var sFormData = form ? phPosSerializeForm(form) : "";
	phRenderPage(sFormData, phUrl);
		phPosSetHtml(".ph-pos-message-box", "");// clean message box
		event.preventDefault();
	});

	/* Edit something in content area (e.g. customer list is loaded in main content and we change it) */
	document.addEventListener("click", function (event) {
		var button = event.target.closest(".editMainContent");
		if (!button) {
			return;
		}

		phPosClearFilter();
		var phUrl = phAddSuffixToUrl(window.location.href, "format=json");
		var form = button.closest("form");// Find in which form the right button was clicked
		var sFormData = form ? phPosSerializeForm(form) : "";
		var successInput = form ? form.querySelector('input[name="redirectsuccess"]') : null;
		var errorInput = form ? form.querySelector('input[name="redirecterror"]') : null;
		var phRedirectSuccess = successInput ? successInput.value : "";
		var phRedirectError = errorInput ? errorInput.value : "";
		phAjaxEditPos(sFormData, phUrl, phRedirectSuccess, phRedirectError);
		phPosSetHtml(".ph-pos-message-box", "");// clean message box
		event.preventDefault();
	});

	/*
	 * Unfortunately we have form without buttons so we need to run the form without click too
	 * to not submit more forms at once we will use ID :-(
	 */
	document.addEventListener("submit", function (event) {
		var form = event.target;
		if (form.matches("#phPosCardUserForm")) {
			phPosClearFilter();
			var phUrl = phAddSuffixToUrl(window.location.href, "format=json");
			var sFormData = phPosSerializeForm(form);
			phAjaxEditPos(sFormData, phUrl, "main.content.products", "main.content.products");
			phPosSetHtml(".ph-pos-message-box", "");// clean message box
			event.preventDefault();
		} else if (form.matches("#phPosDateOrdersForm")) {
			phPosClearFilter();
			var phUrl = phAddSuffixToUrl(window.location.href, "format=raw");
			var sFormData = phPosSerializeForm(form);
			phRenderPage(sFormData, phUrl);// reload main box to default (list of products)
			phPosSetHtml(".ph-pos-message-box", "");// clean message box
			event.preventDefault();
		} else if (form.matches("#phPosCloseTicketForm")) {
			var txt = form.getAttribute("data-txt");
			if (!phPosCloseTicketFormConfirmed) {
				phConfirm("#phPosCloseTicketForm", "", txt);
				event.preventDefault();
			} else {
				phPosCloseTicketFormConfirmed = false;// set back the variable
			}
		}
	});

	/*
	 * Get all checkboxes of categories which are active and add them to url bar and filter the categories
	 *
	 * Must be loaded:
	 * renderSubmitPaginationTopForm()
	 * changeUrlParameter()
	 * editPos()
	 *
	 * Test checkbox (BOOTSTRAP VERSION IS OBSOLETE)
	 * components\com_phocacart\views\pos\tmpl\default_main_categories.php
	 * data-bs-toggle="buttons" - changes the standard checkbox to graphical checkbox
	 *
	 */
	document.addEventListener("change", function (event) {
		var selectedCheckbox = event.target;
		if (!selectedCheckbox.matches("#phPosCategoriesBox .phPosCategoryCheckbox")) {
			return;
		}

		var phParams = Joomla.getOptions("phParamsPC");
		var posFilterCategory = phParams.posFilterCategory;
		var categoryValue;

		if (posFilterCategory == 2) {
			// Multiple categories can be displayed - can be active
			var selectedCategories = [];

			// DESIGN - Remove active from all categories and add only for selected
			document.querySelectorAll("label.phCheckBoxCategory").forEach(function (label) {
				label.classList.remove("active");
			});

			document.querySelectorAll("input.phPosCategoryCheckbox:checked").forEach(function (checkbox) {
				selectedCategories.push(checkbox.value);
				var label = checkbox.closest("label");
				if (label) {
					label.classList.add("active");
				}
			});
			categoryValue = selectedCategories.join(",");
		} else {
			// Only one category can be displayed
			// Deselect all checkboxed except the one selected - can be active
			categoryValue = selectedCheckbox.value;

			// DESIGN Keep the category label in sync with the checkbox, including when it is deselected.
			var selectedLabel = selectedCheckbox.closest("label");
			if (selectedLabel) {
				if (selectedCheckbox.checked) {
					selectedLabel.classList.add("active");
				} else {
					selectedLabel.classList.remove("active");
				}
			}

			document.querySelectorAll("input.phPosCategoryCheckbox:checked").forEach(function (checkbox) {
				if (categoryValue != checkbox.value) {
					checkbox.checked = false;
					var label = checkbox.closest("label");
					if (label) {
						label.classList.remove("active");
					}
				}
			});

			// Current checkbox was deselected
			if (selectedCheckbox.checked === false) {
				categoryValue = "";
			}
		}

		var phData = "category=" + encodeURIComponent(categoryValue) + "&" + phPosCurrentData();
		phUpdateUrlParameter("category", categoryValue);// update URL bar
		var phUrl = phAddSuffixToUrl(window.location.href, "format=raw");// get the link after update of url bar
	phRenderPage(phData, phUrl);
		phPosSetHtml(".ph-pos-message-box", "");// clear message box
	});

	/*
	 * Search by key type - typing of charcters into the search field FIND MEMBER KEYUP
	 *
	 * Must be loaded:
	 * renderSubmitPaginationTopForm()
	 * changeUrlParameter()
	 * editPos()
	 */
	var phThread = null;
	document.addEventListener("keyup", function (event) {
		if (!event.target.matches("#phPosSearch")) {
			return;
		}

		window.clearTimeout(phThread);
		var searchValue = event.target.value;
		phThread = window.setTimeout(function () {
			phFindMember(searchValue);
		}, 800);
	});

	/* Print to POS printer */
	document.addEventListener("click", function (event) {
		var printButton = event.target.closest("#phPosContentBox .phOrderPrintBtn");
		if (!printButton) {
			return;
		}

		var phVars = Joomla.getOptions("phVarsPC");
		var phParams = Joomla.getOptions("phParamsPC");
		var posServerPrint = phParams.posServerPrint;
		var phUrlAjax = phVars.urlOrder;
		var phOrder = printButton.getAttribute("data-order");
		var phType = printButton.getAttribute("data-type");
		var printBox = document.querySelector("#phPosOrderPrintBox");
		var phOrderCurrent = printBox ? printBox.getAttribute("data-order") : null;// data("order"); not working
		var phTypeCurrent = printBox ? printBox.getAttribute("data-type") : null;// data("type"); not working

		// PC PRINT
		if (phType == "-1") {// -1 type is print (1 order, 2 invoice, 3 delivery note, 4 receipt)
			if (posServerPrint == 2 || posServerPrint == 3) {
				// - 1 AND 4 PC PRINT FOR ALL DOCUMENTS EXCEPT 4 (Receipt) - Receipt will be printend by SERVER PRINT
				if (phTypeCurrent == "4") {
					var phUrlAjaxPrint = phAddSuffixToUrl(phUrlAjax, "id=" + encodeURIComponent(phOrder) + "&type=" + encodeURIComponent(phTypeCurrent) + "&pos=1&printserver=1");
					phPosRequest(phUrlAjaxPrint, "GET", undefined, "html", function (data) {
						phPosSetHtml(".ph-pos-message-box", "<div>" + data + "</div>");
						// document.querySelector("#phPosOrderPrintBox").setAttribute("class", phClass);// Add class to box of document - to differentiate documents loaded by ajax
						// document.querySelector("#phPosOrderPrintBox").setAttribute("data-type", phType);// Add data type to box of document - so it can be read by print function
						// document.querySelector("#phPosOrderPrintBox").innerHTML = data;// Add the document itself to the site
					});
					event.preventDefault();
					return;
					// -1 PC PRINT
				} else {
					window.print();
					event.preventDefault();
					return;
				}
			} else {
				window.print();
				event.preventDefault();
				return;
			}
		}

		var phClass = "phType" + phType;
		var phUrlPrint = phAddSuffixToUrl(phUrlAjax, "id=" + encodeURIComponent(phOrder) + "&type=" + encodeURIComponent(phType) + "&pos=1");
		phPosRequest(phUrlPrint, "GET", undefined, "html", function (data) {
			if (printBox) {
				printBox.setAttribute("class", phClass);// Add class to box of document - to differentiate documents loaded by ajax
				printBox.setAttribute("data-type", phType);// Add data type to box of document - so it can be read by print function
				printBox.innerHTML = data;// Add the document itself to the site
			}
		});

		event.preventDefault();
	});

	/* EVENT - POS Scroll cart */
	var phPosCart = document.querySelector("#phPosCart");
	phScrollPosCart(phPosCart);// On start
	if (phPosCart) {
		/*
		 * Replace j Query's deprecated DOMSubtreeModified event. Observe cart changes and
		 * scroll after its new content has been inserted (the old handler saw both empty and filled states).
		 */
		var cartObserver = new MutationObserver(function () {
			if (phPosCart.textContent !== "") {
				phScrollPosCart(phPosCart);// run only after it fills the object
			}
		});
		cartObserver.observe(phPosCart, { childList: true, subtree: true, characterData: true });
	}
}

if (document.readyState === "loading") {
	document.addEventListener("DOMContentLoaded", phPosInitialize, { once: true });
} else {
	phPosInitialize();
}
