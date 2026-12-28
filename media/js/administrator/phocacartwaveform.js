/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
(function () {
	'use strict';

	const POINTS = 200;
	const TASK = 'items.waveform';
	let running = false;

	const t = (key) => Joomla.Text._(key);

	async function request(task, data) {
		const body = new URLSearchParams(data);
		body.append(Joomla.getOptions('csrf.token'), '1');
		const response = await fetch('index.php?option=com_phocacart&view=items&task=items.' + task + '&format=json', {
			method: 'POST',
			body: body,
			credentials: 'same-origin'
		});
		const json = await response.json();
		if (!json.success) {
			throw new Error(json.message || response.statusText);
		}
		return json.data;
	}

	// RMS (loudness) of each of the POINTS parts of the track, scaled to 0-99
	function getPeaks(buffer) {
		const channels = [];
		for (let c = 0; c < buffer.numberOfChannels; c++) {
			channels.push(buffer.getChannelData(c));
		}
		const values = [];
		for (let i = 0; i < POINTS; i++) {
			const start = Math.floor(i * buffer.length / POINTS);
			const end = Math.max(start + 1, Math.floor((i + 1) * buffer.length / POINTS));
			let sum = 0;
			channels.forEach(function (data) {
				for (let s = start; s < end; s++) {
					sum += (data[s] || 0) * (data[s] || 0);
				}
			});
			values.push(Math.sqrt(sum / ((end - start) * channels.length)));
		}
		const max = Math.max.apply(null, values);
		return values.map((v) => (max > 0 ? Math.round(v / max * 99) : 0));
	}

	async function createOne(url) {
		const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store'});
		if (!response.ok) {
			throw new Error('HTTP ' + response.status);
		}
		// A low sample rate is enough for the graph and saves memory
		const context = new OfflineAudioContext(1, 1, 8000);
		return getPeaks(await context.decodeAudioData(await response.arrayBuffer()));
	}

	function createLog() {
		const old = document.getElementById('pdWaveformLog');
		if (old) {
			old.remove();
		}
		const box = document.createElement('div');
		box.id = 'pdWaveformLog';
		box.className = 'alert alert-info';
		box.setAttribute('role', 'status');
		const status = document.createElement('strong');
		const list = document.createElement('ul');
		box.append(status, list);
		document.getElementById('adminForm').prepend(box);

		return {
			status: (text) => { status.textContent = text; },
			add: (text, type) => {
				const item = document.createElement('li');
				item.className = 'text-' + type;
				item.textContent = text;
				list.appendChild(item);
			}
		};
	}

	async function run() {
		const ids = Array.from(document.querySelectorAll('input[name="cid[]"]:checked'), (el) => el.value);
		if (running || !ids.length) {
			return;
		}
		running = true;
		const log = createLog();
		const count = {changed: 0, skipped: 0, failed: 0};
		const warn = (e) => { e.preventDefault(); e.returnValue = ''; };
		window.addEventListener('beforeunload', warn);

		try {
			const files = await request('waveformList', ids.map((id) => ['cid[]', id]));
			// One file at a time, so only one decoded track is held in memory
			for (let i = 0; i < files.length; i++) {
				const file = files[i];
				const name = file.title + ' (ID ' + file.id + (file.file ? ', ' + file.file : '') + ')';
				log.status(t('COM_PHOCACART_WAVEFORM_PROCESSING') + ' ' + (i + 1) + ' / ' + files.length);

				if (!file.url) {
					count.skipped++;
					log.add(t('COM_PHOCACART_WAVEFORM_SKIPPED') + ': ' + name, 'secondary');
					continue;
				}
				try {
					const peaks = await createOne(file.url);
					await request('waveformSave', [['id', file.id], ['peaks', peaks.join(',')]]);
					count.changed++;
					log.add(t('COM_PHOCACART_WAVEFORM_CHANGED') + ': ' + name, 'success');
				} catch (e) {
					count.failed++;
					log.add(t('COM_PHOCACART_WAVEFORM_FAILED') + ': ' + name + ' - ' + e.message, 'danger');
				}
			}
			log.status(t('COM_PHOCACART_WAVEFORM_DONE') + ' '
				+ t('COM_PHOCACART_WAVEFORM_CHANGED') + ': ' + count.changed + ', '
				+ t('COM_PHOCACART_WAVEFORM_SKIPPED') + ': ' + count.skipped + ', '
				+ t('COM_PHOCACART_WAVEFORM_FAILED') + ': ' + count.failed);
		} catch (e) {
			log.status(t('COM_PHOCACART_WAVEFORM_FAILED') + ': ' + e.message);
		}

		window.removeEventListener('beforeunload', warn);
		running = false;
	}

	// The toolbar button calls Joomla.submitbutton, handle our task without submitting the form
	const submit = Joomla.submitbutton;
	Joomla.submitbutton = function (task) {
		if (task === TASK) {
			run();
			return;
		}
		return submit.apply(this, arguments);
	};
})();
