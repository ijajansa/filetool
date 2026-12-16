<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WebsiteSettings;
use Database\Seeders\ImageCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_default_website_data_is_populated_and_document_drafts_are_private(): void
    {
        $this->assertDatabaseHas('website_settings', ['id' => 1]);
        $this->get('/')->assertOk()
            ->assertSee('<title>Free Online PDF and Image Tools — fileTool</title>', false)
            ->assertSee('id="home-heading">PDF and image tools,', false)
            ->assertSeeText('Free online tools for PDFs and images.');
        $this->get('/privacy-policy')->assertNotFound();
        $this->get('/terms')->assertNotFound();
        $this->get('/contact')->assertOk()
            ->assertSeeText('Support contact details are currently unavailable.')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('mailto:', false);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/privacy-policy')->assertDontSee('/contact');

        $this->signInAs('Super Admin');
        $this->get(route('admin.website.index'))->assertOk()->assertSeeText('Website Settings')
            ->assertSeeText('We process files to complete the tool you choose.')
            ->assertSeeText('Upload only files that you own or have permission to process.')
            ->assertSeeText('Open system controls');
    }

    public function test_only_super_admin_can_manage_website_settings(): void
    {
        $this->get(route('admin.website.index'))->assertRedirect(route('admin.login'));
        $this->signInAs('Admin');
        $this->get(route('admin.website.index'))->assertForbidden();
        $this->patchJson(route('admin.website.update'), $this->payload())->assertForbidden();
    }

    public function test_saved_website_content_is_rendered_in_the_public_site_and_sitemap(): void
    {
        $this->signInAs('Super Admin');
        $this->seed(ImageCatalogSeeder::class);

        $this->patch(route('admin.website.update'), $this->payload([
            'name' => 'Document Studio',
            'language' => 'en-GB',
            'description' => 'A simple browser workspace for documents and photos.',
            'home_title' => 'Document and Photo Tools',
            'home_heading' => 'Edit documents and photos',
            'home_intro' => 'Use Document Studio to organize your files.',
            'footer_text' => 'Tools for everyday work.',
            'header_links' => [['label' => 'Image editing', 'url' => '/category/edit-images']],
            'footer_links' => [['label' => 'Crop tool', 'url' => '/tool/crop-image']],
            'show_featured' => 0,
            'show_search' => 0,
            'contact_email' => 'help@example.test',
            'contact_phone' => '+971 50 123 4567',
            'social_links' => ['instagram' => 'https://www.instagram.com/example'],
            'privacy_published' => 1,
            'privacy_body' => "## Uploaded files\nWe process the files you choose.\n\n<script>badExample()</script>",
            'terms_published' => 1,
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('administrative_audits', ['event' => 'website.settings_updated', 'subject' => 'website']);
        $this->get('/')->assertOk()
            ->assertSee('<html lang="en-GB">', false)
            ->assertSee('<title>Document and Photo Tools — Document Studio</title>', false)
            ->assertSee('property="og:site_name" content="Document Studio"', false)
            ->assertSee('name="description" content="A simple browser workspace for documents and photos."', false)
            ->assertSeeText('Edit documents and photos')
            ->assertSeeText('Tools for everyday work.')
            ->assertSeeText('Image editing')
            ->assertSeeText('Crop tool')
            ->assertSee('https://www.instagram.com/example')
            ->assertDontSee('id="featured"', false)
            ->assertDontSee('id="tool-search-query"', false);
        $this->get('/tool/crop-image')->assertOk()->assertSee('<title>Crop Image Online — Document Studio</title>', false);
        $this->get('/privacy-policy')->assertOk()
            ->assertSee('<h2>Uploaded files</h2>', false)
            ->assertSeeText('We process the files you choose.')
            ->assertDontSee('<script>badExample()</script>', false);
        $this->get('/terms')->assertOk()->assertSeeText('Using the tools');
        $this->get('/contact')->assertOk()->assertSee('mailto:help@example.test', false)->assertSee('tel:+971501234567', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/privacy-policy')->assertSee('/terms')->assertSee('/contact');

        $this->patch(route('admin.website.update'), $this->payload(['privacy_published' => 0]))->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/privacy-policy')->assertNotFound();
    }

    public function test_invalid_links_and_file_types_are_rejected(): void
    {
        $this->signInAs('Super Admin');
        $this->patchJson(route('admin.website.update'), $this->payload([
            'header_links' => [['label' => 'Unsafe', 'url' => '//example.test/path'], ['url' => '/contact']],
            'social_links' => ['x' => 'javascript:bad()', 'instagram' => '/profile'],
            'logo_upload' => UploadedFile::fake()->createWithContent('logo.svg', '<svg/>'),
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'header_links.0.url', 'header_links.1.label', 'social_links.x', 'social_links.instagram', 'logo_upload',
        ]);
    }

    public function test_branding_assets_can_be_served_and_restored(): void
    {
        Storage::fake('local');
        $this->signInAs('Super Admin');
        $this->patch(route('admin.website.update'), $this->payload([
            'logo_upload' => UploadedFile::fake()->image('mark.png', 64, 64),
            'favicon_upload' => UploadedFile::fake()->image('favicon.png', 32, 32),
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $files = Storage::disk('local')->files(WebsiteSettings::ASSET_DIRECTORY);
        $this->assertCount(2, $files);
        foreach ($files as $file) {
            $name = basename($file);
            $this->get('/')->assertSee('/website-assets/'.$name);
            $this->get('/website-assets/'.$name)->assertOk()
                ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $this->patch(route('admin.website.update'), $this->payload(['reset_logo' => 1, 'reset_favicon' => 1]))
            ->assertRedirect()->assertSessionHasNoErrors();
        foreach ($files as $file) {
            Storage::disk('local')->assertMissing($file);
            $this->get('/website-assets/'.basename($file))->assertNotFound();
        }
        $this->get('/')->assertSee('images/filetool-mark.png')->assertSee('favicon.ico');
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(config('website.defaults'), $overrides);
    }

    private function signInAs(string $role): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole($role));
    }
}
