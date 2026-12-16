<?php

namespace Tests\Feature;

use App\Models\ProcessingJob;
use Database\Seeders\FileKaroCatalogSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PdfControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const JOB = 'c1a2f6cd-b655-41d1-9d8a-cb01d94b3079';

    public function test_selected_pages_are_forwarded_as_repeated_multipart_fields(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        Http::preventStrayRequests();
        Http::fake([
            '*/api/pdf/rotate?rotation=180' => function (ClientRequest $request) {
                $this->assertTrue($request->hasFile('file', null, 'document.pdf'));
                $this->assertSame(2, substr_count($request->body(), 'name="pages"'));

                return Http::response([
                    'success' => true,
                    'job_id' => self::JOB,
                    'message' => 'PDF rotation job submitted successfully',
                    'status' => 'PENDING',
                ]);
            },
        ]);

        $response = $this->post('/api/pdf/rotate', [
            'file' => UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n")->size(1),
            'rotation' => '180',
            'pages' => '2, 4',
        ])->assertAccepted()
            ->assertJsonPath('data.job_id', self::JOB);
        $this->assertStringStartsWith('/api/pdf/status/'.self::JOB.'?', $response->json('status_url'));
        $this->assertStringStartsWith('/api/pdf/result/rotate/'.self::JOB.'?', $response->json('download_url'));

        Http::assertSentCount(1);
        $this->assertDatabaseHas('processing_jobs', [
            'id' => self::JOB,
            'operation' => 'rotate_pdf',
            'input_count' => 1,
            'input_bytes' => 1024,
            'status' => 'PENDING',
        ]);
    }

    public function test_page_list_validation_rejects_text_without_starting_a_job(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        Http::preventStrayRequests();

        $this->post('/api/pdf/delete-pages', [
            'file' => UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n")->size(1),
            'pages' => '2, abc',
        ])->assertUnprocessable()->assertJsonValidationErrors('pages.1');

        Http::assertNothingSent();
    }

    public function test_application_error_is_reported_as_a_failed_job(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            '*/api/pdf/status/'.self::JOB => Http::response([
                'success' => true,
                'status' => 'SUCCESS',
                'result' => ['success' => false, 'message' => 'Incorrect PDF password'],
            ]),
        ]);

        $this->job('unlock_pdf');
        $this->getJson('/api/pdf/status/'.self::JOB)->assertForbidden();
        $this->getJson(URL::temporarySignedRoute('pdf.status', now()->addHour(), ['jobId' => self::JOB], absolute: false))
            ->assertOk()
            ->assertJsonPath('status', 'FAILURE')
            ->assertJsonPath('error', 'Incorrect PDF password')
            ->assertJsonMissingPath('result');
    }

    public function test_document_download_uses_the_correct_name_and_content_type(): void
    {
        $mimeType = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        Http::preventStrayRequests();
        Http::fake([
            '*/api/pdf/download-word/'.self::JOB => Http::response('document contents', 200, ['Content-Type' => $mimeType]),
        ]);

        $this->job('pdf_to_word');
        $this->get('/api/pdf/result/to-word/'.self::JOB)->assertForbidden();
        $this->get(URL::temporarySignedRoute('pdf.download.pdf_to_word', now()->addHour(), ['jobId' => self::JOB], absolute: false))
            ->assertOk()
            ->assertHeader('Content-Type', $mimeType)
            ->assertDownload('filetool-converted.docx')
            ->assertStreamedContent('document contents');
    }

    private function job(string $operation): void
    {
        ProcessingJob::create([
            'id' => self::JOB, 'operation' => $operation, 'tool_name' => 'PDF tool',
            'input_count' => 1, 'input_bytes' => 1024, 'status' => 'PENDING',
        ]);
    }
}
