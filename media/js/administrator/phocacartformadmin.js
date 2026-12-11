/*
 * Phoca Cart Admin Form
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
const phAdminLang = Joomla.getOptions('phLang') || {};

/**
 * Builds the standard token-protected JSON URL for a Phoca Cart administrator view.
 * @param {string} view The component JSON view, for example "attributea" or "imagea"
 */
function phGetAdminJsonUrl(view) {
	// Joomla checks the active form token on every administrator JSON request.
	const token = Joomla.getOptions('phVars')?.token;
	const query = new URLSearchParams({
		option: 'com_phocacart',
		view,
		format: 'json',
		tmpl: 'component'
	});
	query.set(token, '1');
	return `index.php?${query.toString()}`;
}

/** Creates the shared Joomla modal shell used by the file and image pickers. */
function phRenderModalWindow(id, title) {
	// Remove a stale backdrop/container left by a picker that did not close cleanly.
	document.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
	document.getElementById('phModalContainer')?.remove();

	const container = document.createElement('div');
	container.id = 'phModalContainer';
	container.innerHTML = `<div tabindex="-1" role="dialog" class="joomla-modal modal fade">
		<div class="modal-dialog modal-lg jviewport-width80"><div class="modal-content">
			<div class="modal-header"><h3 class="modal-title"></h3>
				<button type="button" class="btn-close novalidate" data-bs-dismiss="modal"></button></div>
			<div class="modal-body jviewport-height80"><iframe frameborder="0"></iframe></div>
			<div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal"></button></div>
		</div></div></div>`;
	document.body.appendChild(container);

	const modal = container.querySelector('.modal');
	modal.id = id;
	const closeLabel = phAdminLang.COM_PHOCACART_CLOSE || '';
	// Set translated text as text, not markup, because picker titles come from fields.
	modal.querySelector('.modal-title').textContent = title;
	modal.querySelector('.btn-close').setAttribute('aria-label', closeLabel);
	modal.querySelector('.modal-footer button').textContent = closeLabel;
	bootstrap.Modal.getOrCreateInstance(modal).show();
	return modal;
}

/** Sends the thumbnail-generation request and updates the shared AJAX message box. */
function phDoRequest(url, data, msg) {
	window.phRequestActive = Number(window.phRequestActive || 0) + 1;
	const messageBox = document.getElementById('ph-ajaxtop');
	if (messageBox) {
		messageBox.innerHTML = phGetMsg(msg, 1);
		messageBox.style.display = 'block';
		messageBox.classList.remove('d-none');
		window.phStartMsgBoxProgress(30000);
	}
	PhocaCartAdmin.request(url, {data}).then((response) => {
		const status = Number(response.status);
		if (status === 2) {
			messageBox?.classList.add('d-none');
			document.querySelectorAll('.ph-result-txt').forEach((element) => element.remove());
		} else if (status === 1) {
			PhocaCartAdmin.setHtml('#ph-ajaxtop-message', phGetMsg(response.message, 0));
			phCloseMsgBoxSuccess();
		} else {
			PhocaCartAdmin.setHtml('#ph-ajaxtop-message', phGetMsg(response.error, 0));
			phCloseMsgBoxError();
		}
	}).catch((error) => {
		PhocaCartAdmin.setHtml('#ph-ajaxtop-message', phGetMsg(error.message, 0));
		phCloseMsgBoxError();
	}).finally(() => {
		window.phRequestActive = Math.max(0, Number(window.phRequestActive || 0) - 1);
	});
}

function phHideModals() {
	// Picker pages call this through their parent window after a value is selected.
	document.querySelectorAll('.modal.show').forEach((modal) => {
		bootstrap.Modal.getOrCreateInstance(modal).hide();
	});
}

function phGetDynamicModalUrl(frame, trigger) {
	const modalId = frame.getAttribute('data-modal-id');
	let url = frame.getAttribute('data-iframe-link') || trigger?.getAttribute('data-src') || '';
	if (!url) return '';

	if (modalId === 'phFileDownloadNameModalO') {
		const folderId = trigger?.getAttribute('data-id-folder');
		const folder = folderId ? document.getElementById(folderId)?.value || '' : '';
		const parsedUrl = new URL(url, window.location.href);
		parsedUrl.searchParams.set('folder', folder);
		parsedUrl.searchParams.set('downloadfolder', folder);
		url = parsedUrl.href;
	}

	return url;
}

