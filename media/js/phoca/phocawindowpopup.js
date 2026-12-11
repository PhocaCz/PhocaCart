/*
 * Phoca Window Popup
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
function phWindowPopup(url, name, rW, rH) {
	let w 		= screen.width / rW;
	let h 		= screen.height / rH;
	let params 	= 'width=' + w + ', height=' + h + ', resizable=yes, scrollbars=yes, menubar=no, status=no, location=no, toolbar=no';
	let phWindow = window.open(url, name, params);

	if (window.focus && phWindow) {
		phWindow.focus();
	}
	return false;
}

/**
 * Delegated click handler for popup links (.ph-js-window-popup),
 * replacing inline onclick="phWindowPopup(...)" handlers.
 */
function phInitializeWindowPopupEvents() {
	document.addEventListener('click', function (event) {
		const link = event.target.closest('.ph-js-window-popup');
		if (!link) {
			return;
		}

		const url = link.getAttribute('href');
		if (!url) {
			return;
		}

		event.preventDefault();
		const name = link.getAttribute('data-popup-name') || 'phWindowPopup';
		const rW = parseFloat(link.getAttribute('data-popup-rw')) || 2;
		const rH = parseFloat(link.getAttribute('data-popup-rh')) || 1.3;
		phWindowPopup(url, name, rW, rH);
	});
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', phInitializeWindowPopupEvents);
} else {
	phInitializeWindowPopupEvents();
}
