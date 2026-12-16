<?php

namespace App\Services;

use App\Models\ProcessingJob;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemControls
{
    public const SWITCHES = [
        'pdf_enabled' => 'PDF processing',
        'image_enabled' => 'Image processing',
        'guest_enabled' => 'Guest processing',
        'registration_enabled' => 'Customer registration',
        'api_enabled' => 'Business API access',
        'emergency_maintenance' => 'Emergency maintenance',
    ];

    public const IMAGE_OPERATIONS = ['pdf_to_images', 'images_to_pdf'];

    public static function current(): array
    {
        return array_replace([
            'pdf_enabled' => true,
            'image_enabled' => true,
            'guest_enabled' => true,
            'registration_enabled' => true,
            'api_enabled' => true,
            'emergency_maintenance' => false,
            'max_upload_mb' => 50,
            'max_active_jobs' => null,
            'retention_hours' => config('services.filetool_python.retention_hours'),
        ], (array) DB::table('platform_controls')->where('id', 1)->first());
    }

    public static function unavailable(array $settings, string $task): ?string
    {
        if ($settings['emergency_maintenance']) {
            return 'fileTool is temporarily in maintenance mode.';
        }
        $family = ProcessingTools::family($task);
        if ((($family === 'pdf' || in_array($task, ['image_to_pdf', 'smart_scan'], true)) && ! $settings['pdf_enabled'])
            || (! $settings['image_enabled'] && ($family === 'image' || in_array($task, self::IMAGE_OPERATIONS, true)))) {
            return 'This type of processing is temporarily disabled.';
        }

        return null;
    }

    public static function requireSubmission(array $settings, string $task, ?User $user, bool $api): void
    {
        $reason = self::unavailable($settings, $task);
        abort_if($reason !== null, 503, $reason ?? '');
        abort_if($api && ! $settings['api_enabled'], 503, 'Business API access is disabled.');
        abort_if(! $settings['guest_enabled'] && $user === null, 403, 'Sign in to start a processing job.');
    }

    public static function withJobCapacity(?int $limit, Closure $submit): mixed
    {
        if ($limit === null) {
            return $submit();
        }

        try {
            return Cache::lock('filetool:submission-capacity', 60)->block(3, function () use ($limit, $submit) {
                abort_if(ProcessingJob::whereIn('status', ProcessingJob::ACTIVE)->count() >= $limit,
                    429, 'All processing slots are busy. Try again shortly.', ['Retry-After' => '30']);

                return $submit();
            });
        } catch (LockTimeoutException) {
            abort(503, 'Processing capacity could not be checked. Try again shortly.');
        }
    }
}
