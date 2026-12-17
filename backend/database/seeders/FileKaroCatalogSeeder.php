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
                [
                    'name' => 'Document Converter',
                    'slug' => 'document-converter',
                    'description' => 'Convert Excel, PowerPoint, PDF, HTML, text, CSV and JSON files online.',
                    'seo_title' => 'Free Online Document Converter — fileTool',
                    'seo_description' => 'Convert Excel, PowerPoint, PDF, HTML, text, CSV and JSON files online with fileTool. Fast document conversions with downloadable results.',
                    'icon' => '📂',
                    'sort_order' => 6,
                    'tools' => [
                        ['name' => 'Excel to PDF', 'slug' => 'excel-to-pdf', 'description' => 'Convert Excel spreadsheets to PDF while keeping their printable layout.', 'seo_title' => 'Excel to PDF Converter Online — fileTool', 'seo_description' => 'Convert Excel XLSX and XLS spreadsheets to PDF online. Turn worksheets into easy to share, print ready PDF documents.', 'icon' => '📊', 'task' => 'excel_to_pdf'],
                        ['name' => 'PowerPoint to PDF', 'slug' => 'powerpoint-to-pdf', 'description' => 'Convert PowerPoint presentations into shareable PDF files.', 'seo_title' => 'PowerPoint to PDF Converter Online — fileTool', 'seo_description' => 'Convert PowerPoint PPTX and PPT presentations to PDF online. Share slides in a format that is easy to view and print.', 'icon' => '📽️', 'task' => 'powerpoint_to_pdf'],
                        ['name' => 'PDF to Excel', 'slug' => 'pdf-to-excel', 'description' => 'Extract selectable PDF text into spreadsheet rows.', 'seo_title' => 'PDF to Excel Converter Online — fileTool', 'seo_description' => 'Convert PDF text into an Excel spreadsheet online. Extract selectable text into rows organized by page for easier review.', 'icon' => '📑', 'task' => 'pdf_to_excel'],
                        ['name' => 'PDF to PowerPoint', 'slug' => 'pdf-to-powerpoint', 'description' => 'Convert PDF pages into a PowerPoint presentation.', 'seo_title' => 'PDF to PowerPoint Converter Online — fileTool', 'seo_description' => 'Convert PDF files to PowerPoint PPTX online. Turn PDF pages into presentation slides that you can open and share.', 'icon' => '🖥️', 'task' => 'pdf_to_powerpoint'],
                        ['name' => 'HTML to PDF', 'slug' => 'html-to-pdf', 'description' => 'Convert HTML files and basic page formatting into printable PDF documents.', 'seo_title' => 'HTML to PDF Converter Online — fileTool', 'seo_description' => 'Convert HTML files to PDF online. Create a printable, shareable PDF while scripts and external page resources are excluded.', 'icon' => '🌐', 'task' => 'html_to_pdf'],
                        ['name' => 'PDF to HTML', 'slug' => 'pdf-to-html', 'description' => 'Extract PDF text into a simple HTML document.', 'seo_title' => 'PDF to HTML Converter Online — fileTool', 'seo_description' => 'Convert PDF pages to HTML online and extract selectable text into a simple webpage you can edit or reuse.', 'icon' => '🧾', 'task' => 'pdf_to_html'],
                        ['name' => 'Text to PDF', 'slug' => 'text-to-pdf', 'description' => 'Turn a plain text file into a clean PDF document.', 'seo_title' => 'Text to PDF Converter Online — fileTool', 'seo_description' => 'Convert TXT files to PDF online. Turn plain text into a clean, printable document that is easy to share.', 'icon' => '📝', 'task' => 'text_to_pdf'],
                        ['name' => 'CSV to Excel', 'slug' => 'csv-to-excel', 'description' => 'Convert comma separated CSV data into an Excel workbook.', 'seo_title' => 'CSV to Excel Converter Online — fileTool', 'seo_description' => 'Convert CSV files to Excel XLSX online. Open comma separated data as a spreadsheet workbook for sorting and analysis.', 'icon' => '📈', 'task' => 'csv_to_excel'],
                        ['name' => 'Excel to CSV', 'slug' => 'excel-to-csv', 'description' => 'Export an Excel workbook sheet as a CSV file.', 'seo_title' => 'Excel to CSV Converter Online — fileTool', 'seo_description' => 'Convert Excel XLSX and XLS workbooks to CSV online. Export spreadsheet data in a simple format used by many apps.', 'icon' => '📉', 'task' => 'excel_to_csv'],
                        ['name' => 'JSON to Excel', 'slug' => 'json-to-excel', 'description' => 'Convert JSON records into an Excel spreadsheet.', 'seo_title' => 'JSON to Excel Converter Online — fileTool', 'seo_description' => 'Convert JSON files to Excel XLSX online. Arrange JSON records into spreadsheet columns for browsing and analysis.', 'icon' => '🧩', 'task' => 'json_to_excel'],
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
                        'seo_title' => $toolData['seo_title'] ?? ($toolData['name'].' Online — fileTool'),
                        'seo_description' => $toolData['seo_description'] ?? $toolData['description'],
                        'icon' => $toolData['icon'],
                        'processing_type' => 'python',
                        'python_task' => $toolData['task'],
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'is_featured' => $toolData['featured'] ?? false,
                    ]);
                }
            }
        });
    }
}
