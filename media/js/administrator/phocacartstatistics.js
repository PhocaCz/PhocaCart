/*
 * Phoca Cart Admin Statistics
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
document.addEventListener('DOMContentLoaded', () => {
	const charts = Joomla.getOptions('phCharts') || {};
	const chartEntries = Object.values(charts);
	if (!chartEntries.length) return;

	if (typeof window.Chart === 'undefined') {
		console.error('Phoca Cart statistics charts could not be initialized because Chart.js is unavailable.');
		return;
	}

	const getChartThemeColors = (canvas) => {
		const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
		const rootStyles = window.getComputedStyle(document.documentElement);
		const computedColor = window.getComputedStyle(canvas).color;
		const primary = rootStyles.getPropertyValue('--ph-indigo-600').trim() || '#4f46e5';
		const secondary = rootStyles.getPropertyValue('--ph-indigo-400').trim() || '#818cf8';
		return {
			textColor: computedColor || (isDark ? 'rgba(226, 232, 240, 0.9)' : 'rgba(51, 65, 85, 0.9)'),
			gridColor: isDark ? 'rgba(255, 255, 255, 0.12)' : 'rgba(15, 23, 42, 0.08)',
			primary,
			secondary,
		};
	};

	chartEntries.forEach((chart) => {
		const canvas = document.getElementById(chart.id);
		if (!canvas) return;

		const config = chart.config;
		const { textColor, gridColor, primary, secondary } = getChartThemeColors(canvas);

		if (Array.isArray(config.data?.datasets)) {
			if (config.data.datasets[0]) {
				config.data.datasets[0].borderColor = primary;
				config.data.datasets[0].backgroundColor = 'rgba(79, 70, 229, 0.12)';
				config.data.datasets[0].pointBorderColor = primary;
			}
			if (config.data.datasets[1]) {
				config.data.datasets[1].borderColor = secondary;
				config.data.datasets[1].backgroundColor = 'rgba(129, 140, 248, 0.18)';
				config.data.datasets[1].pointBorderColor = secondary;
			}
		}

		if (config.options?.plugins?.legend?.labels) {
			config.options.plugins.legend.labels.color = textColor;
		}

		Object.values(config.options?.scales || {}).forEach((scale) => {
			if (scale.ticks) {
				scale.ticks.color = textColor;
				if (scale.ticks.callback === 'integerTick') {
					scale.ticks.callback = (value) => Number.isInteger(Number(value)) ? Math.floor(Number(value)) : '';
				}
			}
			if (scale.grid) {
				scale.grid.color = gridColor;
			}
		});

		window[chart.type] = new window.Chart(canvas, config);
	});
});
