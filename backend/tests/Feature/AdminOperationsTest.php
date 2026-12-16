<?php

namespace Tests\Feature;

use App\Models\ProcessingJob;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const JOB = '2c674d98-92d7-42da-9456-a0aced1b370e';

    public function test_tool_settings_enforce_maintenance_size_count_and_availability(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, RolePermissionSeeder::class]);
        $this->actingAs(User::factory()->create()->assignRole('Super Admin'));
        $tool = Tool::where('slug', 'merge-pdf')->firstOrFail();
        $attributes = [
            'name' => $tool->name,
            'category_id' => $tool->category_id,
            'slug' => $tool->slug,
            'python_task' => $tool->python_task,
            'is_active' => true,
            'max_upload_mb' => 1,
            'max_files' => 2,
            'maintenance_mode' => true,
        ];

        Http::preventStrayRequests();
        $this->put(route('admin.tools.update', $tool), $attributes)->assertRedirect(route('admin.tools.index'));
        $this->get('/tool/merge-pdf')->assertOk()->assertSeeText('This tool is temporarily under maintenance.')
            ->assertDontSee('id="pdf-tool-form"', false);
        $this->postJson('/api/pdf/merge')->assertServiceUnavailable();

        $this->put(route('admin.tools.update', $tool), [...$attributes, 'maintenance_mode' => false])
            ->assertRedirect(route('admin.tools.index'));
        $this->get('/tool/merge-pdf')->assertSee('data-max-files="2"', false)->assertSee('data-max-file-bytes="1048576"', false);

        $this->post('/api/pdf/merge', ['files' => [
            UploadedFile::fake()->create('one.pdf', 1025, 'application/pdf'),
            UploadedFile::fake()->create('two.pdf', 1, 'application/pdf'),
        ]])->assertUnprocessable()->assertJsonValidationErrors('files.0');

        $this->post('/api/pdf/merge', ['files' => [
            UploadedFile::fake()->create('one.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('two.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('three.pdf', 1, 'application/pdf'),
        ]])->assertUnprocessable()->assertJsonValidationErrors('files');

        $this->patch(route('admin.tools.toggle', $tool))->assertRedirect();
        $this->postJson('/api/pdf/merge')->assertNotFound();
        $this->patch(route('admin.tools.toggle', $tool))->assertRedirect();
        $this->patch(route('admin.categories.toggle', $tool->category))->assertRedirect();
        $this->postJson('/api/pdf/merge?tool=merge-pdf')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_job_sync_updates_the_dashboard_without_exposing_file_access_metadata(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Staff'));
        ProcessingJob::create([
            'id' => self::JOB, 'operation' => 'merge_pdf', 'tool_name' => 'Merge PDF',
            'input_count' => 2, 'input_bytes' => 1024, 'status' => 'PENDING',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            '*/api/pdf/status/'.self::JOB => Http::response([
                'success' => true, 'status' => 'SUCCESS',
                'result' => ['success' => true, 'file_path' => '/private/output.pdf', 'files' => ['/private/page.pdf']],
            ]),
            '*/health' => Http::response(['success' => true]),
            '*/internal/operations' => Http::response(['storage_bytes' => 1024, 'queued_messages' => 0, 'responding_workers' => 1]),
        ]);

        $this->artisan('jobs:sync-status')->assertSuccessful();
        $this->assertDatabaseHas('processing_jobs', ['id' => self::JOB, 'status' => 'SUCCESS']);
        $this->getJson(URL::temporarySignedRoute('pdf.status', now()->addHour(), ['jobId' => self::JOB], absolute: false))->assertOk()
            ->assertJsonMissingPath('result.file_path')->assertJsonMissingPath('result.files');
        $this->get('/admin/jobs?status=SUCCESS')->assertOk()
            ->assertSeeText('Merge PDF')->assertSeeText('Completed')->assertDontSeeText(self::JOB);
        $this->get('/admin/jobs?status=FAILURE')->assertOk()->assertSeeText('No processing jobs found.');
        $this->get('/admin/dashboard')->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['processed_files'] === 2
                && $stats['active_jobs'] === 0 && $stats['failed_jobs'] === 0)
            ->assertSeeText('Most-used tools')->assertSeeText('Online');
    }

    public function test_visits_count_once_per_session_and_customers_cannot_view_jobs(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, RolePermissionSeeder::class]);
        $this->get('/')->assertOk();
        $this->get('/tool/merge-pdf')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->assertDatabaseHas('daily_visits', ['day' => today()->toDateString(), 'visits' => 1]);

        $this->actingAs(User::factory()->create()->assignRole('Customer'));
        $this->get('/admin/jobs')->assertForbidden();
    }
}
