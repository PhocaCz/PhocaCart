/*
 * Phoca Cart Admin
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */


/** Shared administrator helpers used by the Phoca Cart admin scripts. */
window.PhocaCartAdmin = window.PhocaCartAdmin || {};

/**
 * Sends an HTTP request and decodes its response. Object data is encoded like a
 * standard Joomla form post, including nested array keys; GET data goes in the URL.
 * @param {string} url Request URL
 * @param {object} options method, data/body, headers, and optional responseType
 * @returns {Promise<object|string>} Decoded JSON by default, or response text
 */
window.PhocaCartAdmin.request = async function (url, options = {}) {
	const method = (options.method || 'POST').toUpperCase();
	const headers = new Headers(options.headers || {});
	let body = options.body;
	if (body === undefined && options.data !== undefined) {
		const params = options.data instanceof URLSearchParams ? options.data : new URLSearchParams();
		const append = (key, value) => {
			// Match Joomla/j Query form encoding for nested values such as folder[0].
			if (Array.isArray(value)) {
				value.forEach((item, index) => append(`${key}[${index}]`, item));
			} else if (value !== null && typeof value === 'object') {
				Object.entries(value).forEach(([child, item]) => append(`${key}[${child}]`, item));
			} else if (value !== undefined) {
				params.append(key, value);
			}
		};
		if (!(options.data instanceof URLSearchParams)) {
			Object.entries(options.data).forEach(([key, value]) => append(key, value));
		}
		body = params;
		if (method !== 'GET' && !headers.has('Content-Type')) {
			headers.set('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		}
	}
	if (method === 'GET' && body instanceof URLSearchParams && body.toString()) {
		// GET requests carry the serialized fields in the query string, never a body.
		url += (url.includes('?') ? '&' : '?') + body.toString();
		body = undefined;
	}
	const response = await fetch(url, {method, headers, body: method === 'GET' ? undefined : body});
	if (!response.ok) {
		throw new Error(`${response.status} ${response.statusText}`);
	}
	return options.responseType === 'text' ? response.text() : response.json();
};

// Small DOM helpers shared by the administrator scripts.
/** Returns the first matching element, or null when the selector has no match. */
window.PhocaCartAdmin.select = function (selector, root = document) {
	return root.querySelector(selector);
};

/** Returns all matching elements as a regular array. */
window.PhocaCartAdmin.selectAll = function (selector, root = document) {
	return Array.from(root.querySelectorAll(selector));
};

/** Replaces the inner HTML of the first matching element. */
window.PhocaCartAdmin.setHtml = function (selector, html) {
	const element = document.querySelector(selector);
	if (element) element.innerHTML = html;
	return element;
};

/** Appends an HTML fragment to the first matching element. */
window.PhocaCartAdmin.appendHtml = function (selector, html) {
	const element = document.querySelector(selector);
	if (element) element.insertAdjacentHTML('beforeend', html);
	return element;
};

/** Removes all child nodes from the first matching element. */
window.PhocaCartAdmin.clear = function (selector) {
	const element = document.querySelector(selector);
	if (element) element.replaceChildren();
};

/** Removes the first matching element from the document. */
window.PhocaCartAdmin.remove = function (selector) {
	document.querySelector(selector)?.remove();
};

/** Displays the full-page loader used before an administrator page reload. */
window.phShowAdminOverlay = function () {
	let overlay = document.getElementById('phOverlay');
	if (!overlay) {
		overlay = document.createElement('div');
		overlay.id = 'phOverlay';
		const loader = document.createElement('div');
		loader.id = 'phLoaderFull';
		loader.textContent = ' ';
		overlay.appendChild(loader);
		document.body.appendChild(overlay);
	}
	overlay.style.display = 'block';
};

/** Removes the full-page administrator loader after an asynchronous operation. */
window.phHideAdminOverlay = function () {
	document.getElementById('phOverlay')?.remove();
};

document.addEventListener('shown.bs.modal', (event) => {
	if (!(event.target instanceof Element) || !event.target.matches('#collapseModalCA')) return;

	const destination = document.getElementById('phCopyAttributesTo');
	if (!destination) return;

	const list = document.createElement('ul');
	document.querySelectorAll('input[name="cid[]"]:checked').forEach((checkbox) => {
		const title = document.getElementsByClassName(`phIdTitle${checkbox.value}`)[0];
		const item = document.createElement('li');
		item.textContent = title?.textContent.trim() || '';
		list.appendChild(item);
	});
	destination.replaceChildren(list);
});

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;

	const resetButton = event.target.closest('[data-reset-ids]');
	if (resetButton) {
		(resetButton.getAttribute('data-reset-ids') || '').split(/\s+/).filter(Boolean).forEach((id) => {
			const field = document.getElementById(id);
			if (field) field.value = '';
		});
		return;
	}

	const submitButton = event.target.closest('[data-submit-task]');
	if (!submitButton) return;

	event.preventDefault();
	Joomla.submitbutton(submitButton.getAttribute('data-submit-task'));
});

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;

	const catalogButton = event.target.closest('[data-catalog-url]');
	if (catalogButton) {
		event.preventDefault();
		const categoryIds = Array.from(
			document.querySelectorAll('#adminForm input[name="cid[]"]:checked'),
			(checkbox) => Number.parseInt(checkbox.value, 10)
		).filter(Number.isInteger);
		const noSelectionMessage = catalogButton.getAttribute('data-require-selection-msg');
		if (!categoryIds.length) {
			window.alert(noSelectionMessage || '');
			return;
		}

		const url = new URL(catalogButton.getAttribute('data-catalog-url'), window.location.href);
		url.searchParams.set('cid', categoryIds.join(','));
		window.open(url.href, 'catalog', 'width=880,height=560,scrollbars=yes,menubar=no,resizable=yes');
		return;
	}

	const toolbarButton = event.target.closest('[data-toolbar-task]');
	if (toolbarButton) {
		if (toolbarButton.getAttribute('data-toolbar-task') === 'wizard.backtowizard') return;

		event.preventDefault();
		const selectionMessage = toolbarButton.getAttribute('data-require-selection-msg');
		if (selectionMessage && !document.querySelector('#adminForm input[name="cid[]"]:checked')) {
			window.alert(selectionMessage);
			return;
		}

		const confirmationMessage = toolbarButton.getAttribute('data-confirm-msg');
		if (confirmationMessage && !window.confirm(confirmationMessage)) return;
		Joomla.submitbutton(toolbarButton.getAttribute('data-toolbar-task'));
		return;
	}

	const popupLink = event.target.closest('a.ph-js-window-popup');
	if (popupLink) {
		event.preventDefault();
		window.open(
			popupLink.href,
			popupLink.getAttribute('data-window-name') || '_blank',
			popupLink.getAttribute('data-window-features') || ''
		);
		return;
	}

	const listItemTask = event.target.closest('[data-list-item-task]');
	if (listItemTask) {
		event.preventDefault();
		Joomla.listItemTask(
			listItemTask.getAttribute('data-list-item-checkbox'),
			listItemTask.getAttribute('data-list-item-task')
		);
	}
});

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;
	const checkAll = event.target.closest('.ph-js-check-all');
	if (checkAll) Joomla.checkAll(checkAll);
});

