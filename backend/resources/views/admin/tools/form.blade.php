<div class="admin-editor">
    <a class="back-link" href="{{ route('admin.tools.index') }}"><x-ui-icon name="arrow_back" /> Tools</a>
    <header class="admin-page-heading">
        <div>
            <h1>{{ $tool ? 'Edit tool' : 'Add tool' }}</h1>
            @if($tool)<p>{{ $tool->name }}</p>@endif
        </div>
        <a class="button admin-button-secondary" href="#seo-settings">SEO settings</a>
    </header>

    <x-admin.alerts />

    <form class="admin-panel admin-editor-form" method="POST"
          action="{{ $tool ? route('admin.tools.update', $tool) : route('admin.tools.store') }}">
        @csrf
        @if($tool)@method('PUT')@endif

        <fieldset class="admin-form-section">
            <legend>Tool details</legend>
            <div class="admin-form-grid">
                <label class="admin-field">
                    <span>Tool name</span>
                    <input type="text" name="name" value="{{ old('name', $tool?->name) }}" placeholder="Resize Image" required>
                </label>
                <label class="admin-field">
                    <span>Category</span>
                    <select name="category_id" required>
                        @unless($tool)<option value="">Select a category</option>@endunless
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $tool?->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="admin-field">
                    <span>Slug</span>
                    <input type="text" name="slug" value="{{ old('slug', $tool?->slug) }}" placeholder="resize-image">
                    <small>Leave blank to generate it from the tool name.</small>
                </label>
                <label class="admin-field">
                    <span>Icon</span>
                    <input type="text" name="icon" value="{{ old('icon', $tool?->icon) }}" placeholder="📄">
                </label>
                <label class="admin-field admin-field-wide">
                    <span>Description</span>
                    <textarea name="description" rows="4">{{ old('description', $tool?->description) }}</textarea>
                </label>
            </div>
        </fieldset>

        <fieldset class="admin-form-section">
            <legend>Processing</legend>
            <div class="admin-form-grid">
                <label class="admin-field">
                    <span>Processing type</span>
                    <select name="processing_type">
                        <option value="">Select a type</option>
                        <option value="python" @selected(old('processing_type', $tool?->processing_type) === 'python')>Python</option>
                        <option value="laravel" @selected(old('processing_type', $tool?->processing_type) === 'laravel')>Laravel</option>
                    </select>
                </label>
                <label class="admin-field">
                    <span>Python task</span>
                    <input type="text" name="python_task" list="python-tasks" value="{{ old('python_task', $tool?->python_task) }}" placeholder="Choose an operation">
                    <datalist id="python-tasks">
                        @foreach(\App\Services\ProcessingTools::OPERATIONS as $task => $operation)
                            <option value="{{ $task }}">{{ config('image_catalog.tools.'.$task.'.name') ?? Str::headline($task) }}</option>
                        @endforeach
                    </datalist>
                </label>
                <label class="admin-field">
                    <span>Upload limit per file (MB)</span>
                    <input type="number" name="max_upload_mb" min="1" max="50"
                           value="{{ old('max_upload_mb', $tool?->max_upload_mb) }}" placeholder="Use the default limit">
                    <small>Image tools allow up to 25 MB. The server may impose a lower limit.</small>
                </label>
                <label class="admin-field">
                    <span>Maximum files per job</span>
                    <input type="number" name="max_files" min="1" max="100"
                           value="{{ old('max_files', $tool?->max_files) }}" placeholder="Use the operation limit">
                    <small>Single-file tools accept one file. Image batches allow up to 30.</small>
                </label>
            </div>
        </fieldset>

        <fieldset class="admin-form-section">
            <legend>Access and processing limits</legend>
            <div class="admin-form-grid">
                <label class="admin-field">
                    Allowed formats
                    <input name="allowed_formats" value="{{ old('allowed_formats', $tool?->allowed_formats) }}" placeholder="Use operation formats">
                    <small>Enter supported extensions separated by commas, such as jpg,png.</small>
                </label>
                <label class="admin-field">
                    Maximum pages per PDF
                    <input type="number" name="max_pdf_pages" min="1" max="100000" value="{{ old('max_pdf_pages', $tool?->max_pdf_pages) }}">
                </label>
                <label class="admin-field">
                    Requests per minute per account or guest IP
                    <input type="number" name="requests_per_minute" min="1" max="300" value="{{ old('requests_per_minute', $tool?->requests_per_minute) }}" placeholder="20">
                </label>
                <label class="admin-field">
                    Operation defaults (JSON)
                    @php($settings = \App\Services\ProcessingTools::OPERATIONS[old('python_task', $tool?->python_task)] ?? [])
                    <textarea name="operation_defaults"  rows="2" placeholder='{"quality":75}'>{{ old('operation_defaults', $tool?->operation_defaults ? json_encode($tool->operation_defaults) : '') }}</textarea>
                    @if(!empty($settings['defaults']))<small>Supported settings: {{ implode(', ', $settings['defaults']) }}.</small>@endif
                </label>
                <label class="admin-check">
                    <input type="hidden" name="is_private" value="0">
                    <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $tool?->is_private ?? false))>
                    Private tool
                </label>
                <label class="admin-check">
                    <input type="hidden" name="allow_guests" value="0">
                    <input type="checkbox" name="allow_guests" value="1" @checked(old('allow_guests', $tool?->allow_guests ?? true))>
                    Allow guests
                </label>
            </div>
        </fieldset>

        <fieldset class="admin-form-section">
            <legend>Visibility</legend>
            <div class="admin-form-grid">
                <label class="admin-field">
                    <span>Sort order</span>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $tool?->sort_order ?? 0) }}" min="0">
                </label>
                <div class="admin-check-group">
                    <label class="admin-check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tool?->is_active ?? true))>
                        <span>Active tool</span>
                    </label>
                    <label class="admin-check">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $tool?->is_featured ?? false))>
                        <span>Featured tool</span>
                    </label>
                    <label class="admin-check">
                        <input type="hidden" name="maintenance_mode" value="0">
                        <input type="checkbox" name="maintenance_mode" value="1" @checked(old('maintenance_mode', $tool?->maintenance_mode ?? false))>
                        <span>Maintenance mode</span>
                    </label>
                </div>
            </div>
        </fieldset>

        <x-admin.seo-editor :record="$tool"
            :preview-url="$tool ? route('admin.tools.seo-preview.update', $tool) : route('admin.tools.seo-preview.create')" />

        <div class="admin-form-actions">
            <a class="button admin-button-secondary" href="{{ route('admin.tools.index') }}">Cancel</a>
            <button class="button button-primary" type="submit">{{ $tool ? 'Update tool' : 'Save tool' }}</button>
        </div>
    </form>
</div>
