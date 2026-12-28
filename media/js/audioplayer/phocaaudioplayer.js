/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

document.addEventListener('DOMContentLoaded', function () {
	const tracks = Array.prototype.slice.call(document.querySelectorAll('.pc-audio-track'));
	if (tracks.length === 0) {
		return;
	}

	const langOptions = (typeof Joomla !== 'undefined' && Joomla.getOptions) ? (Joomla.getOptions('phLangPCAudio') || {}) : {};
	const textPlay = langOptions.play || 'Play';
	const textPause = langOptions.pause || 'Pause';
	const textOf = langOptions.of || 'of';
	const textLoadError = langOptions.loadError || 'Could not load or play this audio file.';

	const dock = document.getElementById('pcAudioDock');
	const dockPlay = document.getElementById('pcAudioDockPlay');
	const dockWave = document.getElementById('pcAudioDockWave');
	const dockTitle = document.getElementById('pcAudioDockTitle');
	const dockSub = document.getElementById('pcAudioDockSub');
	const dockCur = document.getElementById('pcAudioDockCur');
	const dockDur = document.getElementById('pcAudioDockDur');

	const hasDock = Boolean(dock && dockPlay && dockWave && dockTitle && dockCur && dockDur);
	if (hasDock) {
		document.body.classList.add('pc-audio-has-dock');
	}

	const SKIP_SECONDS = 5;
	let activeTrack = null;
	let activeAudio = null;
	let animationFrameId = 0;

	function getThemePalette(themeName) {
		const styles = getComputedStyle(document.documentElement);
		if (themeName === 'dark') {
			return {
				played: styles.getPropertyValue('--pc-audio-dock-wave-played').trim() || '#FFFFFF',
				rest: styles.getPropertyValue('--pc-audio-dock-wave-rest').trim() || '#4B4E63',
				ring: styles.getPropertyValue('--pc-audio-dock-wave-ring').trim() || '#0D0D12'
			};
		}

		return {
			played: styles.getPropertyValue('--pc-audio-wave-played').trim() || '#4338CA',
			rest: styles.getPropertyValue('--pc-audio-wave-rest').trim() || '#B8BBD1',
			ring: styles.getPropertyValue('--pc-audio-wave-ring').trim() || '#FFFFFF'
		};
	}

	function getAudioElement(track) {
		return track.querySelector('audio');
	}

	function clampValue(value, min, max) {
		return Math.min(max, Math.max(min, value));
	}

	function hasValidDuration(audio) {
		return Number.isFinite(audio.duration) && audio.duration > 0;
	}

	function getPlaybackProgress(audio) {
		if (hasValidDuration(audio)) {
			return audio.currentTime / audio.duration;
		}
		return 0;
	}

	function formatTime(seconds) {
		if (!Number.isFinite(seconds)) {
			return '0:00';
		}
		const wholeSeconds = Math.max(0, Math.floor(seconds));
		const minutes = Math.floor(wholeSeconds / 60);
		const remainder = String(wholeSeconds % 60).padStart(2, '0');
		return minutes + ':' + remainder;
	}

	function showTrackMessage(track, text, isError) {
		const messageEl = track.querySelector('.pc-audio-msg');
		if (!messageEl) {
			return;
		}
		messageEl.textContent = text;
		if (isError) {
			messageEl.setAttribute('data-type', 'error');
		} else {
			messageEl.setAttribute('data-type', 'ok');
		}
	}

	/* ---------- Drawing ---------- */
	function drawWaveformBars(canvas, progress, themeName, showHandle) {
		if (!canvas) {
			return;
		}

		const width = canvas.clientWidth;
		const height = canvas.clientHeight;
		if (!width || !height) {
			return;
		}

		const dpr = window.devicePixelRatio || 1;
		const pixelWidth = Math.round(width * dpr);
		const pixelHeight = Math.round(height * dpr);

		if (canvas.width !== pixelWidth || canvas.height !== pixelHeight) {
			canvas.width = pixelWidth;
			canvas.height = pixelHeight;
		}

		const context = canvas.getContext('2d');
		if (!context) {
			return;
		}

		const palette = getThemePalette(themeName);
		context.setTransform(dpr, 0, 0, dpr, 0, 0);
		context.clearRect(0, 0, width, height);

		const gap = 3;
		const barWidth = width < 520 ? 4 : 5;
		const barCount = Math.max(10, Math.floor((width + gap) / (barWidth + gap)));
		const usedWidth = barCount * barWidth + (barCount - 1) * gap;
		const offset = (width - usedWidth) / 2;
		const seed = Number(canvas.getAttribute('data-seed') || 0);
		// Real waveform values (0-99) if they were created in administration
		const data = canvas.getAttribute('data-peaks');
		const peaks = data ? data.split(',').map(Number) : null;

		for (let index = 0; index < barCount; index++) {
			let barHeight;
			if (peaks) {
				const from = Math.floor(index * peaks.length / barCount);
				const to = Math.max(from + 1, Math.floor((index + 1) * peaks.length / barCount));
				const part = peaks.slice(from, to);
				const average = part.reduce((sum, value) => sum + value, 0) / part.length;
				barHeight = Math.max(3, average / 99 * height);
			} else {
				const amplitude = Math.abs(
					Math.sin(index * 0.41 + seed) *
					Math.cos(index * 0.13 + seed * 1.7) *
					Math.sin(index * 0.071 + seed * 0.5)
				);
				barHeight = Math.max(8, (0.2 + amplitude * 0.8) * height);
			}
			const x = offset + index * (barWidth + gap);
			const y = (height - barHeight) / 2;

			if ((x + barWidth / 2) / width <= progress) {
				context.fillStyle = palette.played;
			} else {
				context.fillStyle = palette.rest;
			}

			context.beginPath();
			if (context.roundRect) {
				context.roundRect(x, y, barWidth, barHeight, barWidth / 2);
			} else {
				context.rect(x, y, barWidth, barHeight);
			}
			context.fill();
		}

		if (showHandle && progress > 0) {
			const handleX = clampValue(progress * width, 9, width - 9);
			context.fillStyle = palette.played;
			context.fillRect(handleX - 1.5, 0, 3, height);
			context.beginPath();
			context.arc(handleX, height / 2, 8, 0, Math.PI * 2);
			context.fill();
			context.lineWidth = 3;
			context.strokeStyle = palette.ring;
			context.stroke();
		}
	}

	function updateTrackTimes(track) {
		const audio = getAudioElement(track);
		if (!audio) {
			return;
		}

		const currentFormatted = formatTime(audio.currentTime);
		const durationFormatted = hasValidDuration(audio) ? formatTime(audio.duration) : '0:00';
		const percentage = Math.round(getPlaybackProgress(audio) * 100);

		const wave = track.querySelector('.pc-audio-wave');
		const currentEl = track.querySelector('.pc-audio-cur');
		const durationEl = track.querySelector('.pc-audio-dur');

		if (currentEl) {
			currentEl.textContent = currentFormatted;
		}
		if (durationEl) {
			durationEl.textContent = durationFormatted;
		}
		if (wave) {
			wave.setAttribute('aria-valuenow', String(percentage));
			wave.setAttribute('aria-valuetext', currentFormatted + ' ' + textOf + ' ' + durationFormatted);
		}

		if (hasDock && track === activeTrack) {
			dockCur.textContent = currentFormatted;
			dockDur.textContent = durationFormatted;
			dockWave.setAttribute('aria-valuenow', String(percentage));
			dockWave.setAttribute('aria-valuetext', currentFormatted + ' ' + textOf + ' ' + durationFormatted);
		}
	}

	function drawTrack(track) {
		const wave = track.querySelector('.pc-audio-wave');
		const audio = getAudioElement(track);
		if (!wave || !audio) {
			return;
		}
		drawWaveformBars(wave, getPlaybackProgress(audio), 'light', track === activeTrack);
	}

	function drawDock() {
		if (!hasDock) {
			return;
		}
		const progress = activeAudio ? getPlaybackProgress(activeAudio) : 0;
		drawWaveformBars(dockWave, progress, 'dark', Boolean(activeAudio));
	}

	function drawActive() {
		if (!activeTrack) {
			return;
		}
		drawTrack(activeTrack);
		drawDock();
		updateTrackTimes(activeTrack);
	}

	function drawAll() {
		tracks.forEach(function (track) {
			drawTrack(track);
		});
		drawDock();
	}

	function animationTick() {
		if (!activeAudio || activeAudio.paused) {
			animationFrameId = 0;
			return;
		}
		drawActive();
		animationFrameId = requestAnimationFrame(animationTick);
	}

	function startAnimationLoop() {
		if (!animationFrameId) {
			animationFrameId = requestAnimationFrame(animationTick);
		}
	}

	/* ---------- State ---------- */
	function setPlayingState(track, isPlaying) {
		track.classList.toggle('is-playing', isPlaying);
		if (isPlaying) {
			track.classList.add('is-active');
		}
		const button = track.querySelector('.pc-audio-play');
		const title = track.getAttribute('data-title') || '';

		if (button) {
			button.classList.toggle('is-on', isPlaying);
			button.setAttribute('aria-label', (isPlaying ? textPause : textPlay) + (title ? ' ' + title : ''));
		}

		if (hasDock && track === activeTrack) {
			dock.classList.toggle('is-playing', isPlaying);
			dockPlay.classList.toggle('is-on', isPlaying);
			dockPlay.setAttribute('aria-label', isPlaying ? textPause : textPlay);
		}
	}

	function setActiveTrack(track) {
		activeTrack = track;
		activeAudio = getAudioElement(track);

		if (hasDock) {
			dockTitle.textContent = track.getAttribute('data-title') || '';
			if (dockSub) {
				dockSub.textContent = track.getAttribute('data-format') || '';
			}
			const wave = track.querySelector('.pc-audio-wave');
			if (wave) {
				dockWave.setAttribute('data-seed', wave.getAttribute('data-seed') || '0.6');
				if (wave.hasAttribute('data-peaks')) {
					dockWave.setAttribute('data-peaks', wave.getAttribute('data-peaks'));
				} else {
					dockWave.removeAttribute('data-peaks');
				}
			}
			dock.classList.remove('is-playing');
			dockPlay.classList.remove('is-on');
		}

		tracks.forEach(function (item) {
			item.classList.toggle('is-active', item === track);
		});

		if (activeAudio) {
			setPlayingState(track, !activeAudio.paused);
		}
		drawAll();
		updateTrackTimes(track);
	}

	function activateTrack(track) {
		if (activeTrack === track) {
			return;
		}
		if (activeAudio && activeTrack) {
			const previousTrack = activeTrack;
			activeAudio.pause();
			activeAudio.currentTime = 0;
			updateTrackTimes(previousTrack);
		}
		setActiveTrack(track);
	}

	async function playTrack(track) {
		const audio = getAudioElement(track);
		if (!audio) {
			return;
		}

		try {
			await audio.play();
		} catch (error) {
			if (error && error.name === 'AbortError') {
				return;
			}
			setPlayingState(track, false);
			showTrackMessage(track, textLoadError, true);
		}
	}

	function setAudioPosition(audio, ratio) {
		if (hasValidDuration(audio)) {
			audio.currentTime = clampValue(ratio, 0, 1) * audio.duration;
			audio.removeAttribute('data-pending');
		} else {
			audio.setAttribute('data-pending', String(ratio));
		}
	}

	function seekAndPlay(track, ratio) {
		activateTrack(track);
		const audio = getAudioElement(track);
		if (!audio) {
			return;
		}
		setAudioPosition(audio, ratio);
		drawActive();
		if (audio.paused) {
			playTrack(track);
		}
	}

	function toggleTrack(track) {
		const audio = getAudioElement(track);
		if (!audio) {
			return;
		}
		if (activeTrack === track && !audio.paused) {
			audio.pause();
		} else {
			activateTrack(track);
			playTrack(track);
		}
	}

	/* ---------- Seek bars (tap, click, drag, keyboard) ---------- */
	function attachSeekHandlers(canvas, getTrackFn) {
		if (!canvas) {
			return;
		}

		let isPointerDown = false;
		let hasMoved = false;
		let startX = 0;

		function getRatioAtPointer(event) {
			const rect = canvas.getBoundingClientRect();
			if (!rect.width) {
				return 0;
			}
			return clampValue((event.clientX - rect.left) / rect.width, 0, 1);
		}

		canvas.addEventListener('pointerdown', function (event) {
			if (event.pointerType === 'mouse' && event.button !== 0) {
				return;
			}
			isPointerDown = true;
			hasMoved = false;
			startX = event.clientX;
			try {
				canvas.setPointerCapture(event.pointerId);
			} catch (e) {
				/* ignore capture errors */
			}
		});

		canvas.addEventListener('pointermove', function (event) {
			if (!isPointerDown) {
				return;
			}
			if (!hasMoved && Math.abs(event.clientX - startX) < 6) {
				return;
			}
			hasMoved = true;
			const track = getTrackFn();
			if (activeTrack !== track) {
				seekAndPlay(track, getRatioAtPointer(event));
			} else if (activeAudio) {
				setAudioPosition(activeAudio, getRatioAtPointer(event));
				drawActive();
				if (activeAudio.paused) {
					playTrack(track);
				}
			}
		});

		canvas.addEventListener('pointerup', function (event) {
			if (!isPointerDown) {
				return;
			}
			isPointerDown = false;
			if (!hasMoved) {
				seekAndPlay(getTrackFn(), getRatioAtPointer(event));
			}
		});

		canvas.addEventListener('pointercancel', function () {
			isPointerDown = false;
		});

		canvas.addEventListener('keydown', function (event) {
			const track = getTrackFn();
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				toggleTrack(track);
				return;
			}

			if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' && event.key !== 'Home' && event.key !== 'End') {
				return;
			}

			event.preventDefault();
			activateTrack(track);
			const audio = getAudioElement(track);
			if (!audio || !hasValidDuration(audio)) {
				return;
			}

			let nextTime = audio.currentTime;
			if (event.key === 'ArrowRight') {
				nextTime += SKIP_SECONDS;
			} else if (event.key === 'ArrowLeft') {
				nextTime -= SKIP_SECONDS;
			} else if (event.key === 'Home') {
				nextTime = 0;
			} else if (event.key === 'End') {
				nextTime = audio.duration;
			}

			audio.currentTime = clampValue(nextTime, 0, audio.duration);
			drawActive();
		});
	}

	/* ---------- Per-track wiring ---------- */
	tracks.forEach(function (track) {
		const audio = getAudioElement(track);
		const playButton = track.querySelector('.pc-audio-play');
		const wave = track.querySelector('.pc-audio-wave');

		if (playButton) {
			playButton.addEventListener('click', function () {
				toggleTrack(track);
			});
		}

		attachSeekHandlers(wave, function () {
			return track;
		});

		if (!audio) {
			return;
		}

		function onMetadataLoaded() {
			const pendingRatio = audio.getAttribute('data-pending');
			if (pendingRatio !== null && hasValidDuration(audio)) {
				setAudioPosition(audio, Number(pendingRatio));
			}
			updateTrackTimes(track);
			drawTrack(track);
			if (track === activeTrack) {
				drawDock();
			}
		}

		audio.addEventListener('loadedmetadata', onMetadataLoaded);
		audio.addEventListener('durationchange', onMetadataLoaded);
		audio.addEventListener('timeupdate', function () {
			if (track === activeTrack) {
				drawActive();
			}
		});
		audio.addEventListener('seeked', function () {
			if (track === activeTrack) {
				drawActive();
			}
		});
		audio.addEventListener('play', function () {
			setPlayingState(track, true);
			startAnimationLoop();
		});
		audio.addEventListener('pause', function () {
			setPlayingState(track, false);
		});
		audio.addEventListener('ended', function () {
			setPlayingState(track, false);
			if (track === activeTrack) {
				drawActive();
			}
		});
		audio.addEventListener('error', function () {
			showTrackMessage(track, textLoadError, true);
		});
	});

	/* ---------- Dock ---------- */
	if (hasDock) {
		dockPlay.addEventListener('click', function () {
			toggleTrack(activeTrack || tracks[0]);
		});
		attachSeekHandlers(dockWave, function () {
			return activeTrack || tracks[0];
		});
	}

	// Show the first track in the dock right away, this is the one the dock button plays
	if (hasDock) {
		setActiveTrack(tracks[0]);
		// Highlight the track only once it is played
		tracks[0].classList.remove('is-active');
	}

	window.addEventListener('resize', drawAll);
	window.addEventListener('load', drawAll);
	drawAll();
});