/** Updates the visible percentage in the import/export progress bar. */
function phUpdateProgress(percentage) {
	const progressBar = document.getElementById('phProgressBar');
	if (!progressBar) return;
	const value = Math.min(Number(percentage) || 0, 100);
	progressBar.style.width = `${value}%`;
	progressBar.textContent = `${value}%`;
}

function phShowImportExportMessage(messageBox, message, success) {
	const alert = document.createElement('div');
	alert.className = success
		? 'alert alert-success alert-dismissible fade show'
		: 'alert alert-danger';
	alert.textContent = message;

	if (success) {
		const closeButton = document.createElement('button');
		closeButton.type = 'button';
		closeButton.className = 'btn-close';
		closeButton.setAttribute('data-bs-dismiss', 'alert');
		closeButton.setAttribute('aria-label', (Joomla.getOptions('phLang') || {}).COM_PHOCACART_CLOSE || '');
		alert.appendChild(closeButton);
	}

	messageBox.replaceChildren(alert);
}

/** Processes import/export pages sequentially and reports failures in the view. */
async function phImportAllItems(form) {
	const url = form.getAttribute('data-url');
	const maxItems = Number(form.getAttribute('data-count'));
	const messageBox = document.getElementById(form.getAttribute('data-message-box'));
	if (!url || !Number.isInteger(maxItems) || maxItems < 1 || !messageBox) {
		throw new Error(Joomla.Text._('COM_PHOCACART_AJAX_ERROR'));
	}

	for (let itemCount = 1; itemCount <= maxItems; itemCount++) {
		const response = await PhocaCartAdmin.request(url, {
			method: 'GET',
			data: {p: itemCount, lp: maxItems}
		});
		if (Number(response.status) !== 1) {
			throw new Error(response.error || response.message || Joomla.Text._('COM_PHOCACART_AJAX_ERROR'));
		}
		phUpdateProgress(Math.round((itemCount / maxItems) * 100));
	}

	document.querySelectorAll('.circle').forEach((circle) => circle.classList.add('circle-active'));
	phShowImportExportMessage(messageBox, form.getAttribute('data-success-message') || '', true);
	if (form.getAttribute('data-reload') === '1') {
		window.setTimeout(() => window.location.reload(), 1000);
		window.phShowAdminOverlay();
	}
}

document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || !form.classList.contains('ph-js-import-export')) return;
	event.preventDefault();
	event.stopPropagation();
	phImportAllItems(form).catch((error) => {
		console.error('Phoca Cart import/export request failed:', error);
		const messageBox = document.getElementById(form.getAttribute('data-message-box'));
		if (messageBox) {
			phShowImportExportMessage(messageBox, error.message || Joomla.Text._('COM_PHOCACART_AJAX_ERROR'), false);
		}
	});
});

