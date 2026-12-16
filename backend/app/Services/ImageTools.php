<?php

namespace App\Services;

class ImageTools
{
    public const EXTENSIONS = 'jpg,jpeg,png,webp,bmp,tif,tiff';

    public const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/bmp' => 'bmp',
        'image/tiff' => 'tiff',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/json' => 'json',
    ];

    private const QUALITY = ['sometimes', 'integer', 'between:1,100'];

    private const FORMAT = ['nullable', 'in:jpeg,jpg,png,webp,bmp,tiff'];

    private const BACKGROUND = ['nullable', 'regex:/^#[a-fA-F0-9]{6}$/'];

    private const DIMENSION = ['required', 'integer', 'between:1,10000'];

    private const RESIZE = [
        'width' => ['nullable', 'required_without:height', 'integer', 'between:1,10000'],
        'height' => ['nullable', 'required_without:width', 'integer', 'between:1,10000'],
    ];

    private const COMPRESSION = ['quality' => self::QUALITY, 'format' => self::FORMAT];

    public const OPERATIONS = [
        'compress_image' => [
            'endpoint' => 'compress',
            'rules' => self::COMPRESSION,
            'defaults' => ['quality', 'format'],
        ],
        'resize_image' => [
            'endpoint' => 'resize',
            'rules' => self::RESIZE,
            'defaults' => ['width', 'height'],
        ],
        'remove_image_background' => [
            'endpoint' => 'remove-background',
            'outputs' => ['image/png'],
        ],
        'crop_image' => [
            'endpoint' => 'crop',
            'rules' => [
                'left' => ['required', 'integer', 'between:0,9999'],
                'top' => ['required', 'integer', 'between:0,9999'],
                'width' => self::DIMENSION,
                'height' => self::DIMENSION,
            ],
            'defaults' => ['left', 'top', 'width', 'height'],
        ],
        'jpg_to_png' => [
            'endpoint' => 'jpg-to-png',
            'extensions' => 'jpg,jpeg',
            'outputs' => ['image/png'],
        ],
        'png_to_jpg' => [
            'endpoint' => 'png-to-jpg',
            'extensions' => 'png',
            'outputs' => ['image/jpeg'],
            'rules' => ['quality' => self::QUALITY, 'background' => self::BACKGROUND],
            'defaults' => ['quality', 'background'],
        ],
        'image_to_webp' => [
            'endpoint' => 'to-webp',
            'outputs' => ['image/webp'],
            'rules' => ['quality' => self::QUALITY, 'lossless' => ['sometimes', 'boolean']],
            'defaults' => ['quality', 'lossless'],
        ],
        'image_to_pdf' => [
            'endpoint' => 'to-pdf',
            'multiple' => [1, 30],
            'outputs' => ['application/pdf'],
            'rules' => ['dpi' => ['sometimes', 'integer', 'between:72,300']],
            'defaults' => ['dpi'],
        ],
        'smart_scan' => [
            'endpoint' => 'smart-scan',
            'extensions' => 'jpg,jpeg,png,webp',
            'multiple' => [1, 12],
            'outputs' => ['application/pdf'],
            'rules' => [
                'language' => ['sometimes', 'in:eng,ara,eng+ara'],
                'mode' => ['sometimes', 'in:color,grayscale,black_white'],
                'auto_crop' => ['sometimes', 'boolean'],
            ],
            'defaults' => ['language', 'mode', 'auto_crop'],
        ],
        'rotate_image' => [
            'endpoint' => 'rotate',
            'rules' => ['degrees' => ['required', 'integer', 'between:-360,360']],
            'defaults' => ['degrees'],
        ],
        'flip_image' => [
            'endpoint' => 'flip',
            'rules' => ['direction' => ['required', 'in:horizontal,vertical']],
            'defaults' => ['direction'],
        ],
        'bulk_compress_images' => [
            'endpoint' => 'bulk-compress',
            'multiple' => [1, 30],
            'outputs' => ['application/zip'],
            'rules' => self::COMPRESSION,
            'defaults' => ['quality', 'format'],
        ],
        'bulk_resize_images' => [
            'endpoint' => 'bulk-resize',
            'multiple' => [1, 30],
            'outputs' => ['application/zip'],
            'rules' => self::RESIZE,
            'defaults' => ['width', 'height'],
        ],
        'image_metadata' => [
            'endpoint' => 'metadata',
            'outputs' => ['application/json', 'image/jpeg', 'image/png', 'image/webp', 'image/bmp', 'image/tiff'],
            'rules' => [
                'action' => ['sometimes', 'in:inspect,strip,edit'],
                'title' => ['nullable', 'string', 'ascii', 'max:500'],
                'artist' => ['nullable', 'string', 'ascii', 'max:500'],
                'copyright' => ['nullable', 'string', 'ascii', 'max:500'],
                'comment' => ['nullable', 'string', 'max:500'],
                'clear_fields' => ['nullable', 'array', 'max:4'],
                'clear_fields.*' => ['in:title,artist,copyright,comment', 'distinct'],
            ],
            'defaults' => ['action'],
        ],
        'convert_image' => [
            'endpoint' => 'convert',
            'rules' => [
                'format' => ['required', 'in:jpeg,jpg,png,webp,bmp,tiff'],
                'quality' => self::QUALITY,
                'background' => self::BACKGROUND,
            ],
            'defaults' => ['format', 'quality', 'background'],
        ],
        'optimize_image_quality' => [
            'endpoint' => 'optimize-quality',
            'rules' => [...self::COMPRESSION, 'target_kb' => ['nullable', 'integer', 'between:1,25600']],
            'defaults' => ['quality', 'format', 'target_kb'],
        ],
        'adjust_image_dimensions' => [
            'endpoint' => 'adjust-dimensions',
            'rules' => [
                'width' => self::DIMENSION,
                'height' => self::DIMENSION,
                'mode' => ['sometimes', 'in:pad,fill,stretch'],
                'background' => self::BACKGROUND,
            ],
            'defaults' => ['width', 'height', 'mode', 'background'],
        ],
    ];

    /** @return list<string> */
    public static function outputTypes(array $operation): array
    {
        return $operation['outputs'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/bmp', 'image/tiff'];
    }
}
