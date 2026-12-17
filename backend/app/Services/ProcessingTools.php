<?php

namespace App\Services;

use App\Models\Tool;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ProcessingTools
{
    public const OPERATIONS = [...PdfTools::OPERATIONS, ...ImageTools::OPERATIONS, ...CodeTools::OPERATIONS];

    public static function family(string $task): string
    {
        return isset(ImageTools::OPERATIONS[$task]) ? 'image' : (isset(CodeTools::OPERATIONS[$task]) ? 'code' : 'pdf');
    }

    public static function extensions(string $task): string
    {
        return self::OPERATIONS[$task]['extensions'] ?? (self::family($task) === 'image' ? ImageTools::EXTENSIONS : 'pdf');
    }

    public static function uploadLimits(Tool $tool, array $operation, int $globalMaxMegabytes = 50): array
    {
        $image = self::family($tool->python_task ?? '') === 'image';
        [$minFiles, $operationMax] = $operation['multiple'] ?? [1, 1];
        $phpMaxFiles = max(1, (int) ini_get('max_file_uploads'));
        $maxFiles = min($phpMaxFiles, $tool->max_files ?? $phpMaxFiles, $operationMax ?? $phpMaxFiles);
        $maxMegabytes = min($tool->max_upload_mb ?? 50, $globalMaxMegabytes, $image ? 25 : 50);
        $maxBytes = min($maxMegabytes * 1024 * 1024, UploadedFile::getMaxFilesize());
        $batchBytes = null;
        if ($image) {
            $postBytes = ini_parse_quantity(ini_get('post_max_size') ?: '0');
            $batchBytes = min(100 * 1024 * 1024, $postBytes > 0 ? max(0, $postBytes - 64 * 1024) : PHP_INT_MAX);
            $maxBytes = min($maxBytes, $batchBytes);
        }

        return [
            'min_files' => $minFiles,
            'max_files' => $maxFiles,
            'max_kilobytes' => $image ? intdiv($maxBytes, 1024) : $maxMegabytes * 1024,
            'max_file_bytes' => $maxBytes,
            'max_batch_bytes' => $batchBytes,
        ];
    }
}