document.addEventListener('submit', (event) => {
	const form = event.target;
	if (form instanceof HTMLFormElement && form.classList.contains('ph-js-overlay-on-submit')) {
		window.phShowAdminOverlay();
	}
});

document.addEventListener('click', (event) => {
	const target = event.target instanceof Element ? event.target.closest('#phSubmitDownload') : null;
	if (target) {
		document.querySelectorAll('.circle').forEach((circle) => circle.classList.add('circle-active'));
	}
});

document.addEventListener('DOMContentLoaded', () => {
	const sourceMessages = document.getElementById('system-message-container');
	const targetMessages = document.getElementById('ph-system-message-container');
	if (sourceMessages && targetMessages) {
		targetMessages.innerHTML = sourceMessages.innerHTML;
		sourceMessages.style.display = 'none';
	}

	const adminForm = document.getElementById('adminForm');
	const listOrder = Joomla.getOptions('phVars')?.listOrder;
	if (adminForm && typeof listOrder === 'string') {
		adminForm.setAttribute('data-list-order', listOrder);
	}
});

Joomla.orderTable = function () {
	const sortTable = document.getElementById('sortTable');
	const adminForm = document.getElementById('adminForm');
	if (!sortTable || sortTable.selectedIndex < 0 || !adminForm) return;

	const order = sortTable.options[sortTable.selectedIndex].value;
	const listOrder = sortTable.getAttribute('data-list-order') || adminForm.getAttribute('data-list-order');
	const direction = document.getElementById('directionTable');
	const directionValue = direction && direction.selectedIndex >= 0
		? direction.options[direction.selectedIndex].value
		: 'asc';
	const dirn = order !== listOrder ? 'asc' : directionValue;
	Joomla.tableOrdering(order, dirn, '');
};

/** Builds the HTML structure used by the shared administrator AJAX message box. */
function phGetMsg(msg, defaultMsg) {
	const closeButton = '<div id="ph-ajaxtop-close">x</div>';
	const progressBar = '<div class="ph-progressbar-bottom"></div>';

	// The initial message includes the wrapper and info style. Later updates only
	// replace its contents, because the wrapper already exists in the page.
	if (Number(defaultMsg) === 1) {
		return `<div id="ph-ajaxtop-message">
			${closeButton}
			<div class="ph-result-txt ph-info-txt">${msg}</div>
			${progressBar}
		</div>`;
	}

	return `${closeButton}${msg}${progressBar}`;
}

let phCloseMsgBoxTimeout = null;

/** Animates the message timer bar without closing the box. */
window.phStartMsgBoxProgress = function (delay) {
	window.clearTimeout(phCloseMsgBoxTimeout);
	phCloseMsgBoxTimeout = null;

	const progressBar = document.querySelector('#ph-ajaxtop .ph-progressbar-bottom');
	if (!progressBar) return;

	progressBar.style.transition = 'none';
	progressBar.style.width = '100%';
	window.requestAnimationFrame(() => {
		progressBar.style.transition = `width ${delay}ms linear`;
		progressBar.style.width = '0%';
	});
};

/** Animates the message timer bar and closes the shared message after a delay. */
function phCloseMsgBox(delay) {
	phStartMsgBoxProgress(delay);

	phCloseMsgBoxTimeout = window.setTimeout(() => {
		document.querySelector('#ph-ajaxtop')?.classList.add('d-none');
		document.querySelectorAll('.ph-result-txt').forEach((result) => result.remove());
	}, delay);
}

/** Successful responses stay visible for 2.5 seconds. */
function phCloseMsgBoxSuccess() {
	phCloseMsgBox(2500);
}

/** Error responses stay visible for 3.5 seconds so the message can be read. */
function phCloseMsgBoxError() {
	phCloseMsgBox(3500);
}

// Delegated close handler also works for message markup inserted after page load.
document.addEventListener('click', (event) => {
	if (event.target.closest('#ph-ajaxtop-close')) {
		document.querySelector('#ph-ajaxtop')?.classList.add('d-none');
	}
});

// In orders, clicking the row toggles its checkbox; clicking the checkbox itself
// must not bubble back and toggle it a second time.
document.addEventListener('click', (event) => {
	// The checkbox's own click is already the requested toggle; only row clicks
	// should toggle it programmatically. Handle both cases in one listener because
	// stopping propagation in a second document listener is too late here.
	if (event.target.matches('.ph-select-row input[type="checkbox"].form-check-input')) return;
	const row = event.target.closest('tr.ph-row-multiselect');
	if (!row) return;
	const checkbox = row.querySelector('.ph-select-row input[type="checkbox"].form-check-input');
	if (!checkbox) return;
	checkbox.checked = !checkbox.checked;
	Joomla.isChecked(checkbox.checked);
});



