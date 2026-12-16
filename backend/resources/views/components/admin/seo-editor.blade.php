@props(['record', 'previewUrl'])

<fieldset class="admin-form-section admin-seo" id="seo-settings" data-seo-preview="{{ $previewUrl }}">
    <legend>Search &amp; sharing</legend>
    <p class="admin-seo-hint">Leave either field blank to use the automatic metadata from the catalog.</p>

    <div class="admin-seo-grid">
        <div class="admin-seo-fields">
            <div class="admin-field">
                <label for="seo-title">SEO title</label>
                <input type="text" id="seo-title" name="seo_title" value="{{ old('seo_title', $record?->seo_title) }}"
                       maxlength="{{ \App\Services\CatalogSeo::TITLE_LIMIT }}" placeholder="Automatic page title"
                       aria-describedby="seo-title-count">
                <small id="seo-title-count" data-seo-count="seo_title"></small>
            </div>
            <div class="admin-field">
                <label for="seo-description">Meta description</label>
                <textarea id="seo-description" name="seo_description" rows="4" maxlength="{{ \App\Services\CatalogSeo::DESCRIPTION_LIMIT }}"
                          placeholder="Automatic page description" aria-describedby="seo-description-count">{{ old('seo_description', $record?->seo_description) }}</textarea>
                <small id="seo-description-count" data-seo-count="seo_description"></small>
            </div>
            @error('seo_title')<p class="admin-seo-error">{{ $message }}</p>@enderror
            @error('seo_description')<p class="admin-seo-error">{{ $message }}</p>@enderror
            <p class="admin-seo-hint" data-seo-index hidden></p>
        </div>

        <div class="admin-seo-previews">
            <p class="admin-seo-hint" data-seo-status role="status"></p>

            <section class="admin-seo-card" aria-labelledby="seo-search-heading" data-seo-card hidden>
                <h2 id="seo-search-heading">Search result preview</h2>
                <p class="admin-seo-url" data-seo-url></p>
                <p class="admin-seo-preview-title" data-seo-title></p>
                <p class="admin-seo-preview-description" data-seo-description></p>
            </section>

            <section class="admin-seo-card admin-seo-share" aria-labelledby="seo-share-heading" data-seo-card hidden>
                <img src="{{ asset('images/filetool-documents.webp') }}" alt="" width="1200" height="900" loading="lazy">
                <div>
                    <h2 id="seo-share-heading">Social link preview</h2>
                    <p class="admin-seo-preview-title" data-seo-title></p>
                    <p class="admin-seo-preview-description" data-seo-description></p>
                </div>
            </section>
        </div>
    </div>
</fieldset>

@pushOnce('scripts')
    <script src="{{ asset('js/admin-seo.js') }}" type="module"></script>
@endPushOnce
