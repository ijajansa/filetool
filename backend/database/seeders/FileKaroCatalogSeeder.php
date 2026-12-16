<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FileKaroCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $catalog = [
                [
                    'name' => 'Organize PDF',
                    'slug' => 'organize-pdf',
                    'description' => 'Merge, split, rotate and manage PDF pages.',
                    'icon' => '📚',
                    'sort_order' => 1,
                    'tools' => [
                        ['name' => 'Merge PDF', 'slug' => 'merge-pdf', 'description' => 'Combine multiple PDF files into one document.', 'icon' => '📑', 'task' => 'merge_pdf', 'featured' => true],
                        ['name' => 'Split PDF', 'slug' => 'split-pdf', 'description' => 'Split a PDF into separate files or page ranges.', 'icon' => '✂️', 'task' => 'split_pdf', 'featured' => true],
                        ['name' => 'Delete PDF Pages', 'slug' => 'delete-pdf-pages', 'description' => 'Remove unwanted pages from a PDF.', 'icon' => '🗑️', 'task' => 'delete_pdf_pages', 'featured' => false],
                        ['name' => 'Extract PDF Pages', 'slug' => 'extract-pdf-pages', 'description' => 'Extract selected pages into a new PDF.', 'icon' => '📄', 'task' => 'extract_pdf_pages', 'featured' => false],
                        ['name' => 'Rotate PDF', 'slug' => 'rotate-pdf', 'description' => 'Rotate PDF pages to the correct orientation.', 'icon' => '🔄', 'task' => 'rotate_pdf', 'featured' => false],
                    ],
                ],
                [
                    'name' => 'Convert PDF',
                    'slug' => 'convert-pdf',
                    'description' => 'Convert PDFs and images between popular document formats.',
                    'icon' => '🔁',
                    'sort_order' => 2,
                    'tools' => [
                        ['name' => 'PDF to Images', 'slug' => 'pdf-to-images', 'description' => 'Convert PDF pages into image files.', 'icon' => '🖼️', 'task' => 'pdf_to_images', 'featured' => true],
                        ['name' => 'Images to PDF', 'slug' => 'images-to-pdf', 'description' => 'Create a PDF document from images.', 'icon' => '🌄', 'task' => 'images_to_pdf', 'featured' => false],
                        ['name' => 'PDF to Word', 'slug' => 'pdf-to-word', 'description' => 'Convert PDF documents into editable Word files.', 'icon' => '📝', 'task' => 'pdf_to_word', 'featured' => true],
                        ['name' => 'Word to PDF', 'slug' => 'word-to-pdf', 'description' => 'Convert Word documents into PDF files.', 'icon' => '📃', 'task' => 'word_to_pdf', 'featured' => false],
                    ],
                ],
                [
                    'name' => 'Optimize PDF',
                    'slug' => 'optimize-pdf',
                    'description' => 'Reduce PDF file size for easier storage and sharing.',
                    'icon' => '⚡',
                    'sort_order' => 3,
                    'tools' => [
                        ['name' => 'Compress PDF', 'slug' => 'compress-pdf', 'description' => 'Reduce the size of a PDF while preserving useful quality.', 'icon' => '🗜️', 'task' => 'compress_pdf', 'featured' => true],
                    ],
                ],
                [
                    'name' => 'Secure PDF',
                    'slug' => 'secure-pdf',
                    'description' => 'Protect PDF documents or unlock supported secured files.',
                    'icon' => '🔐',
                    'sort_order' => 4,
                    'tools' => [
                        ['name' => 'Protect PDF', 'slug' => 'protect-pdf', 'description' => 'Add password protection to a PDF document.', 'icon' => '🔒', 'task' => 'protect_pdf', 'featured' => false],
                        ['name' => 'Unlock PDF', 'slug' => 'unlock-pdf', 'description' => 'Remove PDF password protection when you have authorization.', 'icon' => '🔓', 'task' => 'unlock_pdf', 'featured' => false],
                    ],
                ],
                [
                    'name' => 'Edit PDF',
                    'slug' => 'edit-pdf',
                    'description' => 'Add a watermark to help identify or protect PDF documents.',
                    'icon' => '✏️',
                    'sort_order' => 5,
                    'tools' => [
                        ['name' => 'Add Watermark', 'slug' => 'add-watermark', 'description' => 'Add a text watermark to PDF pages.', 'icon' => '💧', 'task' => 'add_watermark', 'featured' => false],
                    ],
                ],
            ];

            foreach ($catalog as $categoryData) {
                $tools = $categoryData['tools'];
                unset($categoryData['tools']);

                $category = Category::firstOrCreate(['slug' => $categoryData['slug']], $categoryData + ['is_active' => true]);

                foreach ($tools as $index => $toolData) {
                    Tool::firstOrCreate(['slug' => $toolData['slug']], [
                        'category_id' => $category->id,
                        'name' => $toolData['name'],
                        'description' => $toolData['description'],
                        'icon' => $toolData['icon'],
                        'processing_type' => 'python',
                        'python_task' => $toolData['task'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'is_featured' => $toolData['featured'],
                    ]);
                }
            }
        });
    }
}
