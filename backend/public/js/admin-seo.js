const editor = document.querySelector('[data-seo-preview]');
const form = editor.form;
const fields = ['name', 'slug', 'description', 'category_id', 'python_task', 'seo_title', 'seo_description', 'is_active', 'is_private'];
const counts = editor.querySelectorAll('[data-seo-count]');
const cards = editor.querySelectorAll('[data-seo-card]');
const status = editor.querySelector('[data-seo-status]');
const indexing = editor.querySelector('[data-seo-index]');

let pending;
let timer;

function updateCounts() {
    for (const counter of counts) {
        const input = form.elements.namedItem(counter.dataset.seoCount);
        counter.textContent = input.value
            ? `${input.value.length} / ${input.maxLength}`
            : `Automatic · Up to ${input.maxLength} characters`;
    }
}

async function updatePreview() {
    const request = new AbortController();
    pending = request;
    const draft = {};
    for (const field of fields) {
        const element = form.querySelector(`input[type="checkbox"][name="${field}"]`) || form.elements.namedItem(field);
        if (element) {
            draft[field] = element.type === 'checkbox' ? element.checked : element.value;
        }
    }

    try {
        const response = await fetch(editor.dataset.seoPreview, {
            method: 'POST',
            signal: request.signal,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
            },
            body: JSON.stringify(draft),
        });

        if (!response.ok) {
            throw new Error('SEO preview is unavailable. Check the form fields and try again.');
        }

        const preview = await response.json();
        if (request.signal.aborted) return;

        for (const element of editor.querySelectorAll('[data-seo-title]')) {
            element.textContent = preview.title;
        }
        for (const element of editor.querySelectorAll('[data-seo-description]')) {
            element.textContent = preview.description;
        }
        editor.querySelector('[data-seo-url]').textContent = preview.url || 'Add a name or slug to preview the URL.';
        indexing.textContent = preview.canonical
            ? 'These settings allow the public page to be indexed.'
            : 'These settings exclude the page from the sitemap and indexing.';
        indexing.hidden = false;
        cards.forEach(card => { card.hidden = false; });
        status.textContent = '';
    } catch {
        if (request.signal.aborted) return;
        cards.forEach(card => { card.hidden = true; });
        indexing.hidden = true;
        status.textContent = 'Preview unavailable. Check the form fields or reload the editor.';
    }
}

form.addEventListener('input', event => {
    if (!fields.includes(event.target.name)) return;

    updateCounts();
    pending?.abort();
    clearTimeout(timer);
    timer = setTimeout(updatePreview, 250);
});

updateCounts();
status.textContent = 'Loading preview…';
updatePreview();