function phFindDynamicModalTrigger(target) {
	if (!(target instanceof Element)) return null;

	let element = target;
	while (element && element !== document.documentElement) {
		if (element.hasAttribute('data-modal-id')
			|| Array.from(element.classList).some((className) => className.endsWith('ModalButton'))) {
			return element;
		}
		element = element.parentElement;
	}

	return null;
}

function phSetDynamicModalFrameSize(frame, trigger) {
	const width = trigger?.getAttribute('data-width') || frame.getAttribute('data-modal-width');
	if (width) frame.setAttribute('width', width);
	frame.setAttribute('height', String(Math.max(window.innerHeight - 200, 0)));
}

function phInitializeDynamicAdminModals() {
	document.querySelectorAll('iframe.ph-js-dynamic-modal-iframe').forEach((frame) => {
		const modalId = frame.getAttribute('data-modal-id');
		const modal = modalId ? document.getElementById(modalId) : null;
		if (!modal) return;

		[
			'data-iframe-link',
			'data-iframe-class',
			'data-page-class',
			'data-reload',
			'data-modal-width',
			'data-auto-open'
		].forEach((attribute) => {
			modal.setAttribute(attribute, frame.getAttribute(attribute) || '');
		});

		Array.from(document.getElementsByClassName(`${modalId}ModalButton`)).forEach((trigger) => {
			trigger.setAttribute('data-modal-id', modalId);
		});

		frame.addEventListener('load', () => {
			const iframeBody = frame.contentDocument?.body;
			if (!iframeBody) return;

			iframeBody.classList.add('ph-body-iframe');
			const iframeClasses = (frame.getAttribute('data-iframe-class') || '').split(/\s+/).filter(Boolean);
			iframeBody.classList.add(...iframeClasses);

			const pageClass = frame.getAttribute('data-page-class');
			if (pageClass) {
				const page = frame.contentDocument.getElementsByClassName(pageClass)[0];
				if (Number(page?.getAttribute('data-page')) > 0) {
					const modalBody = modal.querySelector('.modal-body');
					if (modalBody) modalBody.style.background = '#ffffff';
				}
			}
		});

		modal.addEventListener('hidden.bs.modal', () => {
			if (modal.getAttribute('data-reload') !== '1') return;
			window.phShowAdminOverlay?.();
			window.setTimeout(() => window.parent.location.reload(), 10);
		});

		if (modal.getAttribute('data-auto-open') === '1') {
			const url = phGetDynamicModalUrl(frame, null);
			phSetDynamicModalFrameSize(frame, null);
			if (url) frame.src = url;
			bootstrap.Modal.getOrCreateInstance(modal).show();
		}
	});

	document.addEventListener('click', (event) => {
		const trigger = phFindDynamicModalTrigger(event.target);
		if (!trigger) return;

		const modalButtonClass = Array.from(trigger.classList).find((className) => className.endsWith('ModalButton'));
		const modalId = trigger.getAttribute('data-modal-id')
			|| modalButtonClass?.slice(0, -'ModalButton'.length);
		const modal = modalId ? document.getElementById(modalId) : null;
		const frame = modal?.querySelector('iframe.ph-js-dynamic-modal-iframe');
		if (!modal || !frame) return;

		trigger.setAttribute('data-modal-id', modalId);
		phSetDynamicModalFrameSize(frame, trigger);
		const url = phGetDynamicModalUrl(frame, trigger);
		if (url) frame.src = url;
	});

	window.phCloseModal = function () {
		const modal = document.querySelector('.modal.show');
		if (!modal) return;
		const modalBody = modal.querySelector('.modal-body');
		if (modalBody) modalBody.style.background = '';
		bootstrap.Modal.getOrCreateInstance(modal).hide();
	};
}

document.addEventListener('DOMContentLoaded', phInitializeDynamicAdminModals);

