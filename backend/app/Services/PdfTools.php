<?php

namespace App\Services;

class PdfTools
{
    public const OPERATIONS = [
        'merge_pdf' => [
            'endpoint' => 'merge',
            'multiple' => [2, null],
            'filename' => 'filetool-merged.pdf',
        ],
        'split_pdf' => [
            'endpoint' => 'split',
            'download' => 'download-split',
            'filename' => 'filetool-split.zip',
            'rules' => ['ranges' => ['nullable', 'string', 'max:1000']],
        ],
        'compress_pdf' => [
            'endpoint' => 'compress',
            'filename' => 'filetool-compressed.pdf',
            'query' => ['quality'],
            'rules' => ['quality' => ['sometimes', 'in:screen,ebook,printer,prepress']],
        ],
        'pdf_to_images' => [
            'endpoint' => 'to-images',
            'download' => 'download-images',
            'filename' => 'filetool-images.zip',
            'query' => ['image_format', 'dpi'],
            'rules' => [
                'image_format' => ['sometimes', 'in:jpg,png'],
                'dpi' => ['sometimes', 'integer', 'between:72,600'],
            ],
        ],
        'images_to_pdf' => [
            'endpoint' => 'images-to-pdf',
            'extensions' => 'jpg,jpeg,png',
            'multiple' => [1, 50],
            'filename' => 'filetool-images.pdf',
        ],
        'rotate_pdf' => [
            'endpoint' => 'rotate',
            'filename' => 'filetool-rotated.pdf',
            'query' => ['rotation'],
            'rules' => [
                'rotation' => ['sometimes', 'integer', 'in:90,180,270'],
                'pages' => ['nullable', 'array', 'min:1'],
                'pages.*' => ['required', 'integer', 'min:1', 'distinct'],
            ],
        ],
        'protect_pdf' => [
            'endpoint' => 'protect',
            'filename' => 'filetool-protected.pdf',
            'rules' => ['password' => ['required', 'string', 'min:4']],
        ],
        'unlock_pdf' => [
            'endpoint' => 'unlock',
            'filename' => 'filetool-unlocked.pdf',
            'rules' => ['password' => ['required', 'string']],
        ],
        'extract_pdf_pages' => [
            'endpoint' => 'extract-pages',
            'download' => 'download-extracted',
            'filename' => 'filetool-extracted-pages.pdf',
            'rules' => [
                'pages' => ['required', 'array', 'min:1'],
                'pages.*' => ['required', 'integer', 'min:1'],
            ],
        ],
        'delete_pdf_pages' => [
            'endpoint' => 'delete-pages',
            'filename' => 'filetool-deleted-pages.pdf',
            'rules' => [
                'pages' => ['required', 'array', 'min:1'],
                'pages.*' => ['required', 'integer', 'min:1', 'distinct'],
            ],
        ],
        'add_watermark' => [
            'endpoint' => 'watermark',
            'filename' => 'filetool-watermarked.pdf',
            'rules' => [
                'watermark_text' => ['required', 'string', 'max:200'],
                'opacity' => ['sometimes', 'numeric', 'between:0,1'],
                'rotation' => ['sometimes', 'integer', 'between:-360,360'],
                'position' => ['sometimes', 'in:top,center,bottom'],
            ],
        ],
        'pdf_to_word' => [
            'endpoint' => 'to-word',
            'download' => 'download-word',
            'filename' => 'filetool-converted.docx',
        ],
        'word_to_pdf' => [
            'endpoint' => 'word-to-pdf',
            'extensions' => 'doc,docx',
            'download' => 'download-word-pdf',
            'filename' => 'filetool-word-converted.pdf',
        ],
    ];
}