/* Obsolete dynamic row helpers retained for reference; these functions are intentionally disabled. */
// /**
//  * Adds an attribute option and requests its unique download token and folder.
//  * Row numbers are monotonic IDs, so removing a row never decrements the counter.
//  */
// function phAddRowOptionParent(newRow, newHeader, attrid, url) {

// 	var phCountRowOption = document.querySelectorAll('.ph-row-option-attrid' + attrid).length;
// 	if(phCountRowOption == 0) {
// 		PhocaCartAdmin.appendHtml('#phrowboxoptionjs' + attrid, newHeader);
// 	}
// 	PhocaCartAdmin.appendHtml('#phrowboxoptionjs' + attrid, newRow);

// 	// The Phoca Cart color picker initializes dynamically inserted color inputs.

// 	// Request and assign the download token and folder for this new option row.
// 	const data = {};
// 	data['task'] = 'gettoken';

// 	const phRowCountOptionBeforeAjax = phRowCountOption;
// 	PhocaCartAdmin.request(url, {data}).then((response) => {
// 			if ( response.status == 1 ){
// 				var idFolder = '#jform_optiondownload_folder' + attrid + phRowCountOptionBeforeAjax;
// 				var idToken = '#jform_optiondownload_token' + attrid + phRowCountOptionBeforeAjax;
// 				const folder = document.querySelector(idFolder);
// 				if (folder) folder.value = response.folder;
// 				const token = document.querySelector(idToken);
// 				if (token) token.value = response.token;
// 			} else {
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop", phGetMsg(' &nbsp; ', 1));
// 				document.querySelector("#ph-ajaxtop")?.classList.remove('d-none');
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop-message", phGetMsg(response.error, 0));
// 				phCloseMsgBoxError();
// 			}
// 		}).catch((error) => console.error('Phoca Cart admin request failed:', error));

// 	phRowCountOption++;

// }

// /** Removes a selected option's download folder and reports the server result. */
// function phRemoveOptionFolder(data, url) {



// 	PhocaCartAdmin.request(url, {data}).then((response) => {
// 			if ( response.status == 1 ){
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop", phGetMsg(' &nbsp; ', 1));
// 				document.querySelector("#ph-ajaxtop")?.classList.remove('d-none');
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop-message", phGetMsg(response.message, 0));
// 				phCloseMsgBoxSuccess();
// 			} else if (response.status == 2) {
// 				// No folder existed, so there is nothing to report.
// 			} else {
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop", phGetMsg(' &nbsp; ', 1));
// 				document.querySelector("#ph-ajaxtop")?.classList.remove('d-none');
// 				PhocaCartAdmin.setHtml("#ph-ajaxtop-message", phGetMsg(response.error, 0));
// 				phCloseMsgBoxError();
// 			}
// 		}).catch((error) => console.error('Phoca Cart admin request failed:', error));
// }

// /** Removes an attribute option row and its associated private download folder. */
// function phRemoveRowOptionParent(id, attrid, url) {

// 	// Remove the option's download folder before removing its row from the page.
// 	var idDownloadFolder = '#jform_optiondownload_folder' + attrid + id;
// 	var downloadFolder = document.querySelector(idDownloadFolder)?.value || '';

// 	const data = {};
// 	data['task'] 	= 'removefolder';
// 	data['folder'] 	= {0: downloadFolder};
// 	phRemoveOptionFolder(data, url);

// 	PhocaCartAdmin.remove('#phOptionBox' + attrid + id);
// 	var phCountRowOption = document.querySelectorAll('.ph-row-option-attrid' + attrid).length;
// 	if (phCountRowOption == 0) {
// 		PhocaCartAdmin.clear('#phrowboxoptionjs' + attrid);
// 		PhocaCartAdmin.clear('#phrowboxoption' + attrid);
// 	}
// 	// Do not decrement row IDs: each newly added row needs a unique identifier.
// }

// /** Appends an attribute row and advances its unique row ID. */
// function phAddRowAttributeParent(newRow) {
// 	PhocaCartAdmin.appendHtml('#phrowboxattribute', newRow);
// 	phRowCountAttribute++;
// }

// /** Removes an attribute row and any download folders used by its options. */
// function phRemoveRowAttributeParent(id, url) {

// 	// Collect option folders so they can be removed with the parent attribute.
// 	var attrOptions = document.querySelectorAll("#phAttributeBox" + id + " [data-attribute-id='" + id + "']");
// 	var foldersToDelete = [];
// 	for(var i = 0; i < attrOptions.length; i++){
//     	foldersToDelete.push(attrOptions[i].value);
// 	}

// 	if (foldersToDelete.length !== 0) {
// 		const data = {};
// 		data['task'] 	= 'removefolder';
// 		data['folder'] 	= foldersToDelete;
// 		phRemoveOptionFolder(data, url);
// 	}

// 	PhocaCartAdmin.remove('#phAttributeBox' + id);
// 	var phCountRowAttribute = document.querySelectorAll('.ph-row-attribute').length;
// 	if (phCountRowAttribute == 0) {
// 		PhocaCartAdmin.clear('#phrowboxattribute');
// 	}
// 	// Do not decrement row IDs: each newly added row needs a unique identifier.
// }