const phTrackingPreviewBases = new WeakMap();
function phUpdateTrackingPreview(container) {
	const sourceId = container.getAttribute('data-tracking-source');
	const targetClass = container.getAttribute('data-tracking-target');
	const source = sourceId ? document.getElementById(sourceId) : null;
	const target = targetClass ? container.getElementsByClassName(targetClass)[0] : null;
	if (!source || !target) return;

	if (!phTrackingPreviewBases.has(container)) {
		phTrackingPreviewBases.set(container, target.value);
	}
	target.value = phTrackingPreviewBases.get(container) + source.value;
}

document.addEventListener('DOMContentLoaded', () => {
	document.querySelectorAll('[data-tracking-source][data-tracking-target]').forEach(phUpdateTrackingPreview);
});

document.addEventListener('input', (event) => {
	if (!(event.target instanceof Element)) return;
	const container = event.target.closest('[data-tracking-source][data-tracking-target]');
	if (!container || event.target.id !== container.getAttribute('data-tracking-source')) return;
	phUpdateTrackingPreview(container);
});


/* 
item edit, link current attributes, paste current attribute in Attributes tab
administrator/components/com_phocacart/tmpl/editcurrentattributesoptions/default.php
*/
/* ProductFile, PublicFile */
/** Returns a selected file name to its parent form and closes the picker modal. */
function phAddValueFile(id, title) {
	const field = document.getElementById(id);
	if (field) field.value = title;
	phHideModals();
}

/* CurrentAttributesOptions */
/** Returns the selected attribute options text to its parent form. */
function phAddValueCurrentAttributesOptions(id, title) {
	phAddValueFile(id, title);
}


/*
manager window - paste selected image, change the preview
administrator/components/com_phocacart/tmpl/manager/default_file.php
*/
/* Image */
/** Sets a selected image and optionally regenerates its thumbnail and preview. */
function phAddValueImage(id, title, params) {
	const field = document.getElementById(id);
	if (field) field.value = title;
	phHideModals();
	if (params.request == 1) {
		// The manager has saved the image; now refresh the generated thumbnail.
		const data = {filename: encodeURIComponent(title), manager: params.manager};
		const image = title.trim() ? params.pathimage + title : '';
		phChangePreviewImage(id, image);
		phDoRequest(params.requesturl, data, params.requestmsg);
	}
}

/* Image preview - product/category - change image for preview in admin in tooltip */
/** Replaces the preview next to a form field with an image or the empty-state icon. */
function phChangePreviewImage(id, image) {
	const field = document.getElementById(id);
	// Dynamically added rows may not give the adjacent preview its own field ID.
	const preview = field?.previousElementSibling?.querySelector('.phTooltipImagePreview');
	if (!preview) return true;
	if (image) {
		const img = document.createElement('img');
		img.src = image;
		img.alt = '';
		preview.replaceChildren(img);
	} else {

		// Dynamically added form fields do not set right ID for other tags except input
		const icon = document.createElement('span');
		icon.className = 'glyphicon glyphicon-ban-circle ban-circle';
		preview.replaceChildren(icon);
	}
	return true;
}

/** Updates an image preview and asks the server to create the requested thumbnail. */
function phHandleImageChange(field) {
	const filename = field.value;
	const data = {filename: encodeURIComponent(filename), manager: field.getAttribute('data-manager')};
	phChangePreviewImage(field.id, filename.trim() ? field.getAttribute('data-pathimage') + filename : '');
	phDoRequest(field.getAttribute('data-requesturl'), data, field.getAttribute('data-requestmsg'));
}

document.addEventListener('input', (event) => {
	const field = event.target;
	if (!(field instanceof HTMLInputElement) || !field.matches('.calc-price, .calc-percent')) return;

	const basePriceAttribute = field.getAttribute('data-base-price');
	const priceIndex = field.getAttribute('data-price-index');
	if (basePriceAttribute === null || basePriceAttribute.trim() === '') return;
	const basePrice = Number(basePriceAttribute);
	const value = Number(field.value);
	if (!Number.isFinite(basePrice) || !Number.isFinite(value) || !priceIndex) return;

	if (field.matches('.calc-price')) {
		if (!basePrice) return;
		const percent = ((basePrice - value) / (basePrice / 100));
		const percentField = document.getElementById(`calc-percent${priceIndex}`);
		if (Number.isFinite(percent) && percentField) percentField.value = String(percent);
		return;
	}

	const price = basePrice * (100 - value) / 100;
	const priceField = document.getElementById(`calc-price${priceIndex}`);
	if (Number.isFinite(price) && priceField) priceField.value = String(price);
});

