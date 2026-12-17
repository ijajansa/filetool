<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class PhpCodeFormatter
{
    public function format(string $source): string
    {
        if (! preg_match('/^\s*<\?(?:php|=)/i', $source)) {
            $source = "<?php\n".$source;
        }

        $directory = storage_path('framework/cache/code-formatters');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            abort(503, 'The PHP formatter is temporarily unavailable.');
        }

        $temporary = tempnam($directory, 'source-');
        if ($temporary === false) {
            abort(503, 'The PHP formatter is temporarily unavailable.');
        }

        $path = $temporary.'.php';
        if (! rename($temporary, $path)) {
            @unlink($temporary);
            abort(503, 'The PHP formatter is temporarily unavailable.');
        }

        try {
            abort_unless(file_put_contents($path, $source, LOCK_EX) !== false, 503, 'The PHP formatter is temporarily unavailable.');
            $process = new Process([
                base_path('vendor/bin/php-cs-fixer'),
                'fix',
                '--rules=@PSR12',
                '--using-cache=no',
                '--no-interaction',
                $path,
            ]);
            $process->setTimeout(12)->run();

            if (! $process->isSuccessful()) {
                throw ValidationException::withMessages([
                    'content' => ['PHP could not be formatted. Check the syntax and try again.'],
                ]);
            }

            $formatted = file_get_contents($path);
            abort_unless(is_string($formatted), 503, 'The PHP formatter could not read its result.');

            return $formatted;
        } finally {
            @unlink($path);
            @unlink($temporary);
        }
    }
}
