<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CatalogSeo
{
    public const TITLE_LIMIT = 72;

    public const DESCRIPTION_LIMIT = 160;

    public const OVERRIDE_RULES = [
        'seo_title' => ['nullable', 'string', 'max:'.self::TITLE_LIMIT],
        'seo_description' => ['nullable', 'string', 'max:'.self::DESCRIPTION_LIMIT],
    ];

    public static function category(Category $category, array $toolNames): array
    {
        $name = filled($category->name) ? $category->name : 'Untitled category';
        $intro = trim($category->description ?? '');
        if ($intro === '') {
            $examples = collect($toolNames)->take(3)->join(', ', ' and ');
            $brand = WebsiteSettings::current()['name'];
            $intro = $examples === ''
                ? "Browse the {$name} category on {$brand}."
                : "Explore {$name} tools on {$brand}, including {$examples}.";
        }
        $url = filled($category->slug) ? self::url('category.show', ['slug' => $category->slug]) : null;

        return ['intro' => $intro, 'url' => $url] + self::page(
            $name,
            $intro,
            $category->is_active ? $url : null,
            $url ? [self::homeBreadcrumb(), ['name' => $name, 'url' => $url]] : [],
            ['title' => $category->seo_title, 'description' => $category->seo_description],
        );
    }

    public static function tool(Tool $tool, ?Category $category): array
    {
        $name = filled($tool->name) ? $tool->name : 'Untitled tool';
        $categoryName = $category?->name ?? 'file tools';
        $guide = config('seo.guides')[$tool->python_task]
            ?? config('image_catalog.tools.'.$tool->python_task)
            ?? config('code_catalog.tools.'.$tool->python_task)
            ?? config('developer_catalog.tools.'.$tool->python_task)
            ?? config('calculator_catalog.tools.'.$tool->python_task);
        $intro = trim($tool->description ?? '');
        if ($intro === '') {
            $brand = WebsiteSettings::current()['name'];
            $intro = $guide['summary'] ?? "Explore {$name} in the {$categoryName} category on {$brand}.";
        }
        $url = filled($tool->slug) ? self::url('tool.show', ['slug' => $tool->slug]) : null;
        $indexable = ! $tool->is_private && $tool->is_active && $category?->is_active
            && (isset(ProcessingTools::OPERATIONS[$tool->python_task]) || isset(CodeTools::OPERATIONS[$tool->python_task]) || $tool->processing_type === 'calculator');
        $canonical = $indexable ? $url : null;
        if ($indexable && $tool->slug === 'images-to-pdf' && $tool->python_task === 'images_to_pdf' && ($replacement = Tool::imagePdfReplacement())) {
            $canonical = $replacement->is_active && $replacement->category?->is_active && ! $replacement->is_private
                ? self::url('tool.show', ['slug' => $replacement->slug]) : null;
        }
        $breadcrumbs = [];
        if ($category && $url) {
            $breadcrumbs = [
                self::homeBreadcrumb(),
                ['name' => $category->name, 'url' => self::url('category.show', ['slug' => $category->slug])],
                ['name' => $name, 'url' => $url],
            ];
        }

        return ['intro' => $intro, 'url' => $url, 'guide' => $guide] + self::page(
            $name.' Online',
            $intro,
            $canonical,
            $breadcrumbs,
            ['title' => $tool->seo_title, 'description' => $tool->seo_description],
        );
    }

    /** @param Collection<int, Tool> $tools */
    public static function directory(Collection $tools): array
    {
        $heading = 'All document, image, code, and calculator tools';
        $intro = 'Browse online tools to convert documents, format and minify code, calculate dates, percentages, tax, loans, and interest, or merge PDFs and edit images.';
        $url = self::url('tools.index');
        $seo = self::page('All Document, Image, Code and Calculator Tools Online', $intro, $url, [
            self::homeBreadcrumb(),
            ['name' => $heading, 'url' => $url],
        ]);

        $breadcrumbs = $seo['schema'];
        unset($breadcrumbs['@context']);
        $seo['schema'] = [
            '@context' => 'https://schema.org',
            '@graph' => [
                $breadcrumbs,
                [
                    '@type' => 'CollectionPage',
                    'name' => $heading,
                    'description' => $seo['description'],
                    'url' => $url,
                    'inLanguage' => WebsiteSettings::current()['language'],
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'numberOfItems' => $tools->count(),
                        'itemListElement' => $tools->map(fn (Tool $tool, int $index): array => [
                            '@type' => 'ListItem',
                            'position' => $index + 1,
                            'item' => [
                                '@type' => 'WebPage',
                                'name' => $tool->name,
                                'url' => self::url('tool.show', ['slug' => $tool->slug]),
                            ],
                        ])->all(),
                    ],
                ],
            ],
        ];

        return ['heading' => $heading, 'intro' => $intro] + $seo;
    }

    public static function about(): array
    {
        $brand = WebsiteSettings::current()['name'];
        $url = self::url('website.about');
        $intro = "{$brand} brings document, PDF, image, and code tools into one place. Convert common file formats, format and minify source code, edit documents, prepare photos, and turn page scans into searchable PDFs.";

        return ['intro' => $intro] + self::page('About Us', $intro, $url, [
            self::homeBreadcrumb(),
            ['name' => 'About us', 'url' => $url],
        ]);
    }

    public static function url(string $route, array $parameters = []): string
    {
        return self::publicUrl(route($route, $parameters, false));
    }

    /**
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @param  array{title?: ?string, description?: ?string}  $overrides
     */
    public static function page(
        string $title,
        string $description,
        ?string $canonical = null,
        array $breadcrumbs = [],
        array $overrides = [],
    ): array {
        $website = WebsiteSettings::current();
        $schema = null;

        if ($breadcrumbs !== [] && $canonical !== null) {
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_map(
                    fn (array $crumb, int $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $crumb['name'],
                        'item' => $crumb['url'],
                    ],
                    $breadcrumbs,
                    array_keys($breadcrumbs),
                ),
            ];
        } elseif ($canonical === self::url('home')) {
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $website['name'],
                'inLanguage' => $website['language'],
                'url' => $canonical,
            ];
        }

        $customTitle = Str::squish(strip_tags($overrides['title'] ?? ''));
        $customDescription = Str::squish(strip_tags($overrides['description'] ?? ''));

        $suffix = ' — '.$website['name'];
        if (Str::endsWith($customTitle, ' — fileTool')) {
            $customTitle = Str::beforeLast($customTitle, ' — fileTool').$suffix;
        }

        return [
            'title' => $customTitle !== '' ? $customTitle : Str::limit(Str::squish($title), self::TITLE_LIMIT, '…').$suffix,
            'description' => $customDescription !== '' ? $customDescription : Str::limit(
                Str::squish(strip_tags($description)),
                self::DESCRIPTION_LIMIT,
                '…',
                preserveWords: true,
            ),
            'canonical' => $canonical,
            'image' => self::publicUrl('images/filetool-documents.webp'),
            'image_alt' => 'Three colorful folded document icons',
            'breadcrumbs' => $breadcrumbs,
            'schema' => $schema,
        ];
    }

    private static function homeBreadcrumb(): array
    {
        return ['name' => 'Home', 'url' => self::url('home')];
    }

    private static function publicUrl(string $path): string
    {
        $base = config('seo.site_url') ?: (app()->isLocal() ? url('/') : config('app.url'));

        return rtrim($base, '/').'/'.ltrim($path, '/');
    }
}
