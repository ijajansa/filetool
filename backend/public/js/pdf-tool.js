const form = document.getElementById('pdf-tool-form');
const input = document.getElementById('tool-files');
const uploadArea = document.getElementById('upload-area');
const uploadFeedback = document.getElementById('upload-feedback');
const uploadProgress = document.getElementById('upload-progress');
const uploadCaption = document.getElementById('upload-caption');
const uploadIcon = uploadArea.querySelector('.upload-step-icon .ui-icon');
const scanPreview = document.getElementById('scan-preview');
const chooseButton = document.getElementById('choose-file');
const runButton = document.getElementById('run-tool');
const fileSection = document.getElementById('selected-files');
const fileCount = document.getElementById('file-count');
const fileList = document.getElementById('file-list');
const error = document.getElementById('file-error');
const status = document.getElementById('job-status');
const details = document.getElementById('job-details');
const backgroundPreviews = document.getElementById('background-previews');
const cropPreview = document.getElementById('crop-preview');
const metadataFields = document.getElementById('metadata-fields');
const download = document.getElementById('job-download');

const acceptedExtensions = input.accept.split(',');
const minFiles = Number(form.dataset.minFiles);
const maxFiles = Number(form.dataset.maxFiles) || Infinity;
const maxBatchBytes = Number(form.dataset.maxBatchBytes) || Infinity;
const canReorder = form.hasAttribute('data-reorder-files');
let files = [];
let processing = false;

function setUploadStage(stage, caption = '') {
    uploadArea.dataset.stage = stage;
    uploadFeedback.hidden = !caption;
    uploadCaption.textContent = caption;
    uploadProgress.hidden = stage !== 'uploading';
    uploadIcon.textContent = stage === 'complete' ? 'check' : stage === 'processing' ? 'description' : 'upload_file';
}

function showError(message = '') {
    error.textContent = message;
    error.hidden = !message;
}

function setProcessing(value) {
    processing = value;
    chooseButton.disabled = value;
    runButton.disabled = value || files.length < minFiles;
    for (const button of fileList.querySelectorAll('button')) {
        button.disabled = value || button.hasAttribute('data-boundary');
    }
}

function renderFiles() {
    fileSection.hidden = files.length === 0;
    fileCount.textContent = files.length === 1 ? '1 file' : `${files.length} files`;
    fileList.replaceChildren();

    files.forEach((file, index) => {
        const row = document.createElement('div');
        row.className = 'file-item';
        const name = document.createElement('span');
        name.className = 'file-name';
        name.textContent = file.name;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'remove-file';
        remove.textContent = 'Remove';
        remove.setAttribute('aria-label', `Remove ${file.name}`);
        remove.addEventListener('click', () => {
            files.splice(index, 1);
            showError();
            renderFiles();
            (fileList.querySelectorAll('button')[index] || chooseButton).focus();
        });
        row.append(name);
        if (canReorder) {
            const actions = document.createElement('div');
            actions.className = 'file-actions';
            for (const [label, offset] of [['Move up', -1], ['Move down', 1]]) {
                const move = document.createElement('button');
                const target = index + offset;
                move.type = 'button';
                move.className = 'file-move';
                move.textContent = label;
                move.setAttribute('aria-label', `${label} ${file.name}`);
                move.toggleAttribute('data-boundary', target < 0 || target >= files.length);
                move.addEventListener('click', () => {
                    [files[index], files[target]] = [files[target], files[index]];
                    renderFiles();
                    const movedRow = fileList.children[target];
                    (movedRow.querySelector('button:not(:disabled)') || chooseButton).focus();
                });
                actions.append(move);
            }
            actions.append(remove);
            row.append(actions);
        } else {
            row.append(remove);
        }
        fileList.append(row);
    });

    updateCropPreview();
    updateBackgroundOriginal();
    resetScanPreview();
    if (!processing) {
        setUploadStage(files.length ? 'ready' : 'idle', files.length ? 'Ready to process' : '');
    }
    setProcessing(processing);
}

