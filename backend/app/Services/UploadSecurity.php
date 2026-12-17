<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use ZipArchive;

class UploadSecurity
{
    public function validate(UploadedFile $file, string $attribute): void
    {
        $path = $file->getRealPath();
        $header = $path ? file_get_contents($path, false, null, 0, 1024) : false;
        $extension = strtolower($file->getClientOriginalExtension());
        $matches = is_string($header) && match ($extension) {
            'pdf' => str_contains($header, '%PDF-'),
            'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            'webp' => str_starts_with($header, 'RIFF') && substr($header, 8, 4) === 'WEBP',
            'bmp' => str_starts_with($header, 'BM'),
            'tif', 'tiff' => str_starts_with($header, "II\x2A\x00") || str_starts_with($header, "MM\x00\x2A")
                || str_starts_with($header, "II\x2B\x00") || str_starts_with($header, "MM\x00\x2B"),
            'doc' => str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1"),
            'docx' => str_starts_with($header, "PK\x03\x04") && $this->isWordPackage($path),
            'xlsx' => str_starts_with($header, "PK\x03\x04") && $this->isExcelPackage($path),
            default => false,
        };

        if (! $matches) {
            throw ValidationException::withMessages([$attribute => 'The file signature does not match its extension.']);
        }

        $scanner = config('services.filetool_python.malware_scanner');
        abort_if(app()->isProduction() && blank($scanner), 503, 'File scanning is temporarily unavailable.');
        if (filled($scanner)) {
            try {
                $result = (new Process([$scanner, '--no-summary', '--', $path]))->setTimeout(20)->run();
            } catch (ExceptionInterface) {
                abort(503, 'File scanning is temporarily unavailable.');
            }
            if ($result === 1) {
                throw ValidationException::withMessages([$attribute => 'The file did not pass the malware scan.']);
            }
            abort_unless($result === 0, 503, 'File scanning is temporarily unavailable.');
        }
    }

    private function isWordPackage(string $path): bool
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            return $archive->locateName('[Content_Types].xml') !== false
                && $archive->locateName('word/document.xml') !== false;
        } finally {
            $archive->close();
        }
    }

    private function isExcelPackage(string $path): bool
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }

        try {
            return $archive->locateName('[Content_Types].xml') !== false
                && $archive->locateName('xl/workbook.xml') !== false;
        } finally {
            $archive->close();
        }
    }
}