// /** Adds a specification row and adds the heading when this is the first row. */
// function phAddRowSpecificationParent(newRow, newHeader) {
// 	var phCountRowSpecification = document.querySelectorAll('.ph-row-specification').length;
// 	if(phCountRowSpecification == 0) {
// 		PhocaCartAdmin.appendHtml('#phrowboxspecification', newHeader);
// 	}
// 	PhocaCartAdmin.appendHtml('#phrowboxspecification', newRow);

// 	// The Phoca Cart color picker initializes dynamically inserted color inputs.

// 	phRowCountSpecification++;
// }

// /** Removes a specification row and clears the heading when no rows remain. */
// function phRemoveRowSpecification(id) {
// 	PhocaCartAdmin.remove('#phSpecificationBox' + id);
// 	var phCountRowSpecification = document.querySelectorAll('.ph-row-specification').length;
// 	if (phCountRowSpecification == 0) {
// 		PhocaCartAdmin.clear('#phrowboxspecification');
// 		PhocaCartAdmin.clear('#phrowboxspecificationheader');
// 	}
// }


// /** Appends a product image row and advances its unique row ID. */
// function phAddRowImageParent(newRow) {
// 	PhocaCartAdmin.appendHtml('#phrowboximage', newRow);
// 	phRowCountImage++;
// }

// /** Removes a product image row and clears its container when it becomes empty. */
// function phRemoveRowImage(id) {
// 	PhocaCartAdmin.remove('#phrowimage' + id);
// 	var phCountRowImage = document.querySelectorAll('.ph-row-image').length;
// 	if (phCountRowImage == 0) {
// 		PhocaCartAdmin.clear('#phrowboximage');
// 	}
// 	// Do not decrement row IDs: each newly added row needs a unique identifier.
// }

// /** Adds a discount row, its first-row heading, and calendar widgets if needed. */
// function phAddRowDiscountParent(newRow, newHeader, isCompatible) {
// 	var phCountRowDiscount = document.querySelectorAll('.ph-row-discount').length;
// 	if(phCountRowDiscount == 0) {
// 		PhocaCartAdmin.appendHtml('#phrowboxdiscount', newHeader);
// 	}

// 	PhocaCartAdmin.appendHtml('#phrowboxdiscount', newRow);
// 	phRowCountDiscount++;

// 	if(isCompatible) {
// 		var elements = document.querySelectorAll(".field-calendar");
// 		for (let i = 0; i < elements.length; i++) {
// 			JoomlaCalendar.init(elements[i]);
// 		}
// 	}
// 	// Joomla calendar controls are initialized directly after each inserted row.
// }

// /** Removes a discount row and clears its heading when no rows remain. */
// function phRemoveRowDiscount(id) {
// 	PhocaCartAdmin.remove('#phDiscountBox' + id);
// 	var phCountRowDiscount = document.querySelectorAll('.ph-row-discount').length;
// 	if (phCountRowDiscount == 0) {
// 		PhocaCartAdmin.clear('#phrowboxdiscount');
// 		PhocaCartAdmin.clear('#phrowboxdiscountheader');
// 	}
// }

// /** Adds a price-history row and initializes calendar widgets if needed. */
// function phAddRowPricehistoryParent(newRow, isCompatible) {
// 	PhocaCartAdmin.appendHtml('#phrowboxpricehistory', newRow);
// 	phRowCountPricehistory++;
// 	if(isCompatible) {
// 		var elements = document.querySelectorAll(".field-calendar");
// 		for (let i = 0; i < elements.length; i++) {
// 				JoomlaCalendar.init(elements[i]);
// 		}
// 	}
// 	// Joomla calendar controls are initialized directly after each inserted row.
// }

// /** Removes a price-history row and clears its container when it becomes empty. */
// function phRemoveRowPricehistory(id) {
// 	PhocaCartAdmin.remove('#phPricehistoryBox' + id);
// 	var phRowCountPricehistory = document.querySelectorAll('.ph-row-pricehistory').length;
// 	if (phRowCountPricehistory == 0) {
// 		PhocaCartAdmin.clear('#phrowboxpricehistory');
// 	}
// }
function phBuildWizardStatusMarkup(containerClass, iconClass, languageKey) {
	const container = document.createElement('div');
	container.className = containerClass;
	const icon = document.createElement('span');
	icon.className = iconClass;
	container.appendChild(icon);
	container.appendChild(document.createTextNode(` ${Joomla.Text._(languageKey)}`));
	return container.outerHTML;
}