function selectFiles(selection) {
    if (processing) {
        return;
    }
    const originalSelection = files;
    const messages = new Set();
    for (const file of selection) {
        if (!acceptedExtensions.some(extension => file.name.toLowerCase().endsWith(extension))) {
            messages.add(`Choose a file with one of these extensions ${input.accept}.`);
            continue;
        }
        if (file.size > Number(form.dataset.maxFileBytes)) {
            messages.add(`${file.name} exceeds the ${form.dataset.maxFileSize} MB limit.`);
            continue;
        }
        if (input.multiple && files.some(item => item.name === file.name
            && item.size === file.size && item.lastModified === file.lastModified)) {
            continue;
        }
        if (input.multiple && files.length >= maxFiles) {
            messages.add(`Choose up to ${maxFiles} files.`);
            break;
        }
        if (input.multiple && files.reduce((total, item) => total + item.size, file.size) > maxBatchBytes) {
            messages.add(`This batch exceeds the ${(maxBatchBytes / 1048576).toFixed(2)} MB limit.`);
            continue;
        }
        files = input.multiple ? [...files, file] : [file];
        if (!input.multiple) {
            break;
        }
    }
    showError([...messages].join(' '));
    if (files !== originalSelection) renderFiles();
}

let scanUrls = [];
let scanOriginalUrl;
const scanPage = scanPreview?.querySelector('#scan-page');

function showScanPage(index) {
    if (scanOriginalUrl) URL.revokeObjectURL(scanOriginalUrl);
    const original = scanPreview.querySelector('#scan-original');
    const cleaned = scanPreview.querySelector('#scan-cleaned');
    const placeholder = scanPreview.querySelector('#scan-placeholder');
    scanOriginalUrl = files[index] ? URL.createObjectURL(files[index]) : '';
    if (scanOriginalUrl) original.src = scanOriginalUrl;
    else original.removeAttribute('src');

    cleaned.hidden = true;
    placeholder.hidden = false;
    if (scanUrls[index]) {
        placeholder.textContent = 'Loading cleaned scan…';
        cleaned.src = scanUrls[index];
    } else {
        cleaned.removeAttribute('src');
        placeholder.textContent = 'The cleaned page appears here after scanning.';
    }
}

function resetScanPreview() {
    if (!scanPreview) return;
    if (scanUrls.length) {
        status.textContent = '';
        download.hidden = true;
        details.hidden = true;
    }
    scanUrls = [];
    scanPreview.hidden = files.length === 0;
    scanPreview.querySelector('#scan-page-control').hidden = files.length < 2;
    scanPage.replaceChildren(...files.map((file, index) => new Option(`Page ${index + 1}`, String(index))));
    showScanPage(0);
}

if (scanPreview) {
    const cleaned = scanPreview.querySelector('#scan-cleaned');
    const placeholder = scanPreview.querySelector('#scan-placeholder');
    scanPage.addEventListener('change', () => showScanPage(Number(scanPage.value)));
    cleaned.addEventListener('load', () => {
        if (!cleaned.hasAttribute('src')) return;
        cleaned.hidden = false;
        placeholder.hidden = true;
    });
    cleaned.addEventListener('error', () => {
        if (cleaned.hasAttribute('src')) placeholder.textContent = 'Preview unavailable. You can still download the PDF.';
    });
}

let backgroundFile;
let originalUrl;
let resultUrl;
let resultPreviewRequest;

function clearBackgroundResult() {
    if (!backgroundPreviews) {
        return;
    }
    resultPreviewRequest?.abort();
    if (resultUrl) {
        URL.revokeObjectURL(resultUrl);
        resultUrl = undefined;
    }
    const result = backgroundPreviews.querySelector('#background-after');
    result.hidden = true;
    result.querySelector('img').removeAttribute('src');
}

