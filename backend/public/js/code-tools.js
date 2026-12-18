const form = document.getElementById('code-tool-form');
if (form) {
    const input = form.elements.content;
    const output = document.getElementById('code-output');
    const run = document.getElementById('code-run');
    const sample = document.getElementById('code-sample');
    const copy = document.getElementById('code-copy');
    const download = document.getElementById('code-download');
    const clear = document.getElementById('code-clear');
    const status = document.getElementById('code-status');
    const error = document.getElementById('code-error');
    const inputSize = document.getElementById('input-size');
    const outputSize = document.getElementById('output-size');
    const imageFile = document.getElementById('image-file');
    const imagePreview = document.getElementById('decoded-image-preview');
    const sourceImageCard = document.getElementById('image-source-card');
    const sourceImagePreview = document.getElementById('image-source-preview');
    const sourceImageName = document.getElementById('image-source-name');
    const uploadCard = document.querySelector('.image-upload-card');
    const inputLimit = Number(form.dataset.inputLimit) || 500000;
    let busy = false;

    function setStatus(message, state = '') {
        status.textContent = message;
        status.dataset.state = state;
    }

    function showError(message = '') {
        error.textContent = message;
        error.hidden = !message;
    }

    function updateInputSize() {
        inputSize.textContent = `${input.value.length.toLocaleString()} / ${inputLimit.toLocaleString()}`;
    }

    function resetOutput() {
        output.value = '';
        if (imagePreview) {
            imagePreview.hidden = true;
            imagePreview.removeAttribute('src');
        }
        if (sourceImageCard) {
            sourceImageCard.hidden = true;
            sourceImagePreview.removeAttribute('src');
        }
        outputSize.textContent = 'Ready';
        copy.disabled = true;
        download.disabled = true;
        setStatus('');
    }

    function setBusy(value) {
        busy = value;
        run.disabled = value;
        sample.disabled = value;
        clear.disabled = value;
        run.textContent = value ? 'Processing…' : form.dataset.toolName;
    }

    input.addEventListener('input', () => {
        updateInputSize();
        resetOutput();
        showError();
    });

    sample.addEventListener('click', () => {
        input.value = form.dataset.sample || '';
        updateInputSize();
        resetOutput();
        showError();
        input.focus();
    });

    function loadImageFile(file) {
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            showError('Choose a supported image file.');
            return;
        }
        const reader = new FileReader();
        reader.addEventListener('load', () => {
            const dataUri = String(reader.result || '');
            if (dataUri.length > inputLimit) {
                showError(`This image is too large for the ${inputLimit.toLocaleString()} character workspace. Choose a smaller image.`);
                imageFile.value = '';
                return;
            }
            input.value = dataUri;
            updateInputSize();
            resetOutput();
            if (sourceImageCard) {
                sourceImagePreview.src = dataUri;
                sourceImageName.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
                sourceImageCard.hidden = false;
            }
            showError();
        });
        reader.readAsDataURL(file);
    }

    imageFile?.addEventListener('change', () => loadImageFile(imageFile.files?.[0]));
    uploadCard?.addEventListener('dragover', event => {
        event.preventDefault();
        uploadCard.dataset.dragging = 'true';
    });
    uploadCard?.addEventListener('dragleave', () => {
        delete uploadCard.dataset.dragging;
    });
    uploadCard?.addEventListener('drop', event => {
        event.preventDefault();
        delete uploadCard.dataset.dragging;
        loadImageFile(event.dataTransfer?.files?.[0]);
    });

    clear.addEventListener('click', () => {
        input.value = '';
        if (imageFile) imageFile.value = '';
        updateInputSize();
        resetOutput();
        showError();
        input.focus();
    });

    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(output.value);
            setStatus('Output copied to the clipboard.', 'success');
        } catch {
            output.focus();
            output.select();
            setStatus('Select the output and copy it with your keyboard.');
        }
    });

    download.addEventListener('click', () => {
        const extension = form.dataset.downloadName.split('.').at(-1).toLowerCase();
        if (output.value.startsWith('data:image/')) {
            const match = output.value.match(/^data:image\/([\w.+-]+);base64,/);
            const suffix = match?.[1] === 'jpeg' ? 'jpg' : (match?.[1] || 'png');
            fetch(output.value).then(response => response.blob()).then(blob => {
                const url = URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.download = `decoded-image.${suffix}`;
                anchor.click();
                URL.revokeObjectURL(url);
            });
            setStatus('Your image has been downloaded.', 'success');
            return;
        }
        const mime = {
            css: 'text/css', html: 'text/html', js: 'text/javascript', json: 'application/json',
            php: 'application/x-httpd-php', xml: 'application/xml',
        }[extension] || 'text/plain';
        const url = URL.createObjectURL(new Blob([output.value], { type: `${mime};charset=utf-8` }));
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = form.dataset.downloadName;
        anchor.click();
        URL.revokeObjectURL(url);
        setStatus('Your file has been downloaded.', 'success');
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !input.value.trim()) {
            showError(form.dataset.toolTask === 'sitemap_xml_generator'
                ? 'Enter your website domain to start the crawl.'
                : (form.dataset.toolTask === 'image_to_base64'
                    ? 'Choose an image or paste its image data URI first.'
                    : (form.dataset.toolTask === 'base64_to_image'
                        ? 'Paste Base64 image data first.'
                        : 'Paste code into the input editor first.')));
            return;
        }

        setBusy(true);
        showError();
        resetOutput();

        if (['image_to_base64', 'base64_to_image'].includes(form.dataset.toolTask)) {
            try {
                const source = input.value.trim().replace(/\s/g, '');
                let match = source.match(/^data:(image\/[\w.+-]+);base64,([A-Za-z0-9+/=]+)$/);
                if (!match && form.dataset.toolTask === 'base64_to_image') {
                    const payload = source;
                    const mime = payload.startsWith('iVBORw0KGgo') ? 'image/png'
                        : (payload.startsWith('/9j/') ? 'image/jpeg'
                            : (payload.startsWith('R0lGOD') ? 'image/gif'
                                : (payload.startsWith('UklGR') ? 'image/webp' : '')));
                    if (mime) match = [source, mime, payload];
                }
                if (!match || !match[2].replace(/\s/g, '')) throw new Error('Paste a valid image data URI or raw PNG, JPEG, GIF, or WebP Base64 string.');
                const payload = match[2].replace(/\s/g, '');
                const decoded = atob(payload);
                if (decoded.length === 0) throw new Error('The Base64 image data is empty.');
                output.value = form.dataset.toolTask === 'image_to_base64' ? payload : `data:${match[1]};base64,${payload}`;
                outputSize.textContent = `${output.value.length.toLocaleString()} characters`;
                copy.disabled = false;
                download.disabled = false;
                if (imagePreview) {
                    imagePreview.src = output.value;
                    imagePreview.hidden = false;
                }
                setStatus(form.dataset.toolTask === 'image_to_base64' ? 'Image encoded locally.' : 'Image data decoded and previewed.', 'success');
            } catch (failure) {
                showError(failure.message || 'The image data could not be converted.');
            } finally {
                setBusy(false);
            }
            return;
        }

        setStatus(form.dataset.toolTask === 'sitemap_xml_generator' ? 'Crawling your website…' : 'Processing your code…');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
                cache: 'no-store',
            });
            const result = await response.json().catch(() => null);
            if (!response.ok || result?.success !== true || typeof result.output !== 'string') {
                const validationErrors = Object.values(result?.errors || {}).flat();
                throw new Error(validationErrors[0] || result?.message || result?.detail || 'The code could not be processed.');
            }

            output.value = result.output;
            if (imagePreview) {
                imagePreview.src = result.output;
                imagePreview.hidden = false;
            }
            outputSize.textContent = `${result.output.length.toLocaleString()} characters`;
            copy.disabled = false;
            download.disabled = false;
            if (form.dataset.toolTask === 'sitemap_xml_generator') {
                const pageCount = (result.output.match(/<url>/g) || []).length;
                setStatus(`Crawled ${pageCount} page${pageCount === 1 ? '' : 's'} and built your sitemap.`, 'success');
            } else {
                setStatus(result.valid === true ? 'Valid JSON. Formatting complete.' : 'Processing complete.', 'success');
            }
        } catch (failure) {
            setStatus('');
            showError(failure.message || 'The request failed. Please try again.');
        } finally {
            setBusy(false);
        }
    });

    updateInputSize();
    setBusy(false);
}
