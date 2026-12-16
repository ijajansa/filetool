@php($defaults = $tool->operation_defaults ?? [])

@switch($task)
    @case('split_pdf')
        <div class="tool-options">
            <label>
                Page ranges
                <input name="ranges" type="text" placeholder="1-3, 5" maxlength="1000">
                <small>Leave blank to create one PDF per page. Enter a range for each PDF you want.</small>
            </label>
        </div>
        @break

    @case('compress_pdf')
        <div class="tool-options">
            <label>
                Compression quality
                <select name="quality">
                    <option value="screen" @selected((string) ($defaults['quality'] ?? 'ebook') === 'screen')>Smallest file</option>
                    <option value="ebook" @selected((string) ($defaults['quality'] ?? 'ebook') === 'ebook')>Balanced</option>
                    <option value="printer" @selected((string) ($defaults['quality'] ?? 'ebook') === 'printer')>Print quality</option>
                    <option value="prepress" @selected((string) ($defaults['quality'] ?? 'ebook') === 'prepress')>Prepress quality</option>
                </select>
            </label>
        </div>
        @break

    @case('pdf_to_images')
        <div class="tool-options">
            <label>
                Image format
                <select name="image_format">
                    <option value="jpg" @selected((string) ($defaults['image_format'] ?? 'jpg') === 'jpg')>JPG</option>
                    <option value="png" @selected((string) ($defaults['image_format'] ?? 'jpg') === 'png')>PNG</option>
                </select>
            </label>
            <label>
                Resolution (DPI)
                <input name="dpi" type="number" min="72" max="600" value="{{ $defaults['dpi'] ?? 150 }}" required>
            </label>
        </div>
        @break

    @case('rotate_pdf')
    @case('extract_pdf_pages')
    @case('delete_pdf_pages')
        <div class="tool-options">
            @if($task === 'rotate_pdf')
                <label>
                    Clockwise rotation
                    <select name="rotation">
                        <option value="90" @selected((string) ($defaults['rotation'] ?? '90') === '90')>90°</option>
                        <option value="180" @selected((string) ($defaults['rotation'] ?? '90') === '180')>180°</option>
                        <option value="270" @selected((string) ($defaults['rotation'] ?? '90') === '270')>270°</option>
                    </select>
                </label>
            @endif
            <label>
                Page numbers
                <input name="pages" type="text" placeholder="1, 3, 5" @required($task !== 'rotate_pdf')>
                <small>
                    Enter page numbers separated by commas.
                    @if($task === 'rotate_pdf')
                        Leave blank to rotate every page.
                    @endif
                </small>
            </label>
        </div>
        @break

    @case('protect_pdf')
    @case('unlock_pdf')
        <div class="tool-options">
            <label>
                PDF password
                <input name="password" type="password" required
                       @if($task === 'protect_pdf') minlength="4" autocomplete="new-password"
                       @else autocomplete="off" @endif>
                @if($task === 'protect_pdf')
                    <small>Use at least four characters.</small>
                @endif
            </label>
        </div>
        @break

    @case('add_watermark')
        <div class="tool-options">
            <label>
                Watermark text
                <input name="watermark_text" type="text" maxlength="200" required>
            </label>
            <label>
                Position
                <select name="position">
                    <option value="center" @selected((string) ($defaults['position'] ?? 'center') === 'center')>Center</option>
                    <option value="top" @selected((string) ($defaults['position'] ?? 'center') === 'top')>Top</option>
                    <option value="bottom" @selected((string) ($defaults['position'] ?? 'center') === 'bottom')>Bottom</option>
                </select>
            </label>
            <label>
                Opacity
                <input name="opacity" type="number" min="0" max="1" step="0.01" value="{{ $defaults['opacity'] ?? 0.3 }}" required>
            </label>
            <label>
                Rotation (degrees)
                <input name="rotation" type="number" min="-360" max="360" value="{{ $defaults['rotation'] ?? 45 }}" required>
            </label>
        </div>
        @break
@endswitch