function updateBackgroundOriginal() {
    if (!backgroundPreviews || backgroundFile === files[0]) {
        return;
    }
    clearBackgroundResult();
    download.hidden = true;
    details.hidden = true;
    status.textContent = '';
    if (originalUrl) {
        URL.revokeObjectURL(originalUrl);
        originalUrl = undefined;
    }
    backgroundFile = files[0];
    const before = backgroundPreviews.querySelector('#background-before');
    const image = before.querySelector('img');
    before.hidden = true;
    backgroundPreviews.hidden = true;
    if (backgroundFile) {
        originalUrl = URL.createObjectURL(backgroundFile);
        image.src = originalUrl;
    } else {
        image.removeAttribute('src');
    }
}

if (backgroundPreviews) {
    const before = backgroundPreviews.querySelector('#background-before');
    before.querySelector('img').addEventListener('load', () => {
        before.hidden = false;
        backgroundPreviews.hidden = false;
    });
}

async function showBackgroundResult(url) {
    if (!backgroundPreviews) {
        return;
    }
    const controller = new AbortController();
    resultPreviewRequest = controller;
    try {
        const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
        if (!response.ok || response.headers.get('Content-Type') !== 'image/png') {
            return;
        }
        const image = await response.blob();
        if (controller.signal.aborted) {
            return;
        }
        const after = backgroundPreviews.querySelector('#background-after');
        resultUrl = URL.createObjectURL(image);
        after.querySelector('img').src = resultUrl;
        after.hidden = false;
        backgroundPreviews.hidden = false;
    } catch {
        // The download link stays available if the optional preview cannot load.
    }
}

let previewUrl;
let previewFile;

function drawCropArea() {
    const image = cropPreview.querySelector('img');
    const selection = cropPreview.querySelector('.crop-selection');
    const { naturalWidth, naturalHeight } = image;
    const [left, top, width, height] = ['left', 'top', 'width', 'height'].map(name => Number(form.elements[name].value));
    const fits = width > 0 && height > 0 && left >= 0 && top >= 0 && left + width <= naturalWidth && top + height <= naturalHeight;
    selection.hidden = !fits;
    if (fits) {
        for (const [property, fraction] of Object.entries({
            left: left / naturalWidth, top: top / naturalHeight, width: width / naturalWidth, height: height / naturalHeight,
        })) {
            selection.style[property] = `${fraction * 100}%`;
        }
    }
}

function updateCropPreview() {
    if (!cropPreview || previewFile === files[0]) {
        return;
    }
    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }
    previewFile = files[0];
    cropPreview.hidden = true;
    const image = cropPreview.querySelector('img');
    if (previewFile) {
        previewUrl = URL.createObjectURL(previewFile);
        image.src = previewUrl;
    } else {
        previewUrl = undefined;
        image.removeAttribute('src');
    }
}

if (cropPreview) {
    const image = cropPreview.querySelector('img');
    image.addEventListener('load', () => {
        cropPreview.hidden = false;
        cropPreview.querySelector('figcaption').textContent = `${image.naturalWidth} × ${image.naturalHeight} px`;
        drawCropArea();
    });
    image.addEventListener('error', () => { cropPreview.hidden = true; });
    for (const name of ['left', 'top', 'width', 'height']) {
        form.elements[name].addEventListener('input', drawCropArea);
    }
}

if (metadataFields) {
    const action = form.elements.namedItem('action');
    action.addEventListener('change', () => {
        metadataFields.hidden = metadataFields.disabled = action.value !== 'edit';
    });
}

chooseButton.addEventListener('click', () => input.click());
input.addEventListener('change', () => {
    selectFiles(input.files);
    input.value = '';
});
uploadArea.addEventListener('dragover', event => {
    event.preventDefault();
    if (!processing) {
        uploadArea.classList.add('dragover');
    }
});
uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragover'));
uploadArea.addEventListener('drop', event => {
    event.preventDefault();
    uploadArea.classList.remove('dragover');
    selectFiles(event.dataTransfer.files);
});

