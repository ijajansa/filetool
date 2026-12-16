<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminCatalogSeoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_category_overrides_can_be_saved_and_cleared_independently_of_the_description(): void
    {
        $this->signInAs('Super Admin');

        $this->post('/admin/categories', [
            'name' => 'PDF Basics',
            'description' => 'Tools for working with PDFs.',
            'seo_title' => 'Everyday PDF Tools',
            'seo_description' => 'Browse tools for everyday PDF editing.',
            'is_active' => true,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'pdf-basics')->firstOrFail();
        $this->get('/category/pdf-basics')
            ->assertSee('<title>Everyday PDF Tools</title>', false)
            ->assertSee('<meta name="description" content="Browse tools for everyday PDF editing.">', false)
            ->assertSeeText('Tools for working with PDFs.');

        $this->put(route('admin.categories.update', $category), [
            'name' => 'PDF Basics',
            'description' => 'Tools for working with PDFs.',
            'seo_title' => '',
            'seo_description' => '',
            'is_active' => true,
        ])->assertRedirect(route('admin.categories.index'));

        $this->get('/category/pdf-basics')
            ->assertSee('<title>PDF Basics — fileTool</title>', false)
            ->assertSee('<meta name="description" content="Tools for working with PDFs.">', false);
    }

    public function test_tool_preview_uses_the_same_tags_as_the_saved_public_page(): void
    {
        $this->signInAs('Super Admin');
        $this->seed(FileKaroCatalogSeeder::class);
        config(['seo.site_url' => 'https://pdf.example.test']);

        $tool = Tool::where('slug', 'merge-pdf')->firstOrFail();
        $draft = [
            'category_id' => $tool->category_id,
            'name' => 'Combine PDF Files',
            'slug' => '',
            'description' => $tool->description,
            'seo_title' => 'Merge PDF Files Online',
            'seo_description' => 'Combine PDFs in the order you choose.',
            'python_task' => 'merge_pdf',
            'is_active' => true,
        ];

        $this->postJson(route('admin.tools.seo-preview.update', $tool), $draft)
            ->assertOk()
            ->assertJsonPath('canonical', 'https://pdf.example.test/tool/combine-pdf-files')
            ->assertJsonPath('title', 'Merge PDF Files Online')
            ->assertJsonPath('description', 'Combine PDFs in the order you choose.');
        $this->assertSame('merge-pdf', $tool->fresh()->slug);
        $this->assertNull($tool->fresh()->seo_title);

        $this->put(route('admin.tools.update', $tool), $draft)
            ->assertRedirect(route('admin.tools.index'));
        $this->get('/tool/combine-pdf-files')
            ->assertSee('<title>Merge PDF Files Online</title>', false)
            ->assertSee('<meta property="og:title" content="Merge PDF Files Online">', false)
            ->assertSee('<meta name="description" content="Combine PDFs in the order you choose.">', false);
    }

    public function test_draft_previews_fall_back_to_catalog_metadata_and_follow_visibility(): void
    {
        $this->signInAs('Super Admin');
        config(['seo.site_url' => 'https://pdf.example.test']);

        $this->postJson(route('admin.categories.seo-preview.create'), [
            'name' => 'PDF Tasks',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('title', 'PDF Tasks — fileTool')
            ->assertJsonPath('description', 'Browse the PDF Tasks category on fileTool.')
            ->assertJsonPath('canonical', 'https://pdf.example.test/category/pdf-tasks');

        $this->postJson(route('admin.tools.seo-preview.create'), [
            'name' => 'PDF Preview',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('url', 'https://pdf.example.test/tool/pdf-preview')
            ->assertJsonPath('canonical', null);

        $this->postJson(route('admin.categories.seo-preview.create'), [
            'name' => 'PDF Tasks',
            'is_active' => true,
            'seo_title' => str_repeat('x', 73),
            'seo_description' => str_repeat('x', 161),
        ])->assertUnprocessable()->assertJsonValidationErrors(['seo_title', 'seo_description']);
    }

    public function test_staff_without_edit_permissions_cannot_request_seo_previews(): void
    {
        $this->signInAs('Staff');
        $this->postJson(route('admin.categories.seo-preview.create'), ['is_active' => true])->assertForbidden();
        $this->postJson(route('admin.tools.seo-preview.create'), ['is_active' => true])->assertForbidden();
    }

    private function signInAs(string $role): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole($role));
    }
}
