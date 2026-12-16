<?php

return [
    'site_url' => env('SEO_SITE_URL'),

    'guides' => [
        'merge_pdf' => [
            'related' => ['split_pdf', 'rotate_pdf', 'compress_pdf'],
            'summary' => 'Combine two or more PDF files into one document.',
            'overview' => 'Use this online PDF merger to bring reports, forms, and other PDF documents together in a single file. Arrange the uploads before processing so the final document follows the order you need. The tool joins PDF pages without converting the source documents into images.',
            'faqs' => [
                ['question' => 'Can I choose the order of the merged PDFs?', 'answer' => 'Yes. Add files in the order you want them to appear, then review the selected-file list before merging.'],
                ['question' => 'How many PDFs do I need to merge?', 'answer' => 'Select at least two PDF files. The upload limits shown on the page apply to each file.'],
            ],
            'steps' => [
                'Select at least two PDFs in the order you want them to appear.',
                'Review the selected files and choose Merge PDF.',
                'Download the combined PDF.',
            ],
            'note' => 'The merged document follows the order shown in the selected files list. Remove and re-add a file to move it to the end.',
        ],
        'split_pdf' => [
            'related' => ['extract_pdf_pages', 'delete_pdf_pages', 'merge_pdf'],
            'summary' => 'Split a PDF into separate pages or selected page ranges.',
            'overview' => 'Create smaller PDFs from a longer document when you need to share or organize only certain sections. Leave the page-range field empty to create one PDF per page, or list ranges to group pages into separate files. The resulting PDFs are packaged in a ZIP download.',
            'faqs' => [
                ['question' => 'How do I split a PDF into individual pages?', 'answer' => 'Upload the PDF and leave Page ranges blank. The tool creates a separate PDF for each page and places the files in a ZIP.'],
                ['question' => 'How do I keep selected page groups together?', 'answer' => 'Enter a range for each output PDF, such as 1-3, 5. Check the page numbering in your source document before submitting.'],
            ],
            'steps' => [
                'Select the PDF you want to split.',
                'Leave the ranges blank for one PDF per page, or enter groups such as 1-3, 5.',
                'Choose Split PDF and download the ZIP containing the new PDFs.',
            ],
        ],
        'delete_pdf_pages' => [
            'related' => ['extract_pdf_pages', 'split_pdf', 'rotate_pdf'],
            'summary' => 'Remove selected pages and save the remaining pages as a PDF.',
            'overview' => 'Remove unwanted pages from a PDF while keeping the remaining pages together in a new document. Page numbers refer to the original PDF and start at 1. This is useful for removing blank pages, duplicates, or sections that should not be included in a copy you share.',
            'faqs' => [
                ['question' => 'Do I enter the pages to keep or the pages to remove?', 'answer' => 'Enter the page numbers you want removed. The tool saves all other pages in their original order.'],
                ['question' => 'Can I delete every page in a PDF?', 'answer' => 'No. At least one page must remain in the resulting document.'],
            ],
            'steps' => [
                'Upload the PDF you want to edit.',
                'Enter the pages to remove, starting at page 1 and separating them with commas.',
                'Choose Delete PDF Pages and download the updated PDF.',
            ],
            'note' => 'Keep at least one page in the resulting document.',
        ],
        'extract_pdf_pages' => [
            'related' => ['split_pdf', 'delete_pdf_pages', 'merge_pdf'],
            'summary' => 'Copy selected pages from a PDF into a new document.',
            'overview' => 'Make a separate PDF containing only the pages you select from a source document. Enter page numbers in the order you want them in the new file, which lets you create a focused extract without changing the original upload.',
            'faqs' => [
                ['question' => 'Can I change the order of extracted pages?', 'answer' => 'Yes. Enter page numbers in the desired output order, for example 3, 1, 5.'],
                ['question' => 'Are page numbers based on zero or one?', 'answer' => 'Page numbering starts at 1, matching the numbering used when you count pages in the PDF viewer.'],
            ],
            'steps' => [
                'Select the source PDF.',
                'Enter page numbers in the order you want them in the new PDF, such as 3, 1, 5.',
                'Choose Extract PDF Pages and download the new PDF.',
            ],
        ],
        'rotate_pdf' => [
            'related' => ['merge_pdf', 'delete_pdf_pages', 'extract_pdf_pages'],
            'summary' => 'Rotate selected PDF pages or the entire document clockwise.',
            'overview' => 'Correct sideways or upside-down pages in a PDF. Choose a 90, 180, or 270 degree clockwise turn, then optionally list page numbers to rotate only selected pages. When the page field is empty, the same rotation is applied throughout the document.',
            'faqs' => [
                ['question' => 'Can I rotate only one page in a PDF?', 'answer' => 'Yes. Enter the page number in the page field. Leave the field empty to rotate every page.'],
                ['question' => 'Which rotation angles are available?', 'answer' => 'Choose 90, 180, or 270 degrees clockwise.'],
            ],
            'steps' => [
                'Upload the PDF that contains the pages you want to turn.',
                'Choose 90°, 180° or 270°. Leave page numbers blank to rotate every page.',
                'Choose Rotate PDF and download the result.',
            ],
        ],
        'pdf_to_images' => [
            'related' => ['image_to_pdf', 'images_to_pdf', 'pdf_to_word', 'extract_pdf_pages'],
            'summary' => 'Convert each PDF page to a JPG or PNG image.',
            'overview' => 'Turn PDF pages into image files for presentations, previews, or workflows that accept pictures instead of documents. Choose JPG for compact photographic output or PNG when you prefer lossless image encoding. Resolution is controlled in dots per inch (DPI).',
            'faqs' => [
                ['question' => 'Can I convert only selected PDF pages?', 'answer' => 'This tool converts the pages in the uploaded PDF. Use Extract PDF Pages first if you need to create a document with only selected pages.'],
                ['question' => 'What does the DPI setting change?', 'answer' => 'Higher DPI creates images with more pixels and detail, which can also increase output size.'],
            ],
            'steps' => [
                'Select the PDF you want to turn into images.',
                'Choose JPG or PNG and select a resolution from 72 to 600 DPI.',
                'Choose PDF to Images and download the ZIP containing one image per page.',
            ],
            'note' => 'Higher DPI produces larger images with more detail.',
        ],
        'images_to_pdf' => [
            'related' => ['pdf_to_images', 'merge_pdf', 'compress_pdf'],
            'summary' => 'Combine JPG or PNG images into one PDF.',
            'overview' => 'Create a PDF from a set of JPG, JPEG, or PNG images, with each image placed on its own page. Arrange the selected images before processing to control the page sequence. This can help assemble scanned paperwork, receipts, or photo records into one document.',
            'faqs' => [
                ['question' => 'Will the image order be preserved in the PDF?', 'answer' => 'Yes. The PDF pages follow the order shown in the selected-file list.'],
                ['question' => 'Does each image become a separate page?', 'answer' => 'Yes. Each uploaded image is placed on its own PDF page.'],
            ],
            'steps' => [
                'Select JPG, JPEG or PNG images in the order you want them to appear.',
                'Check the selected files and choose Images to PDF.',
                'Download the PDF, with one page per image.',
            ],
        ],
        'pdf_to_word' => [
            'related' => ['word_to_pdf', 'pdf_to_images', 'extract_pdf_pages'],
            'summary' => 'Extract selectable PDF text into an editable Word document.',
            'overview' => 'Convert selectable text from a PDF into a DOCX document that you can continue editing in a word processor. The conversion focuses on text content and may not reproduce complex page layouts, columns, or graphics exactly. Scanned pages need OCR before their text can be selected.',
            'faqs' => [
                ['question' => 'Will the converted Word file look exactly like the PDF?', 'answer' => 'Not always. Text is extracted into an editable document, and complex formatting or page layouts may change.'],
                ['question' => 'Can this tool read text from a scanned PDF?', 'answer' => 'The PDF must contain selectable text. Run OCR on scanned pages first, or use Smart Scan to create a searchable PDF from page photos.'],
            ],
            'steps' => [
                'Select a PDF that contains selectable text.',
                'Choose PDF to Word to convert the text.',
                'Download the DOCX and open it in Word or another document editor.',
            ],
            'note' => 'The converter extracts text. Scanned pages require OCR, and the result may differ from the original page layout.',
        ],
        'word_to_pdf' => [
            'related' => ['pdf_to_word', 'merge_pdf', 'compress_pdf'],
            'summary' => 'Convert a DOC or DOCX document to PDF.',
            'overview' => 'Turn a Microsoft Word DOC or DOCX document into a PDF for sharing or consistent viewing. Review the downloaded PDF before sending it, especially if the source uses custom fonts, page breaks, or complex tables.',
            'faqs' => [
                ['question' => 'Which Word formats can I convert?', 'answer' => 'Upload a DOC or DOCX file. The converted result is delivered as a PDF.'],
                ['question' => 'Should I review the PDF after conversion?', 'answer' => 'Yes. Check page breaks, fonts, tables, and other layout details in the converted file before sharing it.'],
            ],
            'steps' => [
                'Select a DOC or DOCX file.',
                'Choose Word to PDF.',
                'Download and review the converted PDF.',
            ],
        ],
        'compress_pdf' => [
            'related' => ['split_pdf', 'delete_pdf_pages', 'merge_pdf'],
            'summary' => 'Compress a PDF with a quality preset for screen viewing or print.',
            'overview' => 'Reduce PDF file size with a preset that balances compact storage and visual quality. Screen is intended for smaller files, Balanced suits general sharing, and the print-focused presets retain more detail. The amount of reduction depends on the images and content already inside the source PDF.',
            'faqs' => [
                ['question' => 'Which compression preset should I choose?', 'answer' => 'Choose Screen for a smaller file, Balanced for everyday sharing, or a print preset when output detail matters more.'],
                ['question' => 'Will compression always make my PDF smaller?', 'answer' => 'No. Some PDFs are already optimized or contain little compressible content, so the resulting size may not decrease.'],
            ],
            'steps' => [
                'Select the PDF you want to make smaller.',
                'Choose a compression preset, such as Smallest file or Balanced.',
                'Choose Compress PDF and download the result.',
            ],
            'note' => 'The output depends on how the source PDF was created. If compression cannot make it smaller, fileTool returns the original file.',
        ],
        'protect_pdf' => [
            'related' => ['unlock_pdf', 'add_watermark', 'compress_pdf'],
            'summary' => 'Add a password that readers need to open a PDF.',
            'overview' => 'Create a password-protected copy of a PDF for situations where readers should enter a password before opening it. Keep the password somewhere safe and share it through an appropriate channel. This tool creates a protected copy and does not replace a broader document-access policy.',
            'faqs' => [
                ['question' => 'What password can I use?', 'answer' => 'Enter a password with at least four characters. A longer, unique password is harder to guess.'],
                ['question' => 'Does the tool overwrite my original PDF?', 'answer' => 'No. It creates a separate protected result for download.'],
            ],
            'steps' => [
                'Upload the PDF you want to protect.',
                'Enter a password with at least four characters.',
                'Choose Protect PDF and download the password-protected copy.',
            ],
        ],
        'unlock_pdf' => [
            'related' => ['protect_pdf', 'rotate_pdf', 'split_pdf'],
            'summary' => 'Remove password protection from a PDF when you know its current password.',
            'overview' => 'Create an unlocked copy of a PDF when you have the current password and authorization to access the document. The password is needed to process the protected file; the original upload remains a separate file until scheduled cleanup.',
            'faqs' => [
                ['question' => 'Do I need the PDF password to unlock the file?', 'answer' => 'Yes. Enter the current password for the PDF. The tool cannot recover a forgotten password.'],
                ['question' => 'Can I unlock a PDF without permission?', 'answer' => 'Only process documents you own or are authorized to modify.'],
            ],
            'steps' => [
                'Select the protected PDF.',
                'Enter the current PDF password.',
                'Choose Unlock PDF and download the unlocked copy.',
            ],
        ],
        'add_watermark' => [
            'related' => ['protect_pdf', 'rotate_pdf', 'compress_pdf'],
            'summary' => 'Apply a text watermark with a custom position, opacity and angle to a PDF.',
            'overview' => 'Place text across a PDF to label drafts, identify copies, or mark pages for review. Choose the position, opacity, and angle before processing. Check the result to make sure the watermark remains readable without obscuring important page content.',
            'faqs' => [
                ['question' => 'Can I change how visible the watermark is?', 'answer' => 'Yes. Set the opacity and rotation, then choose a top, center, or bottom position.'],
                ['question' => 'Will the watermark replace the original PDF?', 'answer' => 'No. The tool produces a separate watermarked PDF for download.'],
            ],
            'steps' => [
                'Select the PDF you want to watermark.',
                'Enter the watermark text and choose a position, opacity and rotation.',
                'Choose Add Watermark and download the updated PDF.',
            ],
        ],
    ],
];