async function fetchJson(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });
    return checkedResult(response.ok, await response.json().catch(() => null));
}

function checkedResult(ok, result) {
    if (!ok || result?.success !== true) {
        const errors = Object.values(result?.errors ?? {}).flat();
        throw new Error(errors[0] || result?.message || 'The request failed. Please try again.');
    }
    return result;
}

function sendUpload(data) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', form.getAttribute('action'));
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.upload.addEventListener('progress', event => {
            if (event.lengthComputable) {
                const progress = Math.round(event.loaded / event.total * 100);
                uploadProgress.value = progress;
                uploadCaption.textContent = progress === 100 ? 'Upload received. Checking files…' : `Uploading ${progress}%`;
            }
        });
        request.addEventListener('load', () => {
            try {
                resolve(checkedResult(request.status >= 200 && request.status < 300, request.response));
            } catch (failure) {
                reject(failure);
            }
        });
        request.addEventListener('error', () => reject(new Error('The upload connection was interrupted. Please try again.')));
        request.addEventListener('abort', () => reject(new Error('The upload ended before it finished.')));
        request.send(data);
    });
}

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (processing || files.length < minFiles) {
        return;
    }

    setProcessing(true);
    showError();
    download.hidden = true;
    details.hidden = true;
    clearBackgroundResult();
    resetScanPreview();
    uploadProgress.removeAttribute('value');
    setUploadStage('uploading', 'Uploading files…');
    status.textContent = 'Uploading…';

    try {
        const data = new FormData(form);
        data.delete(input.name);
        for (const file of files) {
            data.append(input.name, file);
        }

        const job = await sendUpload(data);
        setUploadStage('processing', 'Upload complete');
        status.textContent = 'Processing…';
        const deadline = Date.now() + 16 * 60 * 1000;

        while (Date.now() < deadline) {
            await new Promise(resolve => setTimeout(resolve, 2000));
            const update = await fetchJson(job.status_url);
            if (update.status === 'FAILURE' || update.status === 'REVOKED') {
                throw new Error(update.error || 'The file could not be processed.');
            }
            if (update.status === 'SUCCESS') {
                setUploadStage('complete', 'Result ready');
                status.textContent = 'Your file is ready.';
                const result = update.result ?? {};
                const name = result.filename || form.dataset.downloadName;
                const extension = name.split('.').at(-1).toUpperCase();
                download.textContent = extension ? `Download ${extension}` : 'Download result';
                if (Number.isFinite(result.output_bytes)) {
                    const size = `${Math.max(0.1, result.output_bytes / 1024).toFixed(1)} KB`;
                    details.textContent = result.width && result.height ? `${result.width} × ${result.height} px · ${size}` : size;
                    details.hidden = false;
                }
                if (scanPreview && Array.isArray(result.preview_urls)) {
                    scanUrls = result.preview_urls;
                    showScanPage(Number(scanPage.value));
                    details.textContent = result.searchable_pages === 0
                        ? 'No readable printed text was found. You can still download the cleaned PDF.'
                        : `Searchable text on ${result.searchable_pages} of ${result.page_count} pages. Edges detected on ${result.cropped_pages}.`;
                    details.hidden = false;
                }
                download.href = job.download_url;
                download.hidden = false;
                void showBackgroundResult(job.download_url);
                const password = form.elements.namedItem('password');
                if (password) {
                    password.value = '';
                }
                return;
            }
            if (scanPreview) {
                const message = update.status === 'STARTED' ? 'Cleaning pages and recognizing text…' : 'Waiting for the scan worker…';
                if (status.textContent !== message) status.textContent = message;
            }
        }

        throw new Error('Processing took too long. Please try again.');
    } catch (failure) {
        status.textContent = '';
        setUploadStage(files.length ? 'ready' : 'idle', files.length ? 'Ready to try again' : '');
        showError(failure.message);
    } finally {
        setProcessing(false);
    }
});
