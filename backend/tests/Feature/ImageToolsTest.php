<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tool;
use App\Models\User;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\ImageCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ImageToolsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2ioAAAAASUVORK5CYII=';

    public static function imageOperations(): array
    {
        return [
            'compress' => ['compress_image', 'compress', ['quality' => 70], 'image/png'],
            'resize' => ['resize_image', 'resize', ['width' => 20], 'image/png'],
            'remove background' => ['remove_image_background', 'remove-background', [], 'image/png'],
            'crop' => ['crop_image', 'crop', ['left' => 0, 'top' => 0, 'width' => 1, 'height' => 1], 'image/png'],
            'JPG to PNG' => ['jpg_to_png', 'jpg-to-png', [], 'image/png', false, 'jpg'],
            'PNG to JPG' => ['png_to_jpg', 'png-to-jpg', ['background' => '#ffccaa'], 'image/jpeg'],
            'WebP' => ['image_to_webp', 'to-webp', ['lossless' => false], 'image/webp'],
            'PDF' => ['image_to_pdf', 'to-pdf', ['dpi' => 150], 'application/pdf', true],
            'smart scan' => ['smart_scan', 'smart-scan', ['language' => 'eng+ara', 'auto_crop' => false], 'application/pdf', true],
            'rotate' => ['rotate_image', 'rotate', ['degrees' => -15], 'image/png'],
            'flip' => ['flip_image', 'flip', ['direction' => 'horizontal'], 'image/png'],
            'bulk compress' => ['bulk_compress_images', 'bulk-compress', ['format' => 'tiff'], 'application/zip', true],
            'bulk resize' => ['bulk_resize_images', 'bulk-resize', ['height' => 30], 'application/zip', true],
            'metadata' => ['image_metadata', 'metadata', [], 'application/json'],
            'convert' => ['convert_image', 'convert', ['format' => 'tiff'], 'image/tiff'],
            'quality' => ['optimize_image_quality', 'optimize-quality', ['target_kb' => 100, 'format' => 'webp'], 'image/webp'],
            'dimensions' => ['adjust_image_dimensions', 'adjust-dimensions', ['width' => 20, 'height' => 30, 'mode' => 'pad'], 'image/png'],
        ];
    }

    #[DataProvider('imageOperations')]
    public function test_guest_can_submit_and_download_image_jobs(string $task, string $endpoint, array $settings, string $mime, bool $batch = false, string $extension = 'png'): void
    {
        $this->seed(ImageCatalogSeeder::class);
        Http::preventStrayRequests();
        $job = (string) Str::uuid();
        $filename = 'fixture.'.$extension;
        $downloadExtension = match ($mime) {
            'image/jpeg' => 'jpg',
            default => Str::after($mime, '/'),
        };
        Http::fake([
            '*/api/image/'.$endpoint => function (Request $request) use ($filename, $batch, $settings, $job) {
                $this->assertTrue($request->hasFile($batch ? 'files' : 'file', null, $filename));
                foreach ($settings as $field => $value) {
                    $this->assertStringContainsString('name="'.$field.'"', $request->body());
                    $this->assertStringContainsString(is_bool($value) ? ($value ? 'true' : 'false') : (string) $value, $request->body());
                }

                return Http::response(['success' => true, 'job_id' => $job, 'status' => 'PENDING'], 202);
            },
            '*/api/image/status/'.$job => Http::response([
                'success' => true, 'status' => 'SUCCESS', 'result' => ['filename' => 'result.'.$downloadExtension],
                'timing' => ['processing_ms' => 25, 'queue_wait_ms' => 15],
            ]),
            '*/api/image/download/'.$job => Http::response('processed contents', 200, ['Content-Type' => $mime]),
        ]);

        $tool = Tool::where('python_task', $task)->firstOrFail();
        $field = $batch ? 'files' : 'file';
        $file = $this->image($extension);
        $response = $this->post(route('image.web.submit', ['task' => $task, 'tool' => $tool->slug]), [
            $field => $batch ? [$file, $this->image($extension)] : $file,
            ...$settings,
        ], ['Accept' => 'application/json'])->assertAccepted()->assertJsonPath('data.job_id', $job);

        $this->getJson($response->json('status_url'))->assertOk()
            ->assertJsonPath('status', 'SUCCESS')->assertJsonPath('result.filename', 'result.'.$downloadExtension);
        $this->get($response->json('download_url'))->assertOk()->assertHeader('Content-Type', $mime)
            ->assertHeader('X-Robots-Tag', 'noindex')->assertDownload('filetool-'.$endpoint.'.'.$downloadExtension)
            ->assertStreamedContent('processed contents');
        $this->get(route('image.web.download', ['jobId' => $job, 'task' => $task]))->assertForbidden();
        $this->assertDatabaseHas('processing_jobs', [
            'id' => $job, 'operation' => $task, 'status' => 'SUCCESS', 'processing_ms' => 25, 'input_count' => $batch ? 2 : 1,
        ]);
        Http::assertSentCount(3);
    }

    public function test_smart_scan_previews_are_signed_and_limited_to_pages_owned_by_the_customer(): void
    {
        $this->seed([ImageCatalogSeeder::class, RolePermissionSeeder::class]);
        $job = (string) Str::uuid();
        $owner = User::factory()->create()->assignRole('Customer');
        Http::preventStrayRequests();
        Http::fake([
            '*/api/image/smart-scan' => Http::response(['success' => true, 'job_id' => $job], 202),
            '*/api/image/status/'.$job => Http::response([
                'success' => true, 'status' => 'SUCCESS', 'result' => ['filename' => 'smart-scan.pdf', 'preview_count' => 2],
            ]),
            '*/api/image/preview/'.$job.'/2' => Http::response('scan preview', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $accepted = $this->actingAs($owner)->post(route('image.web.submit', ['task' => 'smart_scan']), [
            'files' => [$this->image(), $this->image()],
        ])->assertAccepted();
        $urls = $this->getJson($accepted->json('status_url'))->assertOk()->json('result.preview_urls');
        $this->assertCount(2, $urls);
        $this->get('/process/image/preview/'.$job.'/2')->assertForbidden();
        $this->get($urls[1])->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertStreamedContent('scan preview');
        $this->get(URL::temporarySignedRoute('image.web.preview', now()->addHour(), ['jobId' => $job, 'page' => 3], absolute: false))
            ->assertNotFound();
        $this->actingAs(User::factory()->create()->assignRole('Customer'))->get($urls[1])->assertForbidden();
        Http::assertSentCount(3);
    }

    public function test_image_controls_and_validation_block_invalid_requests_without_queueing(): void
    {
        $this->seed(ImageCatalogSeeder::class);
        Http::preventStrayRequests();

        $resize = route('image.web.submit', ['task' => 'resize_image']);
        $this->post($resize, ['file' => $this->image()], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['width', 'height']);
        $this->post(route('image.web.submit', ['task' => 'jpg_to_png']), ['file' => $this->image()], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');

        Tool::where('python_task', 'resize_image')->update(['allow_guests' => false]);
        $this->get('/tool/resize-image')->assertOk()->assertSeeText('Sign in to use this tool');
        $this->post($resize, ['file' => $this->image(), 'width' => 1])->assertForbidden();

        Tool::where('python_task', 'resize_image')->update(['allow_guests' => true]);
        DB::table('platform_controls')->insert(['id' => 1, 'image_enabled' => false, 'retention_hours' => 24]);
        $this->get('/tool/resize-image')->assertOk()->assertSeeText('This type of processing is temporarily disabled.');
        $this->post($resize, ['file' => $this->image(), 'width' => 1])->assertServiceUnavailable();
        Http::assertNothingSent();
    }

    public function test_disabling_image_to_pdf_also_closes_the_legacy_entry_point(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, ImageCatalogSeeder::class]);
        Http::preventStrayRequests();

        Tool::where('python_task', 'image_to_pdf')->update(['is_active' => false]);

        $this->get('/tool/image-to-pdf')->assertNotFound();
        $this->get('/tool/images-to-pdf')->assertNotFound();
        $this->post('/api/pdf/images-to-pdf', ['files' => [$this->image()]])->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/tool/image-to-pdf')->assertDontSee('/tool/images-to-pdf');
        Http::assertNothingSent();
    }

    public function test_customer_image_job_is_private_and_scheduler_uses_image_status(): void
    {
        $this->seed([ImageCatalogSeeder::class, RolePermissionSeeder::class]);
        $owner = User::factory()->create(['keep_processing_history' => true])->assignRole('Customer');
        $other = User::factory()->create()->assignRole('Customer');
        $job = (string) Str::uuid();
        Http::preventStrayRequests();
        Http::fake([
            '*/api/image/rotate' => Http::response(['job_id' => $job]),
            '*/api/image/status/'.$job => Http::response(['status' => 'SUCCESS', 'timing' => ['processing_ms' => 10, 'queue_wait_ms' => 5]]),
        ]);

        $response = $this->actingAs($owner)->post(route('image.web.submit', ['task' => 'rotate_image']), [
            'file' => $this->image(), 'degrees' => 90,
        ])->assertAccepted();
        $this->actingAs($other)->getJson($response->json('status_url'))->assertForbidden();
        $this->actingAs($owner)->getJson(URL::temporarySignedRoute('pdf.web.status', now()->addHour(), ['jobId' => $job], absolute: false))
            ->assertNotFound();

        $this->artisan('jobs:sync-status')->assertSuccessful();
        $this->get(route('customer.account'))->assertOk()->assertSee('/process/image/download/'.$job, false);
        $this->assertDatabaseHas('processing_jobs', ['id' => $job, 'status' => 'SUCCESS', 'user_id' => $owner->id, 'processing_ms' => 10]);
    }

    public function test_admin_can_preview_and_save_seo_and_image_limits_without_reseeding_edits(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, ImageCatalogSeeder::class, RolePermissionSeeder::class]);
        $this->actingAs(User::factory()->create()->assignRole('Super Admin'));
        $tool = Tool::where('slug', 'resize-image')->firstOrFail();
        $category = Category::where('slug', 'edit-images')->firstOrFail();
        $draft = [
            'category_id' => $category->id,
            'name' => $tool->name,
            'slug' => $tool->slug,
            'seo_title' => 'Resize Photos by Pixel Size',
            'seo_description' => 'Set a width or height to resize photos online.',
            'python_task' => $tool->python_task,
            'processing_type' => 'python',
            'operation_defaults' => '{"width":1200}',
            'max_upload_mb' => 10,
            'max_files' => 1,
            'allowed_formats' => 'jpg,png,webp',
            'is_active' => true,
        ];

        $this->get(route('admin.tools.edit', $tool))->assertOk()->assertSeeText('SEO settings')->assertSee('resize_image');
        $this->postJson(route('admin.tools.seo-preview.update', $tool), $draft)->assertOk()
            ->assertJsonPath('title', $draft['seo_title']);
        $this->postJson(route('admin.categories.seo-preview.update', $category), ['name' => $category->name, 'slug' => $category->slug, 'is_active' => true])
            ->assertOk()->assertJsonPath('title', 'Free Online Image Editing Tools — fileTool');
        $this->putJson(route('admin.tools.update', $tool), [...$draft, 'max_upload_mb' => 26])->assertUnprocessable()
            ->assertJsonValidationErrors('max_upload_mb');
        $this->put(route('admin.tools.update', $tool), $draft)->assertRedirect(route('admin.tools.index'));

        $this->seed([ImageCatalogSeeder::class, FileKaroCatalogSeeder::class]);
        $this->assertSame(['width' => 1200], $tool->fresh()->operation_defaults);
        $this->assertSame(30, Tool::count());
        $this->get('/tool/resize-image')->assertOk()->assertSee('<title>Resize Photos by Pixel Size</title>', false)
            ->assertSee('name="width" type="number" min="1" max="10000" value="1200"', false);
    }

    private function image(string $extension = 'png'): UploadedFile
    {
        $contents = $extension === 'jpg'
            ? "\xff\xd8\xff\xe0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xff\xd9"
            : base64_decode(self::PNG);

        return UploadedFile::fake()->createWithContent('fixture.'.$extension, $contents);
    }
}
