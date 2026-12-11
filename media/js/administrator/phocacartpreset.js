(function () {
	'use strict';

	function initialisePreset() {
		var options = typeof Joomla !== 'undefined' && Joomla.getOptions
			? Joomla.getOptions('phAdministrationPreset', {})
			: {};
		var preset = options.preset || '';

		if (preset) {
			document.body.classList.add('ph-preset-' + preset);
		}
		if (Array.isArray(options.groups)) {
			options.groups.forEach(function (groupClass) {
				if (/^ph-group-(8|7|6)$/.test(groupClass)) {
					document.body.classList.add(groupClass);
				}
			});
		}
		if (preset === 'complete') {
			return;
		}

		var tabRoot = document.querySelector('#item joomla-tab');
		if (!tabRoot) {
			return;
		}

		var active = tabRoot.querySelector('[role="tab"][aria-selected="true"]');
		if (active && active.offsetParent !== null) {
			return;
		}

		var fallback = tabRoot.querySelector('[role="tab"][aria-controls="general"]');
		if (!fallback) {
			fallback = tabRoot.querySelector('[role="tab"][aria-controls="publishing"]');
		}
		if (!fallback) {
			fallback = tabRoot.querySelector('[role="tab"]:not([style*="display: none"])');
		}

		if (fallback) {
			fallback.click();
		}
	}

	if (document.body) {
		initialisePreset();
	} else {
		document.addEventListener('DOMContentLoaded', initialisePreset);
	}
})();
