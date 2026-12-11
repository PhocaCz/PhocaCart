/*
 * Phoca Cart Admin - Bulk Price
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Processes bulk-price records one server page at a time and prepends each
 * response to the output, matching the order used by the former administrator UI.
 * @param {string} dataUrl Serialized run/revert form parameters
 */
async function phBulkPrice(dataUrl) {
	const phVars = Joomla.getOptions('phVars') || {};
	const output = document.getElementById('phBulkPriceOutputBox');
	if (!output) return;
	// Each run/revert starts with an empty result area and page counter.
	output.replaceChildren();

	let itemCount = 1;
	const data = new URLSearchParams(dataUrl);
	const requestUrl = phVars.urlbulkprice;
	if (!requestUrl) {
		console.error('Phoca Cart bulk-price request URL is missing.');
		output.textContent = Joomla.Text._('COM_PHOCACART_AJAX_ERROR');
		return;
	}

	// The endpoint processes one page per request. Keep requesting the next `p`
	// value only while it reports both a successful page and more records.
	while (true) {
		const requestData = new URLSearchParams(data);
		requestData.set('p', itemCount);

		try {
			const response = await PhocaCartAdmin.request(requestUrl, {
				method: 'GET',
				data: requestData
			});

			// Prepend each batch to preserve the output order used by the previous UI.
			output.insertAdjacentHTML('afterbegin', response.output || '');
			const hasMoreItems = Number(response.status) === 1 && Number(response.continue) === 1;
			if (!hasMoreItems) return;

			itemCount++;
		} catch (error) {
			console.error('Phoca Cart bulk-price request failed:', error);
			output.textContent = Joomla.Text._('COM_PHOCACART_AJAX_ERROR');
			return;
		}
	}
}

// Handle both the run and revert forms, including forms rendered after page load.
document.addEventListener('submit', (event) => {
	const form = event.target.closest('#phBulkPriceRun, #phBulkPriceRevert');
	if (!form) return;
	event.preventDefault();
	event.stopPropagation();
	phBulkPrice(new URLSearchParams(new FormData(form)).toString());
});
