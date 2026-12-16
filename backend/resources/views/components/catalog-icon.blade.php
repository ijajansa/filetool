@props(['item'])

@php
    $symbols = [
        'edit-images' => 'edit_note',
        'convert-images' => 'swap_horiz',
        'optimize-images' => 'compress',
        'compress_image' => 'compress',
        'resize_image' => 'image',
        'remove_image_background' => 'image',
        'crop_image' => 'content_cut',
        'jpg_to_png' => 'swap_horiz',
        'png_to_jpg' => 'swap_horiz',
        'image_to_webp' => 'image',
        'smart_scan' => 'description',
        'image_to_pdf' => 'photo_library',
        'rotate_image' => 'rotate_right',
        'flip_image' => 'swap_horiz',
        'bulk_compress_images' => 'compress',
        'bulk_resize_images' => 'photo_library',
        'image_metadata' => 'edit_note',
        'convert_image' => 'swap_horiz',
        'optimize_image_quality' => 'compress',
        'adjust_image_dimensions' => 'image',
        'organize-pdf' => 'folder_open',
        'convert-pdf' => 'swap_horiz',
        'optimize-pdf' => 'compress',
        'secure-pdf' => 'lock',
        'edit-pdf' => 'edit_note',
        'merge_pdf' => 'call_merge',
        'split_pdf' => 'content_cut',
        'delete_pdf_pages' => 'delete',
        'extract_pdf_pages' => 'description',
        'rotate_pdf' => 'rotate_right',
        'pdf_to_images' => 'image',
        'images_to_pdf' => 'photo_library',
        'pdf_to_word' => 'description',
        'word_to_pdf' => 'description',
        'compress_pdf' => 'compress',
        'protect_pdf' => 'lock',
        'unlock_pdf' => 'lock_open',
        'add_watermark' => 'edit_note',
    ];
    $symbol = $symbols[$item->python_task ?? $item->slug] ?? null;
@endphp

<span {{ $attributes->class(['catalog-icon']) }} aria-hidden="true">
    @if($symbol)
        <x-ui-icon :name="$symbol" />
    @else
        {{ $item->icon ?: '📄' }}
    @endif
</span>
