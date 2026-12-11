/*
 * Phoca Upload
 * https://www.phoca.cz
 *
 * Copyright (C) 2026 Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.phocaupload').forEach((root) => new PhocaUpload(root));
});

class PhocaUpload {
    constructor(root) {
        this.root = root;
        this.input = root.querySelector('.phocaupload-input');
        this.dropzone = root.querySelector('.phocaupload-dropzone');
        this.list = root.querySelector('.phocaupload-list');
        this.selectButton = root.querySelector('.phocaupload-select');
        this.dropSelectButton = root.querySelector('.phocaupload-drop-select');
        this.startButton = root.querySelector('.phocaupload-start');
        this.actionButton = root.querySelector('.phocaupload-action');
        this.refreshStatus = root.querySelector('.phocaupload-refresh-status');
        this.refreshCountdown = root.querySelector('.phocaupload-refresh-countdown');
        this.refreshProgress = root.querySelector('.phocaupload-refresh-progress');
        this.summary = root.querySelector('.phocaupload-summary');
        this.limitLabel = root.querySelector('.phocaupload-limit').textContent;
        this.live = root.querySelector('.phocaupload-live');
        this.files = [];
        this.running = false;
        this.maxFileSize = Number(root.getAttribute('data-max-file-size')) || 0;
        this.uploadUrl = root.getAttribute('data-upload-url');
        this.init();
    }

    text(key) {
        return window.Joomla?.Text?._(key) || key;
    }

    init() {
        this.selectButton.addEventListener('click', () => this.input.click());
        this.dropSelectButton.addEventListener('click', () => this.input.click());
        this.dropzone.addEventListener('click', (event) => {
            if (!event.target.closest('button')) this.input.click();
        });
        this.dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.input.click();
            }
        });
        this.input.addEventListener('change', () => {
            this.addFiles(this.input.files);
            this.input.value = '';
        });

        ['dragenter', 'dragover'].forEach((name) => this.dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            this.dropzone.classList.add('is-dragging');
        }));
        ['dragleave', 'drop'].forEach((name) => this.dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            this.dropzone.classList.remove('is-dragging');
        }));
        this.dropzone.addEventListener('drop', (event) => this.addFiles(event.dataTransfer.files));
        this.startButton.addEventListener('click', () => this.upload());
        this.actionButton.addEventListener('click', () => {
            if (this.actionButton.getAttribute('data-mode') === 'stop') this.stopRefreshCountdown();
            else this.reloadManager();
        });
    }

    addFiles(fileList) {
        if (this.running) return;
        Array.from(fileList).forEach((file) => {
            if (this.maxFileSize && file.size > this.maxFileSize) {
                const item = { file, status: 'error', row: null };
                const message = this.text('COM_PHOCACART_UPLOAD_SIZE_ERROR')
                    .replace('%s', this.formatSize(file.size))
                    .replace('%s', this.formatSize(this.maxFileSize));
                item.row = this.addRow(file, 'error', message);
                this.files.push(item);
                this.live.textContent = `${file.name}: ${message}`;
                return;
            }
            const item = { file, status: 'queued', row: null };
            item.row = this.addRow(file, item.status, '');
            this.files.push(item);
        });
        this.updateControls();
    }

    addRow(file, status, message) {
        const row = document.createElement('li');
        row.className = `phocaupload-item is-${status}`;

        const details = document.createElement('div');
        details.className = 'phocaupload-file';
        const name = document.createElement('strong');
        name.textContent = file.name;
        const size = document.createElement('span');
        size.textContent = this.formatSize(file.size);
        details.append(name, size);

        const progress = document.createElement('progress');
        progress.className = 'phocaupload-progress';
        progress.max = 100;
        progress.value = 0;
        progress.setAttribute('aria-label', file.name);

        const state = document.createElement('span');
        state.className = 'phocaupload-state';
        state.textContent = message || this.statusText(status);
        row.append(details, progress, state);
        this.list.append(row);
        return row;
    }

    statusText(status) {
        const labels = {
            queued: 'COM_PHOCACART_UPLOAD_QUEUED',
            uploading: 'COM_PHOCACART_UPLOAD_IN_PROGRESS',
            done: 'COM_PHOCACART_UPLOAD_COMPLETE',
            error: 'COM_PHOCACART_UPLOAD_FAILED'
        };
        return this.text(labels[status] || status);
    }

    setStatus(item, status, message = '') {
        item.status = status;
        item.row.className = `phocaupload-item is-${status}`;
        item.row.querySelector('.phocaupload-state').textContent = message || this.statusText(status);
    }

    updateControls() {
        const queued = this.files.filter((item) => item.status === 'queued').length;
        this.startButton.disabled = this.running || queued === 0;
        this.selectButton.disabled = this.running;
        this.summary.textContent = queued ? `${queued} ${this.text('COM_PHOCACART_UPLOAD_FILES_SELECTED')}` : '';
    }

    async upload() {
        if (this.running) return;
        this.running = true;
        this.updateControls();
        let uploaded = 0;
        let failed = this.files.filter((item) => item.status === 'error').length;

        for (const item of this.files) {
            if (item.status !== 'queued') continue;
            const succeeded = await this.uploadFile(item);
            if (succeeded) uploaded++;
            else failed++;
        }

        this.summary.textContent = this.text('COM_PHOCACART_UPLOAD_SUMMARY')
            .replace('%1$s', String(uploaded))
            .replace('%2$s', String(failed));
        this.live.textContent = this.summary.textContent;
        this.refreshStatus.hidden = false;
        this.actionButton.disabled = false;
        this.setActionMode('stop');
        this.startRefreshCountdown(uploaded, failed);
    }

    startRefreshCountdown(uploaded, failed) {
        const duration = 3000;
        const startedAt = performance.now();
        this.refreshStatus.classList.remove('is-stopped');
        const update = () => {
            const elapsed = Math.min(performance.now() - startedAt, duration);
            const remainingSeconds = Math.max(0, Math.ceil((duration - elapsed) / 1000));
            this.refreshProgress.value = elapsed;
            this.refreshCountdown.textContent = this.text('COM_PHOCACART_UPLOAD_REFRESH_COUNTDOWN')
                .replace('%s', String(remainingSeconds));

            if (elapsed >= duration) {
                this.reloadManager(uploaded, failed);
                return;
            }
            this.refreshTimer = window.setTimeout(update, 50);
        };
        update();
    }

    stopRefreshCountdown() {
        window.clearTimeout(this.refreshTimer);
        this.refreshTimer = null;
        this.refreshCountdown.textContent = this.text('COM_PHOCACART_UPLOAD_REFRESH_STOPPED');
        this.refreshStatus.classList.add('is-stopped');
        this.setActionMode('refresh');
    }

    setActionMode(mode) {
        const isStop = mode === 'stop';
        this.actionButton.setAttribute('data-mode', mode);
        this.actionButton.querySelector('span').textContent = this.text(
            isStop ? 'COM_PHOCACART_UPLOAD_STOP_SHORT' : 'COM_PHOCACART_UPLOAD_REFRESH_SHORT'
        );
        const label = this.text(isStop ? 'COM_PHOCACART_UPLOAD_STOP_REFRESH' : 'COM_PHOCACART_UPLOAD_REFRESH');
        this.actionButton.title = label;
        this.actionButton.setAttribute('aria-label', label);
    }

    reloadManager(uploaded = this.files.filter((item) => item.status === 'done').length,
        failed = this.files.filter((item) => item.status === 'error').length) {
        const url = new URL(window.location.href);
        url.searchParams.set('muuploaded', String(uploaded));
        url.searchParams.set('mufailed', String(failed));
        window.location.assign(url.toString());
    }

    uploadFile(item) {
        return new Promise((resolve) => {
            const request = new XMLHttpRequest();
            const data = new FormData();
            data.append('file', item.file, item.file.name);
            this.setStatus(item, 'uploading');
            request.open('POST', this.uploadUrl, true);
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            request.upload.addEventListener('progress', (event) => {
                if (event.lengthComputable) item.row.querySelector('progress').value = Math.round((event.loaded / event.total) * 100);
            });
            request.addEventListener('load', () => {
                let response;
                try {
                    response = JSON.parse(request.responseText);
                } catch (error) {
                    response = null;
                }

                if (request.status >= 200 && request.status < 300 && response?.result === 'OK') {
                    item.row.querySelector('progress').value = 100;
                    this.setStatus(item, 'done');
                    resolve(true);
                    return;
                }

                const message = response?.details || response?.message || this.text('COM_PHOCACART_UPLOAD_FAILED');
                this.setStatus(item, 'error', message);
                this.live.textContent = `${item.file.name}: ${message}`;
                resolve(false);
            });
            request.addEventListener('error', () => {
                const message = this.text('COM_PHOCACART_UPLOAD_FAILED');
                this.setStatus(item, 'error', message);
                this.live.textContent = `${item.file.name}: ${message}`;
                resolve(false);
            });
            request.send(data);
        });
    }

    formatSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        const units = ['KB', 'MB', 'GB'];
        let size = bytes / 1024;
        let unit = 0;
        while (size >= 1024 && unit < units.length - 1) {
            size /= 1024;
            unit++;
        }
        return `${size.toFixed(1)} ${units[unit]}`;
    }
}
