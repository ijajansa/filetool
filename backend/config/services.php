<?php

return [
    'analytics_country_header' => env('FILETOOL_COUNTRY_HEADER'),

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'filetool_python' => [
        'base_url' => env('PYTHON_SERVICE_URL', 'http://127.0.0.1:8001'),
        'internal_token' => env('FILETOOL_INTERNAL_TOKEN'),
        'malware_scanner' => env('FILETOOL_CLAMSCAN_PATH'),
        'retention_hours' => max(1, min(720, (int) env('FILETOOL_RETENTION_HOURS', 24))),
        'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('FILETOOL_TRUSTED_PROXIES', ''))))),
    ],
];
