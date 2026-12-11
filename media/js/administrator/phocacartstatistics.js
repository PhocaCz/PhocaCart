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

	chartEntries.forEach((chart) => {
		const canvas = document.getElementById(chart.id);
		if (!canvas) return;

		const config = chart.config;
		Object.values(config.options?.scales || {}).forEach((scale) => {
			if (scale.ticks?.callback === 'integerTick') {
				scale.ticks.callback = (value) => Number.isInteger(Number(value)) ? Math.floor(Number(value)) : '';
			}
		});

		window[chart.type] = new window.Chart(canvas, config);
	});
});