function phSubmitAdminEditForm(form, task) {
	const taskPrefix = form.getAttribute('data-task-prefix');
	const isCancel = task === `${taskPrefix}.cancel`;
	const isWizardBack = task === 'wizard.backtowizard'
		&& form.getAttribute('data-require-catid-multiple') === '1';

	if (form.getAttribute('data-require-catid-multiple') === '1' && !isCancel && !isWizardBack) {
		const categorySelected = Array.from(form.querySelectorAll('[name*="jform[catid_multiple]"]'))
			.some((field) => Array.from(field.selectedOptions || []).some((option) => option.value));
		if (!categorySelected) {
			window.alert(`${Joomla.Text._('JGLOBAL_VALIDATION_FORM_FAILED')} - ${Joomla.Text._('COM_PHOCACART_ERROR_CATEGORY_NOT_SELECTED')}`);
			return;
		}
	}

	if (isCancel || isWizardBack || document.formvalidator.isValid(form)) {
		Joomla.submitform(task, form);
		const modalId = form.getAttribute('data-parent-modal-id');
		if (modalId && task !== `${taskPrefix}.apply` && window.parent !== window) {
			const modal = window.parent.document.getElementById(modalId);
			if (modal) window.parent.bootstrap?.Modal?.getInstance(modal)?.hide();
		}
		return;
	}

	Joomla.renderMessages({error: [Joomla.Text._('JGLOBAL_VALIDATION_FORM_FAILED')]});
}

function phWaitForAdminRequests(form, task, attempt = 0) {
	if (Number(window.phRequestActive || 0) > 0 && attempt < 30) {
		window.setTimeout(() => phWaitForAdminRequests(form, task, attempt + 1), 1000);
		return;
	}

	phSubmitAdminEditForm(form, task);
}

window.Joomla.submitbutton = function(task) {
	const form = document.getElementById('adminForm');
	if (!form) {
		Joomla.submitform(task);
		return;
	}

	const taskPrefix = form.getAttribute('data-task-prefix');
	if (!taskPrefix || (!task.startsWith(`${taskPrefix}.`) && task !== 'wizard.backtowizard')) {
		Joomla.submitform(task, form);
		return;
	}

	phWaitForAdminRequests(form, task);
};

document.addEventListener('change', (event) => {
	const field = event.target.closest('.imageCreateThumbs');
	if (!field) return;
	phHandleImageChange(field);
});

/**
 * Shared replacement for the four former j Query click handlers below:
 * - ProductFile: a.phProductFileModalButton
 * - PublicFile: a.phPublicFileModalButton
 * - ImageFile: a.phImageFileModalButton
 * - CurrentAttributesOptions: a.phCurrentAttributesOptionsModalButton
 * It builds the modal ID, fills the picker URL with the current field context,
 * then loads that URL into the modal iframe.
 * @param {HTMLAnchorElement} link The clicked picker button; its previous sibling is the field
 * @param {'ProductFile'|'PublicFile'|'ImageFile'|'CurrentAttributesOptions'} type Picker behavior
 */
