document.addEventListener('change', function (event) {
	const input = event.target;
	if (!(input instanceof HTMLInputElement) || input.type !== 'file') {
		return;
	}

	const wrapper = input.closest('.tower-file');
	if (!wrapper) {
		return;
	}

	const maxFiles = Number(wrapper.getAttribute('data-max-files') || 0);
	const maxSize = Number(wrapper.getAttribute('data-max-size') || 0);
	const messages = JSON.parse(wrapper.getAttribute('data-messages') || '{}');
	const files = Array.from(input.files || []);

	if (maxFiles > 0 && files.length > maxFiles) {
		window.alert((messages.tooMany || '') + '\n' + (messages.maximum || '') + ' ' + maxFiles);
		input.value = '';
		return;
	}

	if (maxSize > 0 && files.some(file => file.size > maxSize)) {
		window.alert(messages.tooLarge || '');
		input.value = '';
		return;
	}

	const label = wrapper.querySelector('.tower-file-label-text');
	if (label) {
		label.textContent = files.length
			? `${files.length} ${messages.filesSelected || ''}`
			: (messages.selectFiles || '');
	}
});

document.addEventListener('click', function (event) {
	const button = event.target.closest('.tower-file-clear');
	if (!button) {
		return;
	}

	const wrapper = button.closest('.tower-file');
	const input = wrapper?.querySelector('input[type="file"]');
	if (!wrapper || !input) {
		return;
	}

	input.value = '';
	const messages = JSON.parse(wrapper.getAttribute('data-messages') || '{}');
	const label = wrapper.querySelector('.tower-file-label-text');
	if (label) {
		label.textContent = messages.selectFiles || '';
	}
});