/** Builds translated status markup and refreshes the wizard's setup checks. */
function phDoRequestWizard(url) {
	const status = {
		phTrue: phBuildWizardStatusMarkup('ph-true', 'glyphicon glyphicon-ok icon-ok', 'COM_PHOCACART_CREATED'),
		phTrueAdd: phBuildWizardStatusMarkup('ph-true', 'glyphicon glyphicon-ok icon-ok', 'COM_PHOCACART_ADDED'),
		phTrueEdit: phBuildWizardStatusMarkup('ph-true', 'glyphicon glyphicon-ok icon-ok', 'COM_PHOCACART_EDITED'),
		phTrueAll: 1,
		phFalse: phBuildWizardStatusMarkup('ph-false', 'glyphicon glyphicon-remove icon-remove', 'COM_PHOCACART_NOT_CREATED_YET'),
		phFalseAdd: phBuildWizardStatusMarkup('ph-false', 'glyphicon glyphicon-remove icon-remove', 'COM_PHOCACART_NOT_ADDED_YET'),
		phFalseEdit: phBuildWizardStatusMarkup('ph-false', 'glyphicon glyphicon-remove icon-remove', 'COM_PHOCACART_NOT_EDITED_YET')
	};
	phDoRequestWizardParent(url, status);
}

document.addEventListener('DOMContentLoaded', () => {
	const wizardPage = document.querySelector('[data-wizard-status-url]');
	const statusUrl = wizardPage?.getAttribute('data-wizard-status-url');
	if (!statusUrl) return;

	phDoRequestWizard(statusUrl);
	let refreshTimer;
	const refreshWizardStatus = () => {
		if (document.hidden) return;
		window.clearTimeout(refreshTimer);
		refreshTimer = window.setTimeout(() => phDoRequestWizard(statusUrl), 100);
	};
	window.addEventListener('focus', refreshWizardStatus);
	document.addEventListener('visibilitychange', refreshWizardStatus);
});

document.addEventListener('click', (event) => {
	const trigger = event.target instanceof Element ? event.target.closest('[data-wizard-url]') : null;
	if (!trigger) return;

	const url = trigger.getAttribute('data-wizard-url');
	if (!url) return;

	PhocaCartAdmin.request(url, {data: {}}).then((response) => {
		if (Number(response.status) !== 1) {
			throw new Error(response.error || response.message || Joomla.Text._('COM_PHOCACART_AJAX_ERROR'));
		}

		if (trigger.getAttribute('data-wizard-close') === '1'
			&& window.parent !== window
			&& typeof window.parent.phCloseModal === 'function') {
			window.parent.phCloseModal();
		}
	}).catch((error) => {
		console.error('Phoca Cart wizard action failed:', error);
	});
});

document.addEventListener('click', (event) => {
	const trigger = event.target instanceof Element
		? event.target.closest('[data-toolbar-task="wizard.backtowizard"]')
		: null;
	if (!trigger) return;

	event.preventDefault();
	Joomla.submitbutton('wizard.backtowizard');
});

/**
 * Loads setup status and updates each wizard row. `s` provides the translated
 * true/false markup; the final all-ready row appears only when every check passes.
 */