function phOpenAdminPicker(link, type) {
	// data-id is unreliable on dynamically inserted subform fields, so the input
	// immediately before the picker link is the authoritative field ID.
	const input = link.previousElementSibling;
	if (!input?.id) return;
	const id = input.id;
	const title = link.getAttribute('data-title') || '';
	let src = link.getAttribute('data-src') || '';
	const modalId = `ph${type}ModalName${id}`;
	const width = link.getAttribute('data-width') || 700;
	const params = new URLSearchParams();
	// All pickers receive the ID of the input they will update when a choice is made.
	src = src.replaceAll('{ph-field-id}', id);

	if (type === 'ProductFile') {
		// Product files need the private download folder associated with this field.
		// Main download fields use jform_download_file; nested rows use
		// __download_file. Prefer that matching folder, then fall back to the main one.
		let folderId = id.replace('jform_download_file', 'jform_download_folder')
			.replace('__download_file', '__download_folder');
		const folder = document.getElementById(folderId) || document.getElementById('jform_download_folder');
		params.set('folder', folder?.value || '');
		params.set('downloadfolder', folder?.value || '');
	} else if (type === 'PublicFile') {
		// Public files deliberately have no private download folder.
		params.set('folder', '');
		params.set('downloadfolder', '');
	} else if (type === 'CurrentAttributesOptions') {
		// An options subform needs its parent attribute alias/title to filter choices.
		// When we have options subform:
		// jform_attributes__attributes0__options__options0__current_options
		// We want to get its parent (attributes):
		// jform_attributes__attributes0
		// In Options such substring is found and parent created.
		// In Attributes such substring is not found, so parentId is cleared below.
		let parentId = id.split('__options')[0];
		if (parentId === id) parentId = '';
		if (parentId) {
			const alias = Array.from(document.querySelectorAll('input[id]')).find((field) => field.id.startsWith(parentId + '__alias'));
			const parentTitle = Array.from(document.querySelectorAll('input[id]')).find((field) => field.id.startsWith(parentId + '__title'));
			params.set('parentattributealias', alias?.value || '');
			params.set('parentattributetitle', parentTitle?.value || '');
		}
		const categoryIds = [];
		// Limit available options to the categories currently selected on the product.
		document.querySelectorAll('[name*="jform[catid_multiple]"]').forEach((field) => {
			if (field instanceof HTMLSelectElement && field.multiple) {
				categoryIds.push(...Array.from(field.selectedOptions, (option) => option.value));
			} else if (field.value) {
				categoryIds.push(field.value);
			}
		});
		params.set('cid', categoryIds.join(','));
		// The picker endpoint uses these placeholders to return the choice to the
		// correct field and, for nested options, its parent attribute subform.
		src = src.replaceAll('{ph-field-parent-id}', parentId);
	}

	// Add picker-specific parameters while preserving the original field placeholders.
	if (params.size) src += (src.includes('?') ? '&' : '?') + params.toString();
	const modal = phRenderModalWindow(modalId, title);
	const iframe = modal.querySelector('iframe');
	iframe.src = src;
	iframe.width = width;
	iframe.height = Math.max(200, window.innerHeight - 200);
}

	// These selectors connect each original picker button to its URL/modal behavior.
	const phAdminPickerTypes = [
	['a.phProductFileModalButton', 'ProductFile'],
	['a.phPublicFileModalButton', 'PublicFile'],
	['a.phImageFileModalButton', 'ImageFile'],
	['a.phCurrentAttributesOptionsModalButton', 'CurrentAttributesOptions']
];

// Delegate at document level so picker links in newly added subform rows work too.
document.addEventListener('click', (event) => {
	for (const [selector, type] of phAdminPickerTypes) {
		const link = event.target.closest(selector);
		if (!link) continue;
		event.preventDefault();
		phOpenAdminPicker(link, type);
		return;
	}
});


// New attribute-option rows need a fresh token and private download folder.
// Additional download-file rows need only a token because they have no folder field.
document.addEventListener('subform-row-add', async (event) => {

	const row = event.detail?.row;
	const baseName = row?.getAttribute('data-base-name');
	if (!row || !['options', 'additional_download_files'].includes(baseName)) return;

	// Resolve fields inside this exact new row so Joomla's generated nested IDs do
	// not affect which token field receives the response.
	const tokenField = row.querySelector('[name$="[download_token]"]');
	const folderField = row.querySelector('[name$="[download_folder]"]');
	if (!tokenField) return;
	const url = phGetAdminJsonUrl('attributea');
	try {
		const response = await PhocaCartAdmin.request(url, {data: {task: 'gettoken'}});
		// JsonView returns status as the string '1'; normalize it before comparison.
		if (Number(response.status) === 1) {
			if (baseName === 'options' && folderField) folderField.value = response.folder;
			tokenField.value = response.token;
		} else {
			phShowAdminError(response.error);
		}
	} catch (error) {
		phShowAdminError(error.message);
	}
});

// Removing an attribute-option row also removes its private download folder.
document.addEventListener('subform-row-remove', async (event) => {
	const row = event.detail?.row;
	if (!row || row.getAttribute('data-base-name') !== 'options') return;
	// Joomla dispatches this after row removal has been requested; the event cannot
	// be cancelled here, so delete the associated folder as a follow-up request.
	// Read the folder from the row being removed instead of reconstructing a global ID.
	const folder = row.querySelector('[name$="[download_folder]"]')?.value || '';
	const url = phGetAdminJsonUrl('attributea');
	try {
		const response = await PhocaCartAdmin.request(url, {data: {task: 'removefolder', folder: {0: folder}}});
		const status = Number(response.status);
		if (status === 1) phShowAdminMessage(response.message, true);
		else if (status !== 2) phShowAdminError(response.error);
	} catch (error) {
		phShowAdminError(error.message);
	}
});

