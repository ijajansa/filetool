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
        'excel_to_pdf' => [
            'related' => ['excel_to_csv', 'csv_to_excel', 'pdf_to_excel', 'word_to_pdf'],
            'summary' => 'Convert an Excel XLS or XLSX spreadsheet into a PDF online.',
            'overview' => 'Convert an Excel workbook to PDF when you need a format that is easy to share, print, and view without a spreadsheet editor. The conversion uses the workbook’s printable layout, so page breaks, scaling, print areas, and page orientation affect the result. Review every page before sharing, especially for wide worksheets or workbooks with multiple sheets.',
            'faqs' => [
                ['question' => 'Can I convert both XLS and XLSX files to PDF?', 'answer' => 'Yes. The converter accepts Excel workbooks in XLS and XLSX formats and creates a PDF copy.'],
                ['question' => 'Why does my spreadsheet appear on several PDF pages?', 'answer' => 'The PDF follows the workbook’s print layout. Adjust print areas, scaling, orientation, and page breaks in your spreadsheet editor when you need a different pagination.'],
                ['question' => 'Will the PDF preserve formulas?', 'answer' => 'A PDF shows the displayed worksheet content; it is not an editable spreadsheet and does not preserve working formulas. Keep the original workbook for spreadsheet editing.'],
            ],
            'steps' => [
                'Select an XLS or XLSX workbook to upload.',
                'Choose Excel to PDF to convert the workbook using its printable page layout.',
                'Download the PDF and check page breaks, sheet coverage, and readability.',
            ],
            'note' => 'Check the PDF before printing or sharing. Spreadsheet print settings determine how rows and columns fit on each page.',
        ],
        'powerpoint_to_pdf' => [
            'related' => ['pdf_to_powerpoint', 'word_to_pdf', 'excel_to_pdf', 'pdf_to_images'],
            'summary' => 'Convert a PowerPoint PPT or PPTX presentation to PDF online.',
            'overview' => 'Create a PDF copy of a PowerPoint presentation for sharing, printing, or viewing on devices without presentation software. The PDF presents slides as pages, while animations and slide transitions are not interactive. Themes, fonts, media, and slide dimensions can affect the exported appearance, so review the downloaded pages before distributing them.',
            'faqs' => [
                ['question' => 'Which PowerPoint formats can I convert?', 'answer' => 'Upload a PPT or PPTX presentation. The converter returns a PDF file.'],
                ['question' => 'Are animations and transitions kept in the PDF?', 'answer' => 'No. A PDF is a static version of the presentation and does not play slide animations or transitions.'],
                ['question' => 'Why do some slides look different after conversion?', 'answer' => 'Fonts, themes, media, and slide dimensions can affect rendering. Review the PDF and adjust the source presentation if a slide needs correction.'],
            ],
            'steps' => [
                'Select the PPT or PPTX presentation you want to share.',
                'Choose PowerPoint to PDF to create a static PDF copy of its slides.',
                'Download and review the PDF, including slide layouts and fonts.',
            ],
            'note' => 'Animations and transitions do not carry over to a static PDF.',
        ],
        'pdf_to_excel' => [
            'related' => ['excel_to_pdf', 'excel_to_csv', 'pdf_to_word', 'pdf_to_html'],
            'summary' => 'Extract selectable PDF text into an Excel spreadsheet online.',
            'overview' => 'Turn selectable text in a PDF into an XLSX workbook with extracted text arranged in rows and labeled by page. This is useful for reviewing or sorting text, but it does not reconstruct the original PDF’s table structure or recover text from scanned images. Run OCR first when the PDF contains page images instead of selectable text.',
            'faqs' => [
                ['question' => 'Does PDF to Excel preserve the original table layout?', 'answer' => 'No. The converter extracts selectable text into spreadsheet rows organized by page; it does not rebuild the original table columns or visual layout.'],
                ['question' => 'Can I convert a scanned PDF to Excel?', 'answer' => 'The PDF needs selectable text. Use OCR on scanned pages first, then convert the searchable PDF.'],
                ['question' => 'What does the Excel file contain?', 'answer' => 'The XLSX output contains extracted text rows with a page number, making the text easier to review and sort in a spreadsheet.'],
            ],
            'steps' => [
                'Select a PDF that contains selectable text.',
                'Choose PDF to Excel to extract text into rows organized by page.',
                'Download the XLSX workbook and review the extracted content.',
            ],
            'note' => 'Scanned pages require OCR first. The spreadsheet contains extracted text, not a recreated PDF table layout.',
        ],
        'pdf_to_powerpoint' => [
            'related' => ['powerpoint_to_pdf', 'pdf_to_images', 'pdf_to_word', 'pdf_to_excel'],
            'summary' => 'Convert a PDF into a PowerPoint PPTX presentation online.',
            'overview' => 'Create a PPTX presentation from a PDF when you need to open or share its pages in presentation software. PDF pages are converted into slides, but this does not guarantee that the original text, graphics, and layout become individually editable PowerPoint elements. Review the slides after conversion before presenting or editing them.',
            'faqs' => [
                ['question' => 'Does PDF to PowerPoint make every item editable?', 'answer' => 'Not necessarily. The converter turns PDF pages into presentation slides, but page content may not become separate editable text and graphic elements.'],
                ['question' => 'Can I convert a multi-page PDF?', 'answer' => 'Yes. The converter creates presentation slides from the pages in the uploaded PDF.'],
                ['question' => 'Can I convert the presentation back to PDF?', 'answer' => 'Yes. Use PowerPoint to PDF to create a static PDF copy of a PPT or PPTX presentation.'],
            ],
            'steps' => [
                'Select the PDF you want to use as a presentation.',
                'Choose PDF to PowerPoint to create a PPTX file from its pages.',
                'Download the presentation and check the slide layouts in your editor.',
            ],
            'note' => 'Review text and graphics in the PPTX; conversion does not guarantee fully editable slide elements.',
        ],
        'html_to_pdf' => [
            'related' => ['pdf_to_html', 'text_to_pdf', 'word_to_pdf', 'pdf_to_images'],
            'summary' => 'Convert an HTML file into a printable PDF document online.',
            'overview' => 'Convert a local HTML file into a PDF for printing, archiving, or sharing a static copy. The converter keeps supported basic HTML formatting while excluding scripts and external page resources. This means the result is based on the uploaded file and may not match a live website that depends on remote styles, images, or interactive content.',
            'faqs' => [
                ['question' => 'Can I convert a live website URL?', 'answer' => 'This tool converts an uploaded HTML or HTM file, rather than fetching a live website from a URL.'],
                ['question' => 'Will scripts and remote images appear in the PDF?', 'answer' => 'Scripts and external page resources are excluded. Include any content you need directly in the HTML file and review the PDF result.'],
                ['question' => 'Which HTML file extensions are accepted?', 'answer' => 'Upload an HTML or HTM file to create a PDF document.'],
            ],
            'steps' => [
                'Select an HTML or HTM file from your device.',
                'Choose HTML to PDF to create a printable document from supported page formatting.',
                'Download the PDF and review its text and layout.',
            ],
            'note' => 'The converter processes the uploaded HTML file. Scripts and external resources are not included.',
        ],
        'pdf_to_html' => [
            'related' => ['html_to_pdf', 'pdf_to_word', 'pdf_to_excel', 'pdf_to_images'],
            'summary' => 'Extract selectable PDF text into a simple HTML file online.',
            'overview' => 'Convert the selectable text from each PDF page into a simple HTML document. The output is useful when you need a basic text version for editing or reuse, but it does not reproduce the original page design, images, or complex formatting. Scanned pages need OCR before their text can be extracted.',
            'faqs' => [
                ['question' => 'Does PDF to HTML preserve the original formatting?', 'answer' => 'No. It creates a simple HTML document containing extracted page text, rather than recreating the full PDF design.'],
                ['question' => 'Can it extract text from scanned pages?', 'answer' => 'The PDF needs selectable text. Apply OCR to scanned pages first so their text can be selected and extracted.'],
                ['question' => 'How is the extracted content organized?', 'answer' => 'Text is placed into separate sections for each page in the resulting HTML document.'],
            ],
            'steps' => [
                'Select a PDF that contains selectable text.',
                'Choose PDF to HTML to extract page text into a simple webpage document.',
                'Download the HTML file and open it in a browser or editor.',
            ],
            'note' => 'Scanned pages require OCR first. Images and complex page formatting are not recreated.',
        ],
        'text_to_pdf' => [
            'related' => ['html_to_pdf', 'word_to_pdf', 'pdf_to_word', 'merge_pdf'],
            'summary' => 'Convert a plain TXT text file into a PDF document online.',
            'overview' => 'Turn a plain text file into a PDF that is convenient to print or share. The conversion creates a document from the text content; it does not preserve word-processor styling, images, or other rich formatting that a TXT file cannot contain. Review line wrapping and page breaks in the downloaded PDF.',
            'faqs' => [
                ['question' => 'Which file type can I convert to PDF?', 'answer' => 'Upload a plain text TXT file. The converter creates a PDF document from its text.'],
                ['question' => 'Will the PDF include images or rich formatting?', 'answer' => 'No. A TXT file contains plain text, so the output does not include word-processor styling or embedded images.'],
                ['question' => 'Can I edit the text after conversion?', 'answer' => 'The PDF is a document for viewing and sharing. Keep the TXT source if you want to edit the original text.'],
            ],
            'steps' => [
                'Select the TXT file you want to convert.',
                'Choose Text to PDF to create a document from its plain text.',
                'Download the PDF and check line wrapping and page breaks.',
            ],
            'note' => 'The output is based on plain text and does not add rich formatting or images.',
        ],
        'csv_to_excel' => [
            'related' => ['excel_to_csv', 'json_to_excel', 'excel_to_pdf', 'pdf_to_excel'],
            'summary' => 'Convert a CSV file into an Excel XLSX workbook online.',
            'overview' => 'Open comma-separated data as an XLSX workbook for spreadsheet review and editing. CSV stores tabular values as text and does not carry Excel formulas, formatting, charts, or multiple worksheets. Review the imported columns and values in Excel, especially when the source contains dates, leading zeros, or values that spreadsheets may interpret automatically.',
            'faqs' => [
                ['question' => 'Does CSV to Excel preserve formulas and formatting?', 'answer' => 'No. CSV files contain plain tabular values, not workbook formulas, cell styling, charts, or multiple sheets.'],
                ['question' => 'Will dates and leading zeros stay exactly the same?', 'answer' => 'Spreadsheet applications may interpret values such as dates or codes when opening a workbook. Review the converted columns and format them as needed.'],
                ['question' => 'What file does the converter create?', 'answer' => 'The result is an XLSX workbook that you can open in Excel or compatible spreadsheet software.'],
            ],
            'steps' => [
                'Select the CSV file containing the data you want to open in a spreadsheet.',
                'Choose CSV to Excel to create an XLSX workbook.',
                'Download the workbook and review the columns and interpreted values.',
            ],
            'note' => 'CSV does not store workbook formatting, formulas, charts, or multiple sheets.',
        ],
        'excel_to_csv' => [
            'related' => ['csv_to_excel', 'excel_to_pdf', 'json_to_excel', 'pdf_to_excel'],
            'summary' => 'Export an Excel XLS or XLSX workbook as a CSV file online.',
            'overview' => 'Export spreadsheet data to CSV when another application needs a plain-text, comma-separated file. CSV is suited to tabular values, but it does not retain workbook formatting, formulas, charts, or additional worksheets. Review the resulting file and keep the original workbook when you need those spreadsheet features.',
            'faqs' => [
                ['question' => 'Can I convert both XLS and XLSX workbooks?', 'answer' => 'Yes. The converter accepts XLS and XLSX files and returns a CSV file.'],
                ['question' => 'Does CSV keep formulas and cell formatting?', 'answer' => 'No. CSV stores tabular values as text and does not preserve formulas, formatting, charts, or multiple worksheets.'],
                ['question' => 'Should I check the CSV after converting?', 'answer' => 'Yes. Review the exported values and columns in the application that will use the CSV, particularly for dates and leading zeros.'],
            ],
            'steps' => [
                'Select the XLS or XLSX workbook to export.',
                'Choose Excel to CSV to create a comma-separated data file.',
                'Download the CSV and verify its values in the application that will use it.',
            ],
            'note' => 'CSV is a plain data format; keep the original workbook if you need formulas, formatting, or other sheets.',
        ],
        'json_to_excel' => [
            'related' => ['csv_to_excel', 'excel_to_csv', 'pdf_to_excel', 'excel_to_pdf'],
            'summary' => 'Convert JSON records into an Excel XLSX spreadsheet online.',
            'overview' => 'Arrange JSON data in an XLSX workbook for spreadsheet browsing and review. Arrays of objects are organized into columns using their object keys; other JSON values are placed in a value column. Nested objects and arrays are represented as JSON text in a cell, so review the workbook before using it for analysis or import into another system.',
            'faqs' => [
                ['question' => 'What JSON structure works best for spreadsheet columns?', 'answer' => 'A JSON array of objects works well: each object represents a row, and its keys become column headings.'],
                ['question' => 'How are nested JSON values handled?', 'answer' => 'Nested objects and arrays are written as JSON text inside a cell rather than expanded into additional worksheets or columns.'],
                ['question' => 'What is the output format?', 'answer' => 'The converter creates an XLSX workbook that can be opened in Excel and other compatible spreadsheet applications.'],
            ],
            'steps' => [
                'Select a valid JSON file containing the data you want to review.',
                'Choose JSON to Excel to organize records into an XLSX workbook.',
                'Download the workbook and check its column headings and cell values.',
            ],
            'note' => 'For the clearest columns, use a JSON array of objects with consistent keys.',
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
