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
        inputSize.textContent = `${input.value.length.toLocaleString()} / 500,000`;
    }

    function resetOutput() {
        output.value = '';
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

    clear.addEventListener('click', () => {
        input.value = '';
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
            showError('Paste code into the input editor first.');
            return;
        }

        setBusy(true);
        showError();
        resetOutput();
        setStatus('Processing your code…');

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
            outputSize.textContent = `${result.output.length.toLocaleString()} characters`;
            copy.disabled = false;
            download.disabled = false;
            setStatus(result.valid === true ? 'Valid JSON. Formatting complete.' : 'Processing complete.', 'success');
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