/** Shows a message through the shared AJAX message box and starts its timer. */
function phShowAdminMessage(message, success) {
	PhocaCartAdmin.setHtml('#ph-ajaxtop', phGetMsg(' &nbsp; ', 1));
	const messageBox = document.getElementById('ph-ajaxtop');
	if (messageBox) {
		messageBox.style.display = 'block';
		messageBox.classList.remove('d-none');
	}
	PhocaCartAdmin.setHtml('#ph-ajaxtop-message', phGetMsg(message, 0));
	if (success) {
		phCloseMsgBoxSuccess();
		return;
	}
	phCloseMsgBoxError();
}

/** Shows a request error, falling back to the component's localized AJAX error. */
function phShowAdminError(message) {
	phShowAdminMessage(message || Joomla.Text._('COM_PHOCACART_AJAX_ERROR'), false);
}

// Accept pasted image data on thumbnail fields, save it, then refresh the preview.
document.addEventListener('paste', async (event) => {
	const field = event.target.closest('.imageCreateThumbs');
	if (!field) return;
	// Ignore non-image clipboard content. For an image, read the data URL and send
	// its MIME header and base64 payload separately to the image endpoint.
	const imageItem = Array.from(event.clipboardData?.items || []).find((item) => item.type.startsWith('image/'));
	const blob = imageItem?.getAsFile();
	if (!blob) return;
	event.preventDefault();

	try {
		const imageDataUrl = await new Promise((resolve, reject) => {
			const reader = new FileReader();
			reader.onload = () => resolve(reader.result);
			reader.onerror = () => reject(reader.error);
			reader.readAsDataURL(blob);
		});
		const [imageFormat, imageData] = imageDataUrl.split(',');
		const title = document.getElementById('jform_title')?.value || '';
		if (!title) {
			// The server uses the product title as the pasted image's file name.
			phShowAdminError(phAdminLang.COM_PHOCACART_ERROR_TITLE_NOT_SET);
			return;
		}

		const url = phGetAdminJsonUrl('imagea');
		const response = await PhocaCartAdmin.request(url, {
			data: {image: imageData, imagetitle: title, imageformat: imageFormat}
		});
		if (Number(response.status) !== 1) {
			phShowAdminError(response.error);
			return;
		}

		phShowAdminMessage(response.message, true);
		if (response.file) {
			field.value = response.file;
			phChangePreviewImage(field.id, (field.getAttribute('data-pathimage') || '') + response.file);
			phDoRequest(field.getAttribute('data-requesturl'), {
				filename: encodeURIComponent(response.file), manager: field.getAttribute('data-manager')
			}, field.getAttribute('data-requestmsg'));
		}
	} catch (error) {
		phShowAdminError(error.message);
	}
});

