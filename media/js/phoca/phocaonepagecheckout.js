/**
 * AJAX coordinator for the Phoca Cart one-page checkout.
 */
(() => {
	'use strict';

	const MESSAGE_DURATION_SECONDS = 8;

	const initialize = () => {
		const root = document.querySelector('[data-ph-opc="1"]');
		if (!root || root.dataset.phOpcInitialized === '1') {
			return;
		}
		root.dataset.phOpcInitialized = '1';

		let requestQueue = Promise.resolve();
		const tokenPattern = /^[a-f0-9]{32}$/i;
		const refreshSections = {
			'checkout.opclogin': ['login', 'address', 'shipping', 'payment', 'coupon', 'rewardpoints', 'cart', 'confirm'],
			'checkout.opcsetguest': ['login', 'address', 'shipping', 'payment', 'coupon', 'rewardpoints', 'cart', 'confirm'],
			'checkout.opcupdatecart': ['cart', 'shipping', 'payment', 'coupon', 'rewardpoints', 'confirm'],
			'checkout.opcsaveaddress': ['address', 'shipping', 'payment', 'cart', 'confirm'],
			'checkout.opcsaveshipping': ['shipping', 'payment', 'cart', 'confirm'],
			'checkout.opcsavepayment': ['payment', 'cart', 'confirm'],
			'checkout.opcsavecoupon': ['coupon', 'cart', 'shipping', 'payment', 'confirm'],
			'checkout.opcsaverewardpoints': ['rewardpoints', 'cart', 'shipping', 'payment', 'confirm']
		};

		const readTask = (form) => form?.querySelector('input[name="task"]')?.value || '';
		const actionFor = (task, form) => {
			if (task === 'user.login' && form?.id === 'ph-login-form' && root.dataset.phOpcAjaxLogin === '1') return 'checkout.opclogin';
			if (task === 'checkout.saveaddress') return 'checkout.opcsaveaddress';
			if (task === 'checkout.saveshipping') return 'checkout.opcsaveshipping';
			if (task === 'checkout.savepayment') return 'checkout.opcsavepayment';
			if (task === 'checkout.savecoupon') return 'checkout.opcsavecoupon';
			if (task === 'checkout.saverewardpoints') return 'checkout.opcsaverewardpoints';
			if (task === 'checkout.setguest') return 'checkout.opcsetguest';
			if (task === 'checkout.update') return 'checkout.opcupdatecart';
			if (form?.id === 'phCheckoutAddGuest') return 'checkout.opcsetguest';
			return '';
		};

		const setBusy = (form, action, busy) => {
			const sections = refreshSections[action] || [form?.closest('[data-ph-opc-section]')?.dataset.phOpcSection].filter(Boolean);
			sections.forEach((name) => {
				const section = root.querySelector(`[data-ph-opc-section="${CSS.escape(name)}"]`);
				if (!section) return;
				if (busy) section.setAttribute('aria-busy', 'true');
				else section.removeAttribute('aria-busy');
				section.classList.toggle('ph-opc-loading', busy);
			});
		};

		const showMessages = (messages = [], status = null) => {
			const box = root.querySelector('#phOpcMessages');
			if (!box) return;
			const entries = Array.isArray(messages) ? messages : [];
			const normalizedMessages = entries.map((message) => {
				const type = ['error', 'warning'].includes(message.type) ? message.type : 'message';
				const display = message.display === 'section' ? 'section' : 'toast';
				return { ...message, type, display };
			});
			if (status === 0 && normalizedMessages.length === 0) {
				normalizedMessages.push({
					type: 'error',
					text: Joomla.Text._('COM_PHOCACART_AJAX_REQUEST_ERROR')
				});
			}
			const visibleMessages = normalizedMessages.filter((message) => (
				message.type === 'error'
				|| message.type === 'warning'
				|| message.display !== 'section'
			)).filter((message) => typeof message.text === 'string' && message.text.trim() !== '');
			box.replaceChildren();
			if (visibleMessages.length === 0) {
				box.setAttribute('role', 'status');
				box.setAttribute('aria-live', 'polite');
				return;
			}
			const hasError = visibleMessages.some((message) => message.type === 'error' || message.type === 'warning');
			box.setAttribute('role', hasError ? 'alert' : 'status');
			box.setAttribute('aria-live', hasError ? 'assertive' : 'polite');
			const type = visibleMessages.some((message) => message.type === 'error')
				? 'error'
				: visibleMessages.some((message) => message.type === 'warning') ? 'warning' : 'message';
			const item = document.createElement('div');
			item.className = `ph-opc-message ph-opc-message-${type}`;
			const text = document.createElement('span');
			text.className = 'ph-opc-message-text';
			text.textContent = visibleMessages.map((message) => message.text.trim()).join('\n');
			const close = document.createElement('button');
			close.type = 'button';
			close.className = 'ph-opc-message-close';
			close.setAttribute('aria-label', Joomla.Text._('COM_PHOCACART_CLOSE'));
			close.textContent = '\u00d7';
			close.addEventListener('click', () => item.remove());
			const progress = document.createElement('span');
			progress.className = 'ph-opc-message-progress';
			progress.setAttribute('aria-hidden', 'true');
			item.style.setProperty('--ph-opc-toast-duration', `${MESSAGE_DURATION_SECONDS}s`);
			item.append(text, close, progress);
			box.append(item);
			window.setTimeout(() => item.remove(), MESSAGE_DURATION_SECONDS * 1000);
		};

		const flashSection = (name, type) => {
			if (!['success', 'error'].includes(type)) return;
			const section = root.querySelector(`[data-ph-opc-section="${CSS.escape(name)}"]`);
			if (!section) return;
			window.clearTimeout(section._phOpcFlashTimer);
			section.classList.remove('ph-opc-flash-success', 'ph-opc-flash-error');
			section.offsetWidth;
			const className = `ph-opc-flash-${type}`;
			section.classList.add(className);
			section._phOpcFlashTimer = window.setTimeout(() => section.classList.remove(className), 750);
		};

		document.addEventListener('phoca:checkout:message', (event) => {
			const message = event.detail;
			if (!message || typeof message.text !== 'string' || message.text === '') return;
			const type = ['error', 'warning'].includes(message.type) ? message.type : 'message';
			showMessages([{ type, text: message.text }]);
			if (type === 'error' || type === 'warning') flashSection('shipping', 'error');
			event.preventDefault();
		});

		const syncToken = (token) => {
			if (!token || !tokenPattern.test(token)) return;
			document.querySelectorAll('input[type="hidden"]').forEach((input) => {
				if (tokenPattern.test(input.name) && input.value === '1') input.name = token;
			});
			root.querySelectorAll('form').forEach((form) => {
				const hasToken = Array.from(form.querySelectorAll('input[type="hidden"]'))
					.some((input) => input.name === token && input.value === '1');
				if (hasToken) return;

				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = token;
				input.value = '1';
				form.append(input);
			});
		};

		const updateCartModules = (cartModule) => {
			if (!cartModule) return;
			document.querySelectorAll('.phItemCartBox').forEach((node) => { node.innerHTML = cartModule.item || ''; });
			document.querySelectorAll('.phItemCartBoxCount').forEach((node) => { node.innerHTML = String(cartModule.count ?? ''); });
			document.querySelectorAll('.phItemCartBoxTotal').forEach((node) => { node.innerHTML = cartModule.total || ''; });
		};

		const updateSelectedOptions = (container) => {
			if (!container) return;
			container.querySelectorAll('.ph-checkout-shipping-item, .ph-checkout-payment-item').forEach((item) => {
				const option = item.querySelector('input[name="phshippingopt"], input[name="phpaymentopt"]');
				item.classList.toggle('ph-opc-selected', Boolean(option?.checked));
			});
		};

		const methodOptionName = (form) => {
			if (form?.id === 'phCheckoutShipping') return 'phshippingopt';
			if (form?.id === 'phCheckoutPayment') return 'phpaymentopt';
			return '';
		};

		const methodSelections = new WeakMap();
		const rememberMethodSelection = (form) => {
			const name = methodOptionName(form);
			if (!name) return;
			const selected = form.querySelector(`input[name="${name}"]:checked, input[name="${name}[]"]:checked`);
			methodSelections.set(form, selected?.value || '');
		};

		const restoreMethodSelection = (form, rejectedValue) => {
			const name = methodOptionName(form);
			if (!name) return;
			const previous = methodSelections.get(form) || '';
			const valueToRestore = previous === rejectedValue ? '' : previous;
			form.querySelectorAll(`input[name="${name}"], input[name="${name}[]"]`).forEach((input) => {
				input.checked = input.value === valueToRestore;
			});
			updateSelectedOptions(form);
		};

		const validateShippingSelection = (form) => {
			const trigger = form.querySelector('[data-ph-opc-validation-trigger="shipping"]');
			if (!trigger) return true;
			const selected = form.querySelector('input[name="phshippingopt"]:checked, input[name="phshippingopt[]"]:checked');
			const validationClick = new MouseEvent('click', { bubbles: true, cancelable: true, view: window });
			const valid = trigger.dispatchEvent(validationClick);
			if (!valid) {
				rememberMethodFields(form);
				restoreMethodSelection(form, selected?.value || '');
			}
			return valid;
		};

		const setAddressReminder = (unsaved) => {
			const reminder = root.querySelector('[data-ph-opc-address-unsaved]');
			if (reminder) reminder.hidden = !unsaved;
		};

		const methodFieldPrefix = (form) => {
			if (form?.id === 'phCheckoutShipping') return 'phshippingmethodfield';
			if (form?.id === 'phCheckoutPayment') return 'phpaymentmethodfield';
			return '';
		};

		const methodFieldValues = (form) => {
			const prefix = methodFieldPrefix(form);
			if (!prefix) return '';
			const fields = Array.from(form.querySelectorAll(`[name^="${prefix}["]`));
			return JSON.stringify(fields.map((field) => [
				field.name,
				field.value,
				'checked' in field ? field.checked : null
			]));
		};

		const methodFieldSnapshots = new WeakMap();
		const rememberMethodFields = (form) => {
			if (form) methodFieldSnapshots.set(form, methodFieldValues(form));
		};

		const methodFieldsChanged = (form) => {
			if (!form) return false;
			const current = methodFieldValues(form);
			if (!methodFieldSnapshots.has(form)) {
				methodFieldSnapshots.set(form, current);
				return false;
			}
			return methodFieldSnapshots.get(form) !== current;
		};

		const captureSectionFields = (section) => {
			const values = {};
			section.querySelectorAll('input:not([type="hidden"])[name], textarea[name], select[name]').forEach((field) => {
				const name = field.getAttribute('name');
				if (!values[name]) values[name] = [];
				values[name].push({
					value: field.value,
					checked: 'checked' in field ? field.checked : null
				});
			});
			return values;
		};

		const restoreSectionFields = (section, values, excludedNames = []) => {
			const excluded = new Set(excludedNames);
			Object.entries(values).forEach(([name, savedFields]) => {
				if (excluded.has(name)) return;
				section.querySelectorAll(`input:not([type="hidden"])[name="${CSS.escape(name)}"], textarea[name="${CSS.escape(name)}"], select[name="${CSS.escape(name)}"]`).forEach((field, index) => {
					const saved = savedFields[index];
					if (!saved) return;
					field.value = saved.value;
					if (saved.checked !== null) field.checked = saved.checked;
				});
			});
		};

		const focusValidationTarget = (sectionName, fieldErrors = {}) => {
			if (!sectionName) return;
			const section = root.querySelector(`[data-ph-opc-section="${CSS.escape(sectionName)}"]`);
			if (!section) return;

			const fields = Array.from(section.querySelectorAll('input:not([type="hidden"])[name], textarea[name], select[name]'));
			fields.forEach((field) => field.removeAttribute('aria-invalid'));
			const invalidFields = Object.entries(fieldErrors || {}).map(([name]) => {
				const fieldName = name.startsWith('jform[') ? name : `jform[${name}]`;
				const field = fields.find((candidate) => (
					candidate.name === name
					|| candidate.name === fieldName
					|| candidate.id === name
				));
				if (field) field.setAttribute('aria-invalid', 'true');
				return field;
			}).filter(Boolean);
			const isFocusable = (field) => (
				!field.disabled
				&& !field.closest('[hidden], [inert]')
				&& field.getClientRects().length > 0
			);
			const target = invalidFields.find(isFocusable)
				|| fields.find((field) => isFocusable(field) && field.matches(':invalid'));
			const focusTarget = target || section;
			if (!target && !section.hasAttribute('tabindex')) section.setAttribute('tabindex', '-1');
			focusTarget.scrollIntoView({
				behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
				block: 'center'
			});
			focusTarget.focus({ preventScroll: true });
		};

		const patchSections = (sections = {}, state = {}) => {
			Object.entries(sections).forEach(([name, html]) => {
				const section = root.querySelector(`[data-ph-opc-section="${CSS.escape(name)}"]`);
				if (!section) return;
				const savedFields = name === 'confirm' ? captureSectionFields(section) : null;
				const template = document.createElement('template');
				template.innerHTML = html;
				const replacement = template.content.querySelector(`[data-ph-opc-section="${CSS.escape(name)}"]`);
				const notRequiredClass = name === 'shipping'
					? 'ph-opc-shipping-not-required'
					: name === 'payment' ? 'ph-opc-payment-not-required' : '';
				if (notRequiredClass) {
					section.classList.toggle(
						notRequiredClass,
						Boolean(replacement?.classList.contains(notRequiredClass))
					);
				}
				section.classList.add('ph-opc-refreshing');
				section.innerHTML = replacement ? replacement.innerHTML : template.innerHTML;
				if (savedFields) restoreSectionFields(section, savedFields);
				updateSelectedOptions(section);
				if (name === 'shipping' || name === 'payment') {
					const form = section.querySelector('form');
					rememberMethodFields(form);
					rememberMethodSelection(form);
				}
				requestAnimationFrame(() => section.classList.remove('ph-opc-refreshing'));
				document.dispatchEvent(new CustomEvent('phoca:checkout:sectionUpdated', {
					detail: { section: name, container: section, state }
				}));
			});
			if (typeof window.phDisableRequirement === 'function') window.phDisableRequirement();
			updateSelectedOptions(root);
			updateShippingAddressPanel();
		};

		document.addEventListener('phoca:checkout:externalAdd', (event) => {
			const response = event.detail;
			if (!response?.sections || Object.keys(response.sections).length === 0) return;

			const refresh = () => {
				if (response.token) syncToken(response.token);
				patchSections(response.sections, response.state || {});
				updateCartModules(response.cartModule);
			};
			requestQueue = requestQueue.then(refresh, refresh);
		});

		const updateShippingAddressPanel = (animate = false) => {
			const same = root.querySelector('[data-ph-opc-billing-same]');
			const panel = root.querySelector('[data-ph-opc-address-panel]');
			if (!same || !panel) return;
			const billing = root.querySelector('.ph-opc-billing-address');
			same.setAttribute('aria-expanded', same.checked ? 'false' : 'true');
			if (billing) billing.classList.toggle('ph-opc-address-full-width', same.checked);
			window.clearTimeout(panel._phOpcToggleTimer);
			if (same.checked) {
				panel.inert = true;
				panel.setAttribute('aria-hidden', 'true');
				if (animate && !panel.hidden) {
					panel.style.maxHeight = `${panel.getBoundingClientRect().height}px`;
					panel.offsetHeight;
					panel.classList.add('is-collapsing');
					panel.style.maxHeight = '0px';
					panel._phOpcToggleTimer = window.setTimeout(() => {
						panel.hidden = true;
						panel.classList.remove('is-collapsing');
						panel.style.maxHeight = '';
					}, 280);
				} else {
					panel.hidden = true;
				}
			} else {
				panel.inert = false;
				panel.removeAttribute('aria-hidden');
				if ((panel.hidden || panel.classList.contains('is-collapsing')) && animate) {
					panel.hidden = false;
					const startHeight = panel.classList.contains('is-collapsing') ? panel.getBoundingClientRect().height : 0;
					panel.classList.remove('is-collapsing');
					panel.style.maxHeight = `${startHeight}px`;
					panel.offsetHeight;
					panel.classList.add('is-expanding');
					panel.style.maxHeight = `${panel.scrollHeight}px`;
					panel._phOpcToggleTimer = window.setTimeout(() => {
						panel.classList.remove('is-expanding');
						panel.style.maxHeight = '';
					}, 280);
				} else {
					panel.hidden = false;
				}
			}
		};

		const serialize = (form, submitter, action, clearField) => {
			const data = submitter ? new FormData(form, submitter) : new FormData(form);
			data.set('option', 'com_phocacart');
			data.set('task', action || actionFor(readTask(form), form));
			data.set('opc_return', window.location.href);
			if (clearField) data.set(clearField, '');
			if (form.id === 'phCheckoutAddGuest') data.set('guest', data.get('id') || '0');
			if (readTask(form) === 'checkout.update') {
				const quantity = form.querySelector('[name="quantity"]');
				if (quantity) data.set('quantity', data.get('action') === 'delete' ? '0' : quantity.value);
			}
			return data;
		};

		const submitAction = (form, action, submitter, clearField = '') => {
			const sectionName = form.closest('[data-ph-opc-section]')?.dataset.phOpcSection;
			if (action === 'checkout.opcsavepayment' && !form.querySelector('input[name="phpaymentopt"]:checked')) {
				showMessages([{ type: 'error', text: root.getAttribute('data-ph-opc-no-payment-message') || '' }], 0);
				flashSection(sectionName || 'payment', 'error');
				return Promise.resolve();
			}
			if (action === 'checkout.opcsaveshipping' && !validateShippingSelection(form)) {
				focusValidationTarget(sectionName || 'shipping');
				return Promise.resolve();
			}

			const data = serialize(form, submitter, action, clearField);
			if (action === 'checkout.opcsaveshipping' || action === 'checkout.opcsavepayment') {
				rememberMethodFields(form);
			}
			if (action === 'checkout.opcsavepayment') {
				data.delete('phcoupon');
				data.delete('phreward');
			}
			const submittedSection = form.closest('[data-ph-opc-section]');
			const submittedFields = captureSectionFields(submittedSection || form);
			const addressFields = action === 'checkout.opcsaveaddress' ? submittedFields : null;
			const url = new URL(window.location.href);
			url.searchParams.set('option', 'com_phocacart');
			url.searchParams.set('task', action);
			url.searchParams.set('format', 'json');
			if (action === 'checkout.opcupdatecart') {
				const idKey = form.querySelector('[name="idkey"]');
				if (idKey) data.set('idkey', idKey.value);
			}

			const runRequest = async () => {
				let flashType = '';
				setBusy(form, action, true);
				try {
					const response = await fetch(url, {
						method: 'POST',
						body: data,
						credentials: 'same-origin',
						headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
					});
					if (!response.ok) throw new Error(`Checkout request failed (${response.status})`);
					const result = await response.json();
					const hasResponseError = Number(result.status) !== 1
						|| (Array.isArray(result.messages) && result.messages.some((message) => ['error', 'warning'].includes(message.type)));
					syncToken(result.token);
					patchSections(result.sections, result.state);
					if (hasResponseError && submittedSection) {
						const refreshedSection = root.querySelector(`[data-ph-opc-section="${CSS.escape(sectionName)}"]`);
						const excludedNames = action === 'checkout.opcsaveshipping'
							? ['phshippingopt', 'phshippingopt[]']
							: action === 'checkout.opcsavepayment' ? ['phpaymentopt', 'phpaymentopt[]'] : [];
						if (refreshedSection) restoreSectionFields(refreshedSection, submittedFields, excludedNames);
					}
					if (addressFields) {
						if (!hasResponseError) {
							setAddressReminder(false);
						} else {
							if (typeof window.phDisableRequirement === 'function') window.phDisableRequirement();
							updateShippingAddressPanel();
							setAddressReminder(true);
						}
					}
					updateCartModules(result.cartModule);
					flashType = Number(result.status) === 1
						&& !(Array.isArray(result.messages) && result.messages.some((message) => ['error', 'warning'].includes(message.type)))
						? 'success'
						: 'error';
					showMessages(result.messages, result.status);
					if (flashType === 'error') focusValidationTarget(sectionName, result.fieldErrors);
					if (result.redirect) window.location.assign(result.redirect);
				} catch (error) {
					flashType = 'error';
					showMessages([{ type: 'error', text: Joomla.Text._('COM_PHOCACART_AJAX_REQUEST_ERROR') }]);
					focusValidationTarget(sectionName);
				} finally {
					setBusy(form, action, false);
					if (sectionName) flashSection(sectionName, flashType);
				}
			};
			requestQueue = requestQueue.then(runRequest, runRequest);
			return requestQueue;
		};

		root.addEventListener('submit', (event) => {
			const form = event.target.closest('form');
			if (!form || !root.contains(form)) return;
			const action = actionFor(readTask(form), form);
			if (!action) return;
			event.preventDefault();
			if (action === 'checkout.opcsavepayment' && !form.querySelector('input[name="phpaymentopt"]:checked')) {
				showMessages([{ type: 'error', text: root.getAttribute('data-ph-opc-no-payment-message') || '' }], 0);
				const sectionName = form.closest('[data-ph-opc-section]')?.dataset.phOpcSection || 'payment';
				flashSection(sectionName, 'error');
				focusValidationTarget(sectionName);
				return;
			}
			submitAction(form, action, event.submitter);
		});

		root.addEventListener('click', (event) => {
			requestAnimationFrame(() => updateSelectedOptions(root));

			const item = event.target.closest('.ph-checkout-shipping-item, .ph-checkout-payment-item');
			if (item && root.contains(item) && !event.target.closest('button, a, input, select, textarea, label, [role="button"], [role="link"], [data-bs-toggle], [uk-toggle], [onclick]')) {
				const option = item.querySelector('input[type="radio"][name="phshippingopt"], input[type="radio"][name="phpaymentopt"]');
				if (option && !option.disabled && !option.checked) option.click();
			}

			const button = event.target.closest('[data-ph-opc-action]');
			if (!button || !root.contains(button)) return;
			const form = button.closest('form');
			const action = button.getAttribute('data-ph-opc-action');
			if (!form || !action || !refreshSections[action]) return;
			event.preventDefault();
			submitAction(form, action, null, button.getAttribute('data-ph-opc-clear') || '');
		});

		root.addEventListener('keydown', (event) => {
			const target = event.target;
			if (event.key !== 'Enter' || !target.matches('#phCheckoutPayment .ph-input-apply-coupon, #phCheckoutPayment .ph-input-apply-reward-points')) return;
			const form = target.closest('form');
			if (!form) return;
			event.preventDefault();
			submitAction(
				form,
				target.matches('.ph-input-apply-coupon') ? 'checkout.opcsavecoupon' : 'checkout.opcsaverewardpoints'
			);
		});

		root.addEventListener('change', (event) => {
			const target = event.target;
			if (target.matches('[aria-invalid="true"]')) target.removeAttribute('aria-invalid');
			if (target.matches('[data-ph-opc-billing-same]')) {
				if (typeof window.phDisableRequirement === 'function') window.phDisableRequirement();
				updateShippingAddressPanel(true);
				setAddressReminder(true);
				return;
			}
			const form = target.closest('form');
			if (!form) return;
			const task = readTask(form);
			if (form.id === 'phCheckoutAddress' && target.matches('input:not([type="hidden"]), select, textarea')) {
				setAddressReminder(true);
				return;
			}
			if (target.matches('input[name="phshippingopt[]"], input[name="phshippingopt"]')) {
				updateSelectedOptions(form);
				if (typeof window.phHandleAddShippingEvent === 'function') window.phHandleAddShippingEvent(form);
				submitAction(form, 'checkout.opcsaveshipping');
			} else if (target.matches('input[name="phpaymentopt[]"], input[name="phpaymentopt"]')) {
				updateSelectedOptions(form);
				if (typeof window.phHandleAddPaymentEvent === 'function') window.phHandleAddPaymentEvent(form);
				submitAction(form, 'checkout.opcsavepayment');
			} else if (task === 'checkout.saveshipping' && target.name?.startsWith('phshippingmethodfield[')) {
				submitAction(form, 'checkout.opcsaveshipping');
			} else if (task === 'checkout.savepayment' && target.name?.startsWith('phpaymentmethodfield[')) {
				submitAction(form, 'checkout.opcsavepayment');
			} else if (task === 'checkout.update') {
				submitAction(form, 'checkout.opcupdatecart');
			}
		});

		root.addEventListener('input', (event) => {
			const target = event.target;
			if (target.matches('[aria-invalid="true"]')) target.removeAttribute('aria-invalid');
			if (target.closest('#phCheckoutAddress') && target.matches('input:not([type="hidden"]), textarea')) {
				setAddressReminder(true);
			}
		});

		let methodFieldCheckTimer = 0;
		const scheduleMethodFieldCheck = () => {
			window.clearTimeout(methodFieldCheckTimer);
			const deadline = Date.now() + 5000;
			const check = () => {
				const shippingForm = root.querySelector('#phCheckoutShipping');
				const paymentForm = root.querySelector('#phCheckoutPayment');
				const shippingChanged = methodFieldsChanged(shippingForm);
				const paymentChanged = methodFieldsChanged(paymentForm);
				if (shippingChanged || paymentChanged) {
					if (shippingChanged) submitAction(shippingForm, 'checkout.opcsaveshipping');
					if (paymentChanged) submitAction(paymentForm, 'checkout.opcsavepayment');
					return;
				}
				if (Date.now() < deadline) {
					methodFieldCheckTimer = window.setTimeout(check, 100);
				}
			};
			methodFieldCheckTimer = window.setTimeout(check, 100);
		};

		const handleModalClosed = (event) => {
			const modal = event.target;
			if (!(modal instanceof Element) || !modal.matches('dialog, .modal, .uk-modal, [role="dialog"], [aria-modal="true"]')) {
				return;
			}
			scheduleMethodFieldCheck();
		};

		document.addEventListener('hidden.bs.modal', handleModalClosed);
		document.addEventListener('hidden', handleModalClosed);
		document.addEventListener('close', handleModalClosed, true);
		document.addEventListener('phoca:modal:closed', handleModalClosed);
		window.addEventListener('focus', scheduleMethodFieldCheck);
		window.addEventListener('message', scheduleMethodFieldCheck);

		rememberMethodFields(root.querySelector('#phCheckoutShipping'));
		rememberMethodFields(root.querySelector('#phCheckoutPayment'));
		rememberMethodSelection(root.querySelector('#phCheckoutShipping'));
		rememberMethodSelection(root.querySelector('#phCheckoutPayment'));
		updateSelectedOptions(root);
		updateShippingAddressPanel();
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initialize, { once: true });
	} else {
		initialize();
	}
})();
