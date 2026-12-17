<?php

namespace App\Http\Controllers;

use App\Models\ProcessingJob;
use App\Models\Tool;
use App\Models\User;
use App\Services\AccessAdministration;
use App\Services\BusinessApi;
use App\Services\ImageTools;
use App\Services\ProcessingTools;
use App\Services\PythonService;
use App\Services\SystemControls;
use App\Services\UploadSecurity;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PdfController extends Controller
{
    public function __construct(private PythonService $pythonService, private UploadSecurity $uploadSecurity) {}

    public function submit(Request $request, string $task): JsonResponse
    {
        $operation = ProcessingTools::OPERATIONS[$task];
        $rules = $operation['rules'] ?? [];
        AccessAdministration::assertAddressAllowed($request);
        $user = $this->processingUser($request);
        $settings = SystemControls::current();
        SystemControls::requireSubmission($settings, $task, $user, ! $request->routeIs('pdf.web.*', 'image.web.*') && $user !== null);
        $slug = $request->query('tool');
        abort_if($slug !== null && ! is_string($slug), 422, 'Invalid tool.');
        $tool = Tool::where('python_task', $task)
            ->when($slug !== null, fn ($query) => $query->where('slug', $slug))
            ->with('category')
            ->orderBy('id')
            ->first();
        abort_unless($tool?->is_active && $tool->category?->is_active, 404, 'This tool is unavailable.');
        abort_unless($tool->permits($user), 403, 'Sign in with an active account to use this tool.');
        abort_if($tool->maintenance_mode, 503, 'This tool is temporarily under maintenance.');
        if ($task === 'images_to_pdf' && ($replacement = Tool::imagePdfReplacement())) {
            abort_unless($replacement->is_active && $replacement->category?->is_active, 404, 'This tool is unavailable.');
            abort_unless($replacement->permits($user), 403, 'Sign in with an active account to use this tool.');
            abort_if($replacement->maintenance_mode, 503, 'This tool is temporarily under maintenance.');
        }
        $client = $user ? 'user:'.$user->id : 'ip:'.hash('sha256', (string) $request->ip());
        $rateKey = 'pdf:'.$tool->id.':'.$client;
        abort_if(RateLimiter::hit($rateKey, 60) > ($tool->requests_per_minute ?? 20), 429, 'Too many uploads. Try again shortly.', [
            'Retry-After' => (string) RateLimiter::availableIn($rateKey),
        ]);
        $limits = ProcessingTools::uploadLimits($tool, $operation, $settings['max_upload_mb']);

        $request->mergeIfMissing($tool->operation_defaults ?? []);
        if (isset($rules['pages']) && is_string($request->input('pages'))) {
            $request->merge(['pages' => array_map(trim(...), explode(',', $request->input('pages')))]);
        }

        $extensions = $tool->allowed_formats ?: ProcessingTools::extensions($task);
        $fileRules = ['required', 'file', 'mimes:'.$extensions, 'extensions:'.$extensions, 'max:'.$limits['max_kilobytes']];
        $field = 'file';

        if (isset($operation['multiple'])) {
            $field = 'files';
            $rules['files'] = ['required', 'array', 'min:'.$limits['min_files'], 'max:'.$limits['max_files']];
            $rules['files.*'] = $fileRules;
        } else {
            $rules['file'] = $fileRules;
        }

        $validated = $request->validate($rules, [
            'pages.*.integer' => 'Enter page numbers separated by commas.',
            'pages.*.min' => 'Page numbers start at 1.',
            'pages.*.distinct' => 'Enter each page only once.',
        ]);
        $files = Arr::wrap(Arr::pull($validated, $field));
        $inputBytes = array_sum(array_map(fn (UploadedFile $file) => $file->getSize(), $files));
        abort_if($limits['max_batch_bytes'] !== null && $inputBytes > $limits['max_batch_bytes'], 413, 'The combined upload is too large.');
        foreach ($files as $index => $file) {
            $this->uploadSecurity->validate($file, $field === 'files' ? "files.{$index}" : 'file');
        }

        $family = ProcessingTools::family($task);

        return SystemControls::withJobCapacity($settings['max_active_jobs'], function () use (
            $request, $task, $operation, $tool, $user, $field, $files, $validated, $settings, $inputBytes, $family,
        ): JsonResponse {
            $queryKeys = $operation['query'] ?? [];
            $period = $request->routeIs('pdf.web.*', 'image.web.*') || ! $user ? null : BusinessApi::reserve($user);
            try {
                $result = $this->pythonService->submit(
                    $operation['endpoint'],
                    $field,
                    $files,
                    Arr::except($validated, $queryKeys),
                    Arr::only($validated, $queryKeys),
                    $family === 'pdf' ? $tool->max_pdf_pages : null,
                    $family,
                );
            } catch (\Throwable $error) {
                if ($period !== null) {
                    BusinessApi::release($user, $period);
                }
                throw $error;
            }
            $jobId = $result['job_id'];
            abort_unless(is_string($jobId) && Str::isUuid($jobId), 502, 'Invalid job ID from the processing service.');

            ProcessingJob::create([
                'id' => $jobId,
                'operation' => $task,
                'tool_name' => $tool->name,
                'input_count' => count($files),
                'input_bytes' => $inputBytes,
                'status' => 'PENDING',
                'user_id' => $user?->id,
                'show_in_customer_history' => (bool) $user?->keep_processing_history,
            ]);
            if ($period !== null) {
                $user->currentAccessToken()->forceFill(['last_used_at' => now()])->save();
            }

            $web = $request->routeIs('pdf.web.submit', 'image.web.submit');
            $expires = now()->addHours($settings['retention_hours']);

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Image processing job submitted.',
                'data' => $result,
                'status_url' => URL::temporarySignedRoute($web ? "{$family}.web.status" : 'pdf.status', $expires, ['jobId' => $jobId], absolute: false),
                'download_url' => URL::temporarySignedRoute(
                    $web ? "{$family}.web.download" : 'pdf.download.'.$task,
                    $expires,
                    $web ? ['jobId' => $jobId, 'task' => $task] : ['jobId' => $jobId],
                    absolute: false,
                ),
            ], 202)->header('Cache-Control', 'no-store');
        });
    }

    public function status(Request $request, string $jobId): JsonResponse
    {
        $job = $this->authorizeJob($request, $jobId);
        $family = ProcessingTools::family($job->operation);
        abort_unless($request->routeIs($family.'.*'), 404);
        $status = $this->pythonService->getJobStatus($jobId, family: $family);
        ProcessingJob::recordStatus($jobId, $status['status'], $status['timing'] ?? []);

        if (is_array($status['result'] ?? null)) {
            unset($status['result']['file_path'], $status['result']['files']);
            if ($job->operation === 'smart_scan' && $status['status'] === 'SUCCESS') {
                $pages = (int) ($status['result']['preview_count'] ?? 0);
                $expires = now()->addHours(SystemControls::current()['retention_hours']);
                if ($pages >= 1 && $pages <= 12) {
                    $status['result']['preview_urls'] = array_map(
                        fn (int $page): string => URL::temporarySignedRoute('image.web.preview', $expires, ['jobId' => $jobId, 'page' => $page], absolute: false),
                        range(1, $pages),
                    );
                }
            }
        }

        return response()->json($status)->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function download(Request $request, string $jobId, string $task): StreamedResponse
    {
        $job = $this->authorizeJob($request, $jobId);
        abort_unless($job->operation === $task, 404);
        $operation = ProcessingTools::OPERATIONS[$task];
        $family = ProcessingTools::family($task);
        abort_unless($request->routeIs($family.'.*'), 404);
        $upstream = $this->pythonService->download($operation['download'] ?? 'download', $jobId, $family);
        $body = $upstream->toPsrResponse()->getBody();
        $contentType = $upstream->header('Content-Type');

        if ($family === 'image' && in_array($contentType, ImageTools::outputTypes($operation), true)) {
            $filename = 'filetool-'.$operation['endpoint'].'.'.ImageTools::MIME_EXTENSIONS[$contentType];
        } elseif ($family === 'pdf' && $contentType === match (pathinfo($operation['filename'], PATHINFO_EXTENSION)) {
            'zip' => 'application/zip',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'html' => 'text/html',
            'csv' => 'text/csv',
            default => 'application/pdf',
        }) {
            $filename = $operation['filename'];
        } else {
            $body->close();
            abort(404, 'The requested file type is unavailable for this job.');
        }

        return response()->streamDownload($this->streamBody($body), $filename, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function preview(Request $request, string $jobId, int $page): StreamedResponse
    {
        $job = $this->authorizeJob($request, $jobId);
        abort_unless($job->operation === 'smart_scan' && $page >= 1 && $page <= $job->input_count, 404);
        $upstream = $this->pythonService->scanPreview($jobId, $page);
        $body = $upstream->toPsrResponse()->getBody();
        if ($upstream->header('Content-Type') !== 'image/jpeg') {
            $body->close();
            abort(404, 'The scan preview is unavailable.');
        }

        return response()->stream($this->streamBody($body), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function streamBody(StreamInterface $body): Closure
    {
        return static function () use ($body): void {
            try {
                while (! $body->eof()) {
                    echo $body->read(64 * 1024);
                }
            } finally {
                $body->close();
            }
        };
    }

    private function processingUser(Request $request): ?User
    {
        if ($request->routeIs('pdf.web.*', 'image.web.*')) {
            $user = $request->user();
        } elseif ($request->bearerToken() !== null) {
            abort_unless(SystemControls::current()['api_enabled'], 503, 'Business API access is disabled.');
            $token = PersonalAccessToken::findToken($request->bearerToken());
            $user = $token?->tokenable;
            $minutes = config('sanctum.expiration');
            abort_unless($user instanceof User && in_array('pdf:process', $token->abilities ?? [], true)
                && ! $token->expires_at?->isPast()
                && (! $minutes || $token->created_at->gt(now()->subMinutes($minutes))), 401, 'Invalid processing API key.');
            $user->withAccessToken($token);
        } else {
            $user = null;
        }

        abort_if($user?->blocked_at !== null, 403, 'This account is blocked.');

        return $user;
    }

    private function authorizeJob(Request $request, string $jobId): ProcessingJob
    {
        AccessAdministration::assertAddressAllowed($request);
        $user = $this->processingUser($request);
        $job = ProcessingJob::findOrFail($jobId);
        abort_if($job->user_id !== null && (string) $job->user_id !== (string) $user?->id, 403);
        abort_if($job->status === 'EXPIRED', 410, 'This job has expired.');

        return $job;
    }
}
