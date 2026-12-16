<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tool;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\ImageCatalogSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CatalogSeoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_every_catalog_page_has_unique_metadata_and_one_main_heading(): void
    {
        config(['seo.site_url' => 'https://pdf.example.test']);
        $this->seed([FileKaroCatalogSeeder::class, ImageCatalogSeeder::class]);

        $pages = ['/' => 'PDF and image tools,', '/tools' => 'All PDF and image tools', '/about' => 'About us'];
        foreach (Category::pluck('name', 'slug') as $slug => $name) {
            $pages["/category/{$slug}"] = $name;
        }
        $this->get('/tool/images-to-pdf')->assertRedirect('/tool/image-to-pdf')->assertStatus(301);
        foreach (Tool::where('slug', '!=', 'images-to-pdf')->pluck('name', 'slug') as $slug => $name) {
            $pages["/tool/{$slug}"] = $name;
        }

        $titles = [];
        $descriptions = [];
        foreach ($pages as $path => $heading) {
            $response = $this->get($path.'?utm_source=check')->assertOk();
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $html = new DOMXPath($document);
            $canonical = 'https://pdf.example.test'.$path;

            $this->assertSame($canonical, $html->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame($canonical, $html->evaluate('string(//meta[@property="og:url"]/@content)'));
            $this->assertSame(1.0, $html->evaluate('count(//main//h1)'));
            $this->assertStringContainsString($heading, $html->evaluate('string(//main//h1)'));
            $description = $html->evaluate('string(//meta[@name="description"]/@content)');
            $this->assertNotEmpty($description);
            $this->assertSame($description, $html->evaluate('string(//meta[@name="twitter:description"]/@content)'));
            $this->assertSame(
                $html->evaluate('string(//title)'),
                $html->evaluate('string(//meta[@name="twitter:title"]/@content)'),
            );
            $descriptions[] = $description;
            $titles[] = $html->evaluate('string(//title)');

            $schema = json_decode($html->evaluate('string(//script[@type="application/ld+json"])'), true, flags: JSON_THROW_ON_ERROR);
            if ($path === '/') {
                $this->assertSame('WebSite', $schema['@type']);
            } else {
                if ($path === '/tools') {
                    [$schema, $collection] = $schema['@graph'];
                    $this->assertSame('CollectionPage', $collection['@type']);
                    $this->assertSame('ItemList', $collection['mainEntity']['@type']);
                    $cards = $html->evaluate('count(//main//a[contains(concat(" ", normalize-space(@class), " "), " tool-card ")])');
                    $this->assertSame((int) $cards, $collection['mainEntity']['numberOfItems']);
                    $this->assertSame($canonical, $collection['url']);
                }
                $this->assertSame('BreadcrumbList', $schema['@type']);
                $this->assertSame($canonical, end($schema['itemListElement'])['item']);
                $this->assertSame($heading, $html->evaluate('string(//nav[@aria-label="Breadcrumb"]//*[@aria-current="page"])'));
            }

            if (str_starts_with($path, '/tool/')) {
                $this->assertSame(3.0, $html->evaluate('count(//section[@aria-labelledby="tool-guide-heading"]/ol/li)'));
            }
        }

        $this->assertCount(count($pages), array_unique($titles));
        $this->assertCount(count($pages), array_unique($descriptions));
    }

    public function test_sitemap_includes_only_published_pages_and_robots_advertises_it(): void
    {
        config(['seo.site_url' => 'https://pdf.example.test']);
        $this->seed([FileKaroCatalogSeeder::class, ImageCatalogSeeder::class]);

        Category::where('slug', 'secure-pdf')->update(['is_active' => false]);
        Tool::where('slug', 'split-pdf')->update(['is_active' => false]);
        Category::where('slug', 'organize-pdf')->firstOrFail()->tools()
            ->create(['name' => 'Preview tool', 'slug' => 'preview-tool', 'is_active' => true]);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()));
        $urls = array_map(fn ($node) => $node->textContent, iterator_to_array($document->getElementsByTagName('loc')));

        $this->assertContains('https://pdf.example.test/', $urls);
        $this->assertContains('https://pdf.example.test/tools', $urls);
        $this->assertContains('https://pdf.example.test/about', $urls);
        $this->assertContains('https://pdf.example.test/category/organize-pdf', $urls);
        $this->assertContains('https://pdf.example.test/tool/merge-pdf', $urls);
        $this->assertContains('https://pdf.example.test/category/convert-images', $urls);
        $this->assertContains('https://pdf.example.test/tool/image-to-pdf', $urls);
        $this->assertNotContains('https://pdf.example.test/tool/images-to-pdf', $urls);
        $this->assertNotContains('https://pdf.example.test/tool/split-pdf', $urls);
        $this->assertNotContains('https://pdf.example.test/tool/protect-pdf', $urls);
        $this->assertNotContains('https://pdf.example.test/tool/preview-tool', $urls);
        $this->assertNotContains('https://pdf.example.test/category/secure-pdf', $urls);

        $this->get('/robots.txt')->assertOk()->assertSeeText('Sitemap: https://pdf.example.test/sitemap.xml');
        $this->get('/search?q=merge')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/tool/preview-tool')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
        $this->get('/tool/protect-pdf')->assertNotFound();
    }

    public function test_all_tools_lists_only_published_tools_and_links_to_their_categories(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, ImageCatalogSeeder::class]);
        Category::where('slug', 'secure-pdf')->update(['is_active' => false]);
        Tool::where('slug', 'split-pdf')->update(['is_active' => false]);
        Tool::where('slug', 'compress-image')->update(['is_private' => true]);
        Category::where('slug', 'organize-pdf')->firstOrFail()->tools()
            ->create(['name' => 'Preview tool', 'slug' => 'preview-tool', 'is_active' => true]);

        $response = $this->get('/tools')->assertOk()
            ->assertSee('id="site-menu-button" aria-controls="site-navigation"', false)
            ->assertSee('href="'.route('category.show', ['slug' => 'organize-pdf']).'"', false)
            ->assertSee('href="'.route('tool.show', ['slug' => 'merge-pdf']).'"', false)
            ->assertSee('href="'.route('tool.show', ['slug' => 'smart-scan']).'"', false)
            ->assertDontSee('/tool/split-pdf')
            ->assertDontSee('/tool/protect-pdf')
            ->assertDontSee('/tool/compress-image')
            ->assertDontSee('/tool/preview-tool')
            ->assertDontSee('/tool/images-to-pdf');

        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $navigation = new DOMXPath($document);
        $this->assertSame(route('tools.index'), $navigation->evaluate('string(//nav[@id="site-navigation"]/a[@aria-current="page"]/@href)'));
    }

    public function test_missing_descriptions_use_page_specific_fallbacks(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        Category::where('slug', 'secure-pdf')->update(['description' => null]);
        Tool::where('slug', 'pdf-to-images')->update(['description' => '']);

        $this->get('/category/secure-pdf')->assertOk()->assertSeeText('Explore Secure PDF tools on fileTool, including Protect PDF and Unlock PDF.');
        $this->get('/tool/pdf-to-images')->assertOk()->assertSeeText('Convert each PDF page to a JPG or PNG image.');
    }

    public function test_related_tool_links_include_only_available_operations(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        Tool::where('slug', 'split-pdf')->update(['is_active' => false]);
        Category::where('slug', 'optimize-pdf')->update(['is_active' => false]);

        $this->get('/tool/merge-pdf')->assertOk()
            ->assertSeeText('Related PDF tools')
            ->assertSee('href="'.route('tool.show', ['slug' => 'rotate-pdf']).'"', false)
            ->assertDontSee('href="'.route('tool.show', ['slug' => 'split-pdf']).'"', false)
            ->assertDontSee('href="'.route('tool.show', ['slug' => 'compress-pdf']).'"', false);
    }
}
