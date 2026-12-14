(function () {
	'use strict';

	// Initialize the Control Panel [All | Groups] view switcher and persist choice in localStorage
	function initialiseCpViewSwitch() {
		var switchBtns = document.querySelectorAll('[data-ph-cp-mode]');
		if (!switchBtns.length) {
			return;
		}

		var flatPanel = document.querySelector('[data-ph-cp-panel="flat"]');
		var groupedPanel = document.querySelector('[data-ph-cp-panel="grouped"]');

		var applyCpMode = function (mode) {
			var isGrouped = mode === 'grouped';
			if (flatPanel) {
				flatPanel.hidden = isGrouped;
			}
			if (groupedPanel) {
				groupedPanel.hidden = !isGrouped;
			}
			switchBtns.forEach(function (btn) {
				var active = btn.getAttribute('data-ph-cp-mode') === mode;
				btn.classList.toggle('is-active', active);
				btn.classList.toggle('btn-primary', active);
			});
		};

		var defaultMode = switchBtns[0].getAttribute('data-ph-cp-default') || 'flat';
		var savedMode = defaultMode;
		try {
			savedMode = window.localStorage.getItem('phocaCartCpViewMode') || defaultMode;
		} catch (e) {}
		applyCpMode(savedMode);

		switchBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var mode = btn.getAttribute('data-ph-cp-mode') || 'flat';
				try {
					window.localStorage.setItem('phocaCartCpViewMode', mode);
				} catch (e) {}
				applyCpMode(mode);
			});
		});
	}

	// Initialize the Control Panel statistics & chart visibility toggle and persist choice in localStorage
	function initialiseCpStatToggle() {
		var statBtn = document.querySelector('[data-ph-cp-stat-toggle]');
		var overview = document.querySelector('[data-ph-cp-overview]');
		if (!statBtn || !overview) {
			return;
		}

		var applyStatVisibility = function (show) {
			overview.hidden = !show;
			statBtn.classList.toggle('is-active', show);
			statBtn.classList.toggle('btn-primary', show);
			statBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
		};

		var defaultShow = statBtn.getAttribute('data-ph-cp-stat-default') !== '0';
		var showStats = defaultShow;
		try {
			var saved = window.localStorage.getItem('phocaCartCpShowStats');
			if (saved === '1' || saved === '0') {
				showStats = saved === '1';
			}
		} catch (e) {}
		applyStatVisibility(showStats);

		statBtn.addEventListener('click', function () {
			var nextShow = overview.hidden;
			try {
				window.localStorage.setItem('phocaCartCpShowStats', nextShow ? '1' : '0');
			} catch (e) {}
			applyStatVisibility(nextShow);
		});
	}

	// Apply UI preset body classes, hide empty CP group cards, and ensure a visible product edit tab
	function initialisePreset() {
		initialiseCpViewSwitch();
		initialiseCpStatToggle();

		// Add ph-preset-* and ph-group-* classes to <body> for preset CSS rules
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

		// Hide CP group cards whose items are all hidden by the active UI preset
		var visibleCards = [];
		document.querySelectorAll('.ph-cp-group-card').forEach(function (card) {
			var items = card.querySelectorAll('.ph-cp-item');
			if (!items.length) {
				visibleCards.push(card);
				return;
			}
			var hasVisible = Array.prototype.some.call(items, function (item) {
				return window.getComputedStyle(item).display !== 'none';
			});
			if (!hasVisible) {
				card.style.display = 'none';
			} else {
				visibleCards.push(card);
			}
		});

		// Stretch a lone last group card across both columns
		if (visibleCards.length > 0 && visibleCards.length % 2 === 1 && window.innerWidth >= 768) {
			visibleCards[visibleCards.length - 1].style.gridColumn = '1 / -1';
		}

		// In product edit, switch away from a remembered tab if the preset hides it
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
