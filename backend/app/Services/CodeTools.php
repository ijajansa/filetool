<?php

namespace App\Services;

class CodeTools
{
    public const OPERATIONS = [
        'json_formatter' => ['endpoint' => 'json_formatter', 'extension' => 'json', 'extensions' => 'json'],
        'json_minifier' => ['endpoint' => 'json_minifier', 'extension' => 'json', 'extensions' => 'json'],
        'xml_formatter' => ['endpoint' => 'xml_formatter', 'extension' => 'xml', 'extensions' => 'xml'],
        'xml_minifier' => ['endpoint' => 'xml_minifier', 'extension' => 'xml', 'extensions' => 'xml'],
        'html_formatter' => ['endpoint' => 'html_formatter', 'extension' => 'html', 'extensions' => 'html'],
        'html_minifier' => ['endpoint' => 'html_minifier', 'extension' => 'html', 'extensions' => 'html'],
        'css_formatter' => ['endpoint' => 'css_formatter', 'extension' => 'css', 'extensions' => 'css'],
        'css_minifier' => ['endpoint' => 'css_minifier', 'extension' => 'css', 'extensions' => 'css'],
        'javascript_formatter' => ['endpoint' => 'javascript_formatter', 'extension' => 'js', 'extensions' => 'js'],
        'javascript_minifier' => ['endpoint' => 'javascript_minifier', 'extension' => 'js', 'extensions' => 'js'],
        'php_formatter' => ['endpoint' => null, 'extension' => 'php', 'extensions' => 'php'],
        'htaccess_generator' => ['endpoint' => null, 'extension' => 'htaccess', 'extensions' => 'htaccess'],
        'robots_txt_generator' => ['endpoint' => null, 'extension' => 'txt', 'extensions' => 'txt'],
        'sitemap_xml_generator' => ['endpoint' => null, 'extension' => 'xml', 'extensions' => 'xml'],
        'image_to_base64' => ['endpoint' => null, 'extension' => 'txt', 'extensions' => 'txt'],
        'base64_to_image' => ['endpoint' => null, 'extension' => 'txt', 'extensions' => 'txt'],
        'curl_to_php_python_javascript' => ['endpoint' => null, 'extension' => 'txt', 'extensions' => 'txt'],
        'laravel_migration_generator' => ['endpoint' => null, 'extension' => 'php', 'extensions' => 'php'],
        'laravel_model_generator' => ['endpoint' => null, 'extension' => 'php', 'extensions' => 'php'],
        'laravel_seeder_generator' => ['endpoint' => null, 'extension' => 'php', 'extensions' => 'php'],
        'laravel_validation_generator' => ['endpoint' => null, 'extension' => 'php', 'extensions' => 'php'],
    ];
}