function phParseJsonObject(value, description) {
	try {
		const parsed = JSON.parse(value || '{}');
		if (Array.isArray(parsed) && parsed.length === 0) return {};
		if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
			throw new TypeError(`${description} must be a JSON object`);
		}
		return parsed;
	} catch (error) {
		console.error(`Unable to read ${description}`, error);
		return null;
	}
}

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;

	const picker = event.target.closest('.ph-js-picker-select');
	if (picker) {
		event.preventDefault();
		const parentWindow = window.parent;
		const pickerType = picker.getAttribute('data-picker-type');
		const field = picker.getAttribute('data-field');
		const value = picker.getAttribute('data-value');
		const params = phParseJsonObject(picker.getAttribute('data-params'), 'picker parameters');
		if (!field || value === null || !params) return;

		if (pickerType === 'image' && typeof parentWindow.phAddValueImage === 'function') {
			parentWindow.phAddValueImage(field, value, params);
		} else if (pickerType === 'file' && typeof parentWindow.phAddValueFile === 'function') {
			parentWindow.phAddValueFile(field, value);
		} else {
			console.error(`No parent picker handler is available for "${pickerType}"`);
		}
		return;
	}

	const currentAttribute = event.target.closest('.ph-js-current-attr-select');
	if (currentAttribute) {
		event.preventDefault();
		const fields = phParseJsonObject(currentAttribute.getAttribute('data-fields'), 'attribute field values');
		const setter = window.parent.phAddValueCurrentAttributesOptions;
		if (!fields) return;
		if (typeof setter !== 'function') {
			console.error('The parent attribute picker handler is not available');
			return;
		}
		Object.entries(fields).forEach(([field, value]) => {
			setter.call(window.parent, field, String(value ?? ''));
		});
		return;
	}

	const selectLink = event.target.closest('a.select-link[data-function]');
	if (selectLink) {
		event.preventDefault();
		const parentWindow = window.parent;
		const callbackName = selectLink.getAttribute('data-function');
		const callback = parentWindow[callbackName];
		if (typeof callback !== 'function') {
			console.error(`The modal selection callback "${callbackName}" is not available`);
			return;
		}
		callback.call(
			parentWindow,
			selectLink.getAttribute('data-id'),
			selectLink.getAttribute('data-title'),
			null,
			selectLink.getAttribute('data-uri'),
			selectLink.getAttribute('data-language'),
			null
		);
	}
});

function phRegisterModalSelectCallbacks(root = document) {
	const fields = [];
	if (root instanceof Element && root.matches('[data-modal-select-callback]')) fields.push(root);
	fields.push(...root.querySelectorAll('[data-modal-select-callback]'));

	fields.forEach((field) => {
		const callbackName = field.getAttribute('data-modal-select-callback');
		const context = field.getAttribute('data-modal-select-context');
		const fieldPrefix = field.getAttribute('data-modal-select-field');
		if (!callbackName || !context || !fieldPrefix) return;

		window[callbackName] = (id, title, object) => window.processModalSelect(
			context, fieldPrefix, id, title, '', object
		);
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', () => phRegisterModalSelectCallbacks());
} else {
	phRegisterModalSelectCallbacks();
}

document.addEventListener('subform-row-add', (event) => {
	const row = event.detail?.row;
	if (row instanceof Element) phRegisterModalSelectCallbacks(row);
});

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) return;

	const clearButton = event.target.closest('.ph-js-modal-parent-clear');
	if (clearButton) {
		event.preventDefault();
		window.processModalParent(clearButton.getAttribute('data-modal-field-prefix'));
		return;
	}

	const associationButton = event.target.closest('.ph-js-modal-association-propagate');
	if (associationButton) {
		event.preventDefault();
		Joomla.propagateAssociation(
			associationButton.getAttribute('data-modal-field-prefix'),
			associationButton.getAttribute('data-modal-callback-stem')
		);
		return;
	}

	const editButton = event.target.closest('.ph-js-modal-edit-action');
	if (editButton) {
		event.preventDefault();
		window.processModalEdit(
			editButton,
			editButton.getAttribute('data-modal-field-prefix'),
			editButton.getAttribute('data-modal-action'),
			editButton.getAttribute('data-modal-item-type'),
			editButton.getAttribute('data-modal-task'),
			editButton.getAttribute('data-modal-form-id')
		);
		return;
	}

	const submitButton = event.target.closest('.ph-js-modal-submit');
	if (!submitButton) return;
	event.preventDefault();

	const task = submitButton.getAttribute('data-modal-submit-task');
	Joomla.submitbutton(task);

	const callbackName = submitButton.getAttribute('data-modal-submit-callback');
	if (!callbackName) return;
	const form = document.getElementById('adminForm');
	if (!form || !document.formvalidator?.isValid(form)) return;

	const titleField = document.getElementById('jform_title');
	const callback = window.parent[callbackName];
	if (!titleField || typeof callback !== 'function') {
		console.error(`The modal title callback "${callbackName}" or title field is not available`);
		return;
	}
	callback.call(window.parent, titleField.value);
});

function phUpdateSandboxNotice() {
	const sandbox = document.getElementById('phform_params_sandbox');
	const notice = document.getElementById('ph-sandbox-msg');
	if (notice) notice.style.display = sandbox?.value === '1' ? 'block' : 'none';
}

