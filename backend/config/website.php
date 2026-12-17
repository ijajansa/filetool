<?php

return [
    'social_networks' => [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'x' => 'X',
    ],
    'defaults' => [
        'name' => 'fileTool',
        'description' => 'Free online tools to convert Word, Excel and PDF files, resize and compress images, format JSON and code, and calculate dates, tax, discounts, loans & interest.',
        'language' => 'en',
        'logo' => null,
        'favicon' => null,
        'home_title' => 'Free Online Tools: PDF, Image, Code & Calculators — fileTool',
        'home_heading' => 'Free online tools for files, code and calculations',
        'home_accent' => 'Convert, edit and calculate with ease.',
        'home_intro' => 'Convert Word, Excel and PowerPoint files; work with PDFs and images; format code; or calculate dates, discounts, taxes, loans and interest. Choose a tool and get started online.',
        'show_search' => true,
        'show_featured' => true,
        'show_categories' => true,
        'header_links' => [
            ['label' => 'Popular tools', 'url' => '/#featured'],
            ['label' => 'Categories', 'url' => '/#categories'],
        ],
        'footer_links' => [
            ['label' => 'Browse tools', 'url' => '/#categories'],
        ],
        'footer_text' => 'Free online tools for documents, PDFs, images, code, and everyday calculations.',
        'contact_intro' => 'Contact us for help with document conversion, PDF and image processing, online calculators, code tools, account access, or the business API.',
        'contact_email' => null,
        'contact_phone' => null,
        'contact_address' => null,
        'social_links' => [],
        'privacy_title' => 'Privacy Policy',
        'privacy_description' => 'How fileTool processes uploads, account information, analytics, and security data.',
        'privacy_published' => false,
        'privacy_body' => <<<'TEXT'
            ## Uploaded files

            We process files to complete the tool you choose. Original and processed files are stored privately. Results are available for a limited time and scheduled cleanup deletes files after the configured retention period. Keep a copy of any result you need.

            ## Accounts and processing history

            You can use guest-enabled tools without an account. When you register, we use your account details to sign you in and provide account features. Processing history is optional and shows job details for jobs you choose to retain in your history.

            ## Analytics, security and advertisements

            We use a pseudonymous browser identifier and broad device and browser categories to count visits. A trusted proxy can provide an approximate country code. fileTool's visitor analytics honor browser privacy signals and do not collect document contents. We may use IP addresses to enforce rate limits and block abuse.

            When advertisements or sponsored placements are enabled, the providers responsible for those placements may have their own privacy notices. Links to third-party sites are subject to those sites' privacy practices.
            TEXT,
        'terms_title' => 'Terms of Use',
        'terms_description' => 'Terms for using fileTool’s online PDF, image, and account features.',
        'terms_published' => false,
        'terms_body' => <<<'TEXT'
            ## Using the tools

            Upload only files that you own or have permission to process. Do not use the service to distribute malicious files, access other users' files, or interfere with normal operation.

            ## Files and results

            Review processed files before relying on them and keep copies of important originals and results. Download links are temporary. Upload, file count and processing limits may vary by tool.

            ## Accounts and business API

            Keep your account credentials and API keys private. Revoke a key if you believe it has been shared. Authorized API access is subject to the limits and billing terms of the assigned plan.

            ## Third-party links

            Affiliate or sponsored links may take you to a third-party service. Transactions on those sites are handled by the third party.
            TEXT,
    ],
];
