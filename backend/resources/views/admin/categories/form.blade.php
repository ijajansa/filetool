<div class="admin-editor">
    <a class="back-link" href="{{ route('admin.categories.index') }}"><x-ui-icon name="arrow_back" /> Categories</a>
    <header class="admin-page-heading">
        <div>
            <h1>{{ $category ? 'Edit category' : 'Add category' }}</h1>
            @if($category)<p>{{ $category->name }}</p>@endif
        </div>
        <a class="button admin-button-secondary" href="#seo-settings">SEO settings</a>
    </header>

    <x-admin.alerts />

    <form class="admin-panel admin-editor-form" method="POST"
          action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if($category)@method('PUT')@endif

        <fieldset class="admin-form-section">
            <legend>Category details</legend>
            <div class="admin-form-grid">
                <label class="admin-field">
                    <span>Category name</span>
                    <input type="text" name="name" value="{{ old('name', $category?->name) }}" placeholder="PDF Tools" required>
                </label>
                <label class="admin-field">
                    <span>Slug</span>
                    <input type="text" name="slug" value="{{ old('slug', $category?->slug) }}" placeholder="pdf-tools">
                    <small>Leave blank to generate it from the category name.</small>
                </label>
                <label class="admin-field">
                    <span>Icon</span>
                    <input type="text" name="icon" value="{{ old('icon', $category?->icon) }}" placeholder="📁">
                </label>
                <label class="admin-field">
                    <span>Sort order</span>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $category?->sort_order ?? 0) }}" min="0">
                </label>
                <label class="admin-field admin-field-wide">
                    <span>Description</span>
                    <textarea name="description" rows="3">{{ old('description', $category?->description) }}</textarea>
                </label>
            </div>
        </fieldset>

        <fieldset class="admin-form-section">
            <legend>Visibility</legend>
            <label class="admin-check">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category?->is_active ?? true))>
                <span>Active category</span>
            </label>
        </fieldset>

        <x-admin.seo-editor :record="$category"
            :preview-url="$category ? route('admin.categories.seo-preview.update', $category) : route('admin.categories.seo-preview.create')" />

        <div class="admin-form-actions">
            <a class="button admin-button-secondary" href="{{ route('admin.categories.index') }}">Cancel</a>
            <button class="button button-primary" type="submit">{{ $category ? 'Update category' : 'Save category' }}</button>
        </div>
    </form>
</div>
