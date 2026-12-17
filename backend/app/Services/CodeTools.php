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
    ];
}