function phShowPluginMethodTab(paramsBox) {
	const tabPane = paramsBox.closest('.tab-pane');
	if (!tabPane?.id) return;

	const tabId = tabPane.id;
	const tabTrigger = Array.from(document.querySelectorAll('[role="tab"], [data-bs-toggle="tab"]')).find((trigger) => (
		trigger.getAttribute('href') === `#${tabId}`
		|| trigger.getAttribute('data-bs-target') === `#${tabId}`
		|| trigger.getAttribute('aria-controls') === tabId
	));
	tabTrigger?.click();
}

async function phLoadPluginMethodParams(select, showFullLoading = false) {
	const url = select.getAttribute('data-url');
	const paramsBox = document.getElementById('ph-extended-params');
	if (!url || !paramsBox) {
		console.error('The payment/shipping method parameter fields are not available');
		return;
	}

	const loading = document.createElement('div');
	loading.className = 'ph-ajax-message';
	const loader = document.createElement('div');
	loader.className = 'ph-loader';
	loading.append(loader, document.createTextNode(select.getAttribute('data-loading-text') || ''));
	paramsBox.replaceChildren(loading);
	paramsBox.style.display = 'block';
	phUpdateSandboxNotice();
	phShowPluginMethodTab(paramsBox);
	if (showFullLoading) window.phShowAdminOverlay();

	try {
		const response = await PhocaCartAdmin.request(url, {
			data: {
				method: select.value,
				id: select.getAttribute('data-item-id')
			}
		});
		if (Number(response.status) !== 1) {
			paramsBox.innerHTML = response.error || Joomla.Text._('COM_PHOCACART_AJAX_ERROR');
			return;
		}

		paramsBox.innerHTML = response.message || '';
		phUpdateSandboxNotice();
		Joomla.Showon.initialise(document);
		phShowPluginMethodTab(paramsBox);
	} catch (error) {
		paramsBox.textContent = error.message;
	} finally {
		if (showFullLoading) window.phHideAdminOverlay();
	}
}

document.addEventListener('change', (event) => {
	if (event.target instanceof HTMLSelectElement && event.target.matches('.ph-js-plugin-method')) {
		phLoadPluginMethodParams(event.target, true);
		return;
	}
	if (event.target instanceof Element && event.target.id === 'phform_params_sandbox') {
		phUpdateSandboxNotice();
	}
});

function phInitializePluginMethodFields() {
	phUpdateSandboxNotice();
	document.querySelectorAll('select.ph-js-plugin-method').forEach((select) => {
		if (Number(select.getAttribute('data-item-id')) > 0
			&& select.getAttribute('data-initial-method') !== '') {
			phLoadPluginMethodParams(select);
		}
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializePluginMethodFields);
} else {
	phInitializePluginMethodFields();
}

document.addEventListener('change', (event) => {
	if (!(event.target instanceof Element)) return;
	const field = event.target.closest('[data-phoca-category-change="1"]');
	if (!field) return;
	if (typeof Joomla.categoryHasChanged !== 'function') {
		console.error('Joomla.categoryHasChanged is not available');
		return;
	}
	Joomla.categoryHasChanged(field);
});

function phCopyFieldFallback(field) {
	field.select();
	field.setSelectionRange(0, field.value.length);
	if (!document.execCommand('copy')) {
		console.error('Unable to copy the field value to the clipboard');
	}
}

document.addEventListener('click', async (event) => {
	if (!(event.target instanceof Element)) return;

	const copyButton = event.target.closest('.ph-js-copy-field');
	if (copyButton) {
		event.preventDefault();
		const field = document.getElementById(copyButton.getAttribute('data-copy-target'));
		if (!(field instanceof HTMLInputElement)) return;
		if (!navigator.clipboard?.writeText) {
			phCopyFieldFallback(field);
			return;
		}
		try {
			await navigator.clipboard.writeText(field.value);
		} catch {
			phCopyFieldFallback(field);
		}
		return;
	}

	const linkButton = event.target.closest('.ph-js-open-field-link');
	if (!linkButton) return;
	const field = document.getElementById(linkButton.getAttribute('data-link-target'));
	if (!(field instanceof HTMLInputElement)) {
		event.preventDefault();
		return;
	}
	linkButton.setAttribute('href', field.value);
});