function phDoRequestWizardParent(url, s) {
	PhocaCartAdmin.request(url, {data: {}}).then((response) => {
		if (Number(response.status) !== 1) {
			throw new Error(response.error || response.message || Joomla.Text._('COM_PHOCACART_AJAX_ERROR'));
		}

		// Category uses the standard status markup.
		let categoryOutput = s['phFalse'];
		if (Number(response.category) === 1) {
			categoryOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardCategory', categoryOutput);

		// Tax uses the standard status markup.
		let taxOutput = s['phFalse'];
		if (Number(response.tax) === 1) {
			taxOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardTax', taxOutput);

		// Product uses the standard status markup.
		let productOutput = s['phFalse'];
		if (Number(response.product) === 1) {
			productOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardProduct', productOutput);

		// Shipping uses the standard status markup.
		let shippingOutput = s['phFalse'];
		if (Number(response.shipping) === 1) {
			shippingOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardShipping', shippingOutput);

		// Payment uses the standard status markup.
		let paymentOutput = s['phFalse'];
		if (Number(response.payment) === 1) {
			paymentOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardPayment', paymentOutput);

		// Country and region rows use the separate "Add" action markup.
		let countryOutput = s['phFalseAdd'];
		if (Number(response.country) === 1) {
			countryOutput = s['phTrueAdd'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardCountry', countryOutput);

		let regionOutput = s['phFalseAdd'];
		if (Number(response.region) === 1) {
			regionOutput = s['phTrueAdd'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardRegion', regionOutput);

		// Menu uses the standard status markup.
		let menuOutput = s['phFalse'];
		if (Number(response.menu) === 1) {
			menuOutput = s['phTrue'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardMenu', menuOutput);

		// Modules use the separate "Add" action markup.
		let moduleOutput = s['phFalseAdd'];
		if (Number(response.module) === 1) {
			moduleOutput = s['phTrueAdd'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardModule', moduleOutput);

		// Options link to the edit action, so they use the "Edit" indicator markup.
		let optionOutput = s['phFalseEdit'];
		if (Number(response.option) === 1) {
			optionOutput = s['phTrueEdit'];
		} else {
			s['phTrueAll'] = 0;
		}
		PhocaCartAdmin.setHtml('#phResultWizardOption', optionOutput);

		// Show the all-ready row only when every required setup item is present.
		if (Number(s['phTrueAll']) === 1) {
			const allResult = PhocaCartAdmin.select('#phResultWizardAll');
			if (allResult) {
				allResult.style.display = 'block';
			}
		}
	}).catch((error) => {
		console.error('Phoca Cart wizard request failed:', error);
	});
}


// Add Phoca Cart icons to administrator menu items and build the compact submenu.
document.addEventListener('DOMContentLoaded', () => {
	const getParam = (href, name) => {
		if (!href) return null;
		const url = new URL(href, window.location.origin);
		return url.searchParams.get(name);
	};

	document.querySelectorAll('.item-level-3 a[href]').forEach((link) => {
		const href = link.getAttribute('href');
		const option = getParam(href, 'option');
		const view = getParam(href, 'view');
		const context = getParam(href, 'context');

		if (option === 'com_phocacart') {
			if (view) {
				const className = view.replace('phocacart', '');
				link.classList.add('ph-submenu', `ph-submenu-${className}`);
			}

			if (href === 'index.php?option=com_phocacart') {
				link.classList.add('ph-submenu', 'ph-submenu-cp');
			}
		} else if (context === 'com_phocacart.item') {
			/* Link to custom fields and custom field groups */
			const className = view === 'groups' ? 'fieldgroups' : 'fields';
			link.classList.add('ph-submenu', `ph-submenu-${className}`);
		}
	});

	const mainNavLink = document.querySelector('.main-nav-container a[href="index.php?option=com_phocacart"] + ul');
	const container = mainNavLink ? mainNavLink.closest('.main-nav-container') : null;

	if (container) {
		const menu = container.querySelector(':scope > ul');
		if (menu) {
			// Clone the existing Phoca Cart submenu so the compact menu stays in sync
			// with the administrator menu links configured in Joomla.
			const submenu = menu.querySelector('.item-level-2 a[href="index.php?option=com_phocacart"] + ul');
			if (submenu) {
				const phSubmenu = submenu.cloneNode(true);
				phSubmenu.className = 'nav flex-column main-nav metismenu child-open ph-menu';

				phSubmenu.querySelectorAll('li').forEach((li) => {
					li.classList.remove('item-level-3');
					li.classList.add('item-level-1');
				});

				const allContainers = document.querySelectorAll('.main-nav-container');
				// Hide all administrator sidebars while the dedicated Phoca Cart list is open.
				const allMenus = Array.from(allContainers)
					.map((el) => el.querySelector(':scope > ul'))
					.filter(Boolean);

				const backItem = document.createElement('li');
				// The cloned Phoca Cart submenu has its own back control; the main menus
				// are hidden while it is open and restored when the control is clicked.
				backItem.className = 'item item-level-1';
				backItem.innerHTML = `<a href="#" class="no-dropdown ph-submenu ph-submenu-back"><span class="sidebar-item-title">${Joomla.Text._('COM_PHOCACART_MENU_BACK')}</span></a>`;
				phSubmenu.prepend(backItem);

				const phMenuSwitch = phSubmenu.querySelector('.ph-submenu-back');
				phMenuSwitch.addEventListener('click', (e) => {
					e.preventDefault();
					allMenus.forEach((ul) => {
						ul.style.display = 'block';
					});
					phSubmenu.style.display = 'none';
				});

				const phItem = document.createElement('li');
				phItem.className = 'item item-level-1';
				phItem.innerHTML = `<a href="#" class="no-dropdown ph-submenu ph-submenu-phocacart"><span class="sidebar-item-title">${Joomla.Text._('COM_PHOCACART_MENU_PHOCACART')}</span></a>`;
				menu.prepend(phItem);

				const menuSwitch = menu.querySelector('.ph-submenu-phocacart');
				menuSwitch.addEventListener('click', (e) => {
					e.preventDefault();
					phSubmenu.style.display = 'block';
					allMenus.forEach((ul) => {
						ul.style.display = 'none';
					});
				});

				container.appendChild(phSubmenu);
				allMenus.forEach((ul) => {
					ul.style.display = 'none';
				});
			}
		}
	}
});


let phocaToastContainer = null;

/**
 * Displays a localized Bootstrap toast for a background action.
 * @param {string} message Message Text
 * @param {string} type Toast color scheme class success|error
 */
const phocaToast = (message, type) => {
	if (phocaToastContainer === null) {
		phocaToastContainer = document.createElement('div');
		phocaToastContainer.classList.add('toast-container', 'position-fixed', 'bottom-0', 'end-0', 'p-3');

		document.body.appendChild(phocaToastContainer);
	}

	const toast = document.createElement('div');
	toast.classList.add('toast', 'align-items-center', 'bg-gradient');
	if (type === 'success') {
		toast.classList.add('bg-success', 'text-white');
	} else {
		toast.classList.add('bg-danger', 'text-white');
	}
	toast.setAttribute('role', 'alert');
	toast.setAttribute('aria-live', 'assertive');
	toast.setAttribute('aria-atomic', 'true');

	const toastBodyWrapper = document.createElement('div');
	toastBodyWrapper.classList.add('d-flex');

	const toastBody = document.createElement('div');
	toastBody.classList.add('toast-body');
	toastBody.textContent = message;

	const toastButton = document.createElement('button');
	toastButton.setAttribute('type', 'button');
	toastButton.setAttribute('data-bs-dismiss', 'toast');
	toastButton.setAttribute('aria-label', Joomla.Text._('COM_PHOCACART_AJAX_CLOSE'));
	toastButton.classList.add('btn-close', 'btn-close-white', 'me-2', 'm-auto');

	toast.appendChild(toastBodyWrapper);
	toastBodyWrapper.appendChild(toastBody);
	toastBodyWrapper.appendChild(toastButton);

	phocaToastContainer.appendChild(toast);

	const bootstrapToast = new bootstrap.Toast(toast);
	bootstrapToast.show();
};

const phocaAjax = () => {
	// data-phajax contains the POST payload; a successful response replaces both
	// the link's next action and its label/content for the next click.
	const targets = document.querySelectorAll('[data-phajax]');
	targets.forEach((target) => {
		target.addEventListener('click', async (e) => {
			e.preventDefault();
			e.stopPropagation();
			try {
				const response = await PhocaCartAdmin.request(target.href, {
					method: 'POST',
					body: target.getAttribute('data-phajax'),
					headers: {'Content-Type': 'application/x-www-form-urlencoded'}
				});
				if (response.success) {
					phocaToast(response.message, 'success');
					target.setAttribute('data-phajax', response.data.phajax);
					target.innerHTML = response.data.content;
				} else {
					phocaToast(response.message, 'error');
				}
			} catch (error) {
				console.error('Phoca Cart AJAX action failed:', error);
				phocaToast(Joomla.Text._('COM_PHOCACART_AJAX_ERROR'), 'error');
			}
		});
	});
};

// Enable links that exchange their action and rendered content without reloading.
document.addEventListener('DOMContentLoaded', function() {
	phocaAjax();
});

/* Barcode scanning: collect fast keystrokes, then search or open the matching item. */
const phVars = Joomla.getOptions('phVars') || {};
const phParams = Joomla.getOptions('phParams') || {};
let phScannerInput = '';
let phLastScannerClear = 0;
const phScannerItemUrl = 'index.php?option=com_phocacart&view=itema&format=json&tmpl=component&' + phVars.token + '=1';
const phScannerItemEditUrl = 'index.php?option=com_phocacart&task=item.edit';

/** Looks up a scanned product and opens its edit page when it exists. */
async function phOpenScannedItem(searchValue) {
	const searchUrl = `${phScannerItemUrl}&q=${encodeURIComponent(searchValue)}`;
	const response = await PhocaCartAdmin.request(searchUrl, {data: {}});
	const firstItem = response.items?.[0];

	if (Number(response.status) === 1 && Number(firstItem?.id) > 0) {
		window.location.href = `${phScannerItemEditUrl}&id=${firstItem.id}`;
	}
}

document.addEventListener('DOMContentLoaded', () => {
	// This scanner option is only used on the product list. Mode 1 submits the
	// barcode as a normal search; mode 2 also tries to open the matching product.
	const scannerMode = Number(phParams.barcode_scanning_product_list);
	const searchField = document.getElementById('filter_search');
	const itemList = document.getElementById('phocacartitems');
	if (scannerMode === 0 || !searchField || !itemList) return;

	document.addEventListener('keydown', (event) => {
		if (event.ctrlKey || event.altKey) return;

		// A half-second pause marks the end of one scanner input.
		window.clearTimeout(phLastScannerClear);
		phLastScannerClear = window.setTimeout(() => {
			phScannerInput = '';
		}, 500);

		if (event.key === 'Enter') {
			searchField.value = phScannerInput;

			if (scannerMode === 2) {
				// Keep the normal search submission as a fallback if lookup finds no item.
				phOpenScannedItem(phScannerInput).catch((error) => {
					console.error('Phoca Cart barcode lookup failed:', error);
				});
			}

			searchField.form.submit();
			return;
		}

		// Older browsers report the Space key by name; modern ones report " ".
		if (event.key === 'Space') {
			phScannerInput += ' ';
		} else if (event.key.length === 1) {
			// Ignore navigation keys such as F12 and Backspace; collect characters only.
			phScannerInput += event.key;
		}
	});
});

document.addEventListener('change', function(event) {
	const select = event.target;
	if (!select.matches('select.ph-js-admin-auto-submit')) {
		return;
	}

	if (!select.form) {
		console.error('Administrator auto-submit select has no form.');
		return;
	}

	select.form.submit();
});
