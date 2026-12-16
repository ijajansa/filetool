@php
    $defaults = $tool->operation_defaults ?? [];
    $hasFormats = in_array($task, ['compress_image', 'bulk_compress_images', 'convert_image', 'optimize_image_quality'], true);
    $hasQuality = $hasFormats || in_array($task, ['png_to_jpg', 'image_to_webp'], true);
    $hasSize = in_array($task, ['resize_image', 'bulk_resize_images', 'crop_image', 'adjust_image_dimensions'], true);
    $exactSize = in_array($task, ['crop_image', 'adjust_image_dimensions'], true);
@endphp

@if($task === 'crop_image')
    <figure class="crop-preview" id="crop-preview" hidden>
        <div class="crop-preview-frame">
            <img alt="Selected image preview">
            <div class="crop-selection" hidden aria-hidden="true"></div>
        </div>
        <figcaption></figcaption>
    </figure>
@endif

@if($hasFormats || $hasQuality || $hasSize || in_array($task, ['image_to_pdf', 'rotate_image', 'flip_image', 'image_metadata'], true))
    <div class="tool-options">
        @if($hasFormats)
            <label>
                Output format
                <select name="format" @required($task === 'convert_image')>
                    @if($task !== 'convert_image')<option value="">Keep original format</option>@endif
                    @foreach(['jpeg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP', 'bmp' => 'BMP', 'tiff' => 'TIFF'] as $format => $label)
                        <option value="{{ $format }}" @selected(($defaults['format'] ?? null) === $format || ($format === 'jpeg' && ($defaults['format'] ?? null) === 'jpg'))>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if($hasQuality)
            <label>
                Quality (1–100)
                <input name="quality" type="number" min="1" max="100" required
                       value="{{ $defaults['quality'] ?? match ($task) {'compress_image', 'bulk_compress_images' => 75, 'image_to_webp', 'optimize_image_quality' => 85, default => 90} }}">
                <small>Applies to lossy JPG or WebP output.</small>
            </label>
        @endif
        @if($task === 'image_to_webp')
            <label>
                WebP encoding
                <select name="lossless">
                    <option value="0" @selected(empty($defaults['lossless']))>Lossy</option>
                    <option value="1" @selected(!empty($defaults['lossless']))>Lossless</option>
                </select>
            </label>
        @endif
        @if($task === 'optimize_image_quality')
            <label>
                Target size in KB (optional)
                <input name="target_kb" type="number" min="1" max="25600" value="{{ $defaults['target_kb'] ?? '' }}">
                <small>Choose JPG or WebP output to use a size target.</small>
            </label>
        @endif
        @if($task === 'crop_image')
            <label>
                Left offset (px)
                <input name="left" type="number" min="0" max="9999" value="{{ $defaults['left'] ?? 0 }}" required>
            </label>
            <label>
                Top offset (px)
                <input name="top" type="number" min="0" max="9999" value="{{ $defaults['top'] ?? 0 }}" required>
            </label>
        @endif
        @if($hasSize)
            @foreach(['width' => 'Width', 'height' => 'Height'] as $key => $label)
                <label>
                    {{ $label }} (px)
                    <input name="{{ $key }}" type="number" min="1" max="10000" value="{{ $defaults[$key] ?? '' }}" @required($exactSize)>
                </label>
            @endforeach
            @unless($exactSize)
                <p class="tool-option-hint">Enter at least one dimension. Enter both to set a bounding box while preserving the aspect ratio.</p>
            @endunless
        @endif
        @if($task === 'adjust_image_dimensions')
            <label>
                Fit
                <select name="mode">
                    @foreach(['pad' => 'Pad to fit', 'fill' => 'Crop to fill', 'stretch' => 'Stretch to fit'] as $mode => $label)
                        <option value="{{ $mode }}" @selected(($defaults['mode'] ?? 'pad') === $mode)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if(in_array($task, ['png_to_jpg', 'convert_image', 'adjust_image_dimensions'], true))
            <label>
                {{ $task === 'adjust_image_dimensions' ? 'Padding color (optional)' : 'Background color' }}
                <input name="background" type="text" value="{{ $defaults['background'] ?? '' }}" placeholder="{{ $task === 'adjust_image_dimensions' ? '#FFFFFF' : 'White' }}"
                       pattern="#[0-9A-Fa-f]{6}" maxlength="7">
                <small>{{ $task === 'adjust_image_dimensions' ? 'Enter a hex color like #FFFFFF, or leave blank for transparent padding when supported.' : 'Applies to JPG and BMP. Leave blank for white, or enter a hex color like #FFFFFF.' }}</small>
            </label>
        @endif
        @if($task === 'image_to_pdf')
            <label>
                Page scale (DPI)
                <input name="dpi" type="number" min="72" max="300" value="{{ $defaults['dpi'] ?? 150 }}" required>
                <small>Each image becomes a PDF page. Higher DPI gives the same image a smaller printed page.</small>
            </label>
        @endif
        @if($task === 'rotate_image')
            <label>
                Clockwise rotation (degrees)
                <input name="degrees" type="number" min="-360" max="360" step="1" value="{{ $defaults['degrees'] ?? 90 }}" required>
                <small>Use a negative number to rotate counterclockwise.</small>
            </label>
        @endif
        @if($task === 'flip_image')
            <label>
                Flip direction
                <select name="direction">
                    <option value="horizontal" @selected(($defaults['direction'] ?? 'horizontal') === 'horizontal')>Horizontal</option>
                    <option value="vertical" @selected(($defaults['direction'] ?? 'horizontal') === 'vertical')>Vertical</option>
                </select>
            </label>
        @endif
        @if($task === 'image_metadata')
            <label>
                Metadata action
                <select name="action">
                    @foreach(['inspect' => 'Inspect metadata (JSON report)', 'strip' => 'Strip metadata', 'edit' => 'Edit selected EXIF fields'] as $action => $label)
                        <option value="{{ $action }}" @selected(($defaults['action'] ?? 'inspect') === $action)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <fieldset class="metadata-fields" id="metadata-fields" @if(($defaults['action'] ?? 'inspect') !== 'edit') hidden disabled @endif>
                <legend>EXIF fields</legend>
                <p>Enter a new value or select Clear to remove a field. Blank values keep the existing field. Title, artist and copyright require plain ASCII text.</p>
                <div class="tool-options">
                    @foreach(['title' => 'Title', 'artist' => 'Artist', 'copyright' => 'Copyright', 'comment' => 'Comment'] as $name => $label)
                        <div>
                            <label>{{ $label }}<input name="{{ $name }}" type="text" maxlength="500"></label>
                            <label class="metadata-clear"><input name="clear_fields[]" type="checkbox" value="{{ $name }}"> Clear {{ strtolower($label) }}</label>
                        </div>
                    @endforeach
                </div>
            </fieldset>
        @endif
    </div>
@endif

@if($task === 'smart_scan')
    <div class="tool-options">
        <label>
            Text recognition language
            <select name="language">
                @foreach(['eng' => 'English', 'ara' => 'Arabic', 'eng+ara' => 'English and Arabic'] as $code => $label)
                    <option value="{{ $code }}" @selected(($defaults['language'] ?? 'eng') === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Scan style
            <select name="mode">
                @foreach(['color' => 'Color', 'grayscale' => 'Grayscale', 'black_white' => 'Black and white'] as $mode => $label)
                    <option value="{{ $mode }}" @selected(($defaults['mode'] ?? 'color') === $mode)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            Page edges
            <select name="auto_crop">
                <option value="1" @selected($defaults['auto_crop'] ?? true)>Detect and crop automatically</option>
                <option value="0" @selected(!($defaults['auto_crop'] ?? true))>Keep full photo</option>
            </select>
        </label>
    </div>
@endif
