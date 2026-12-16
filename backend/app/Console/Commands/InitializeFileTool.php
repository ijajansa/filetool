<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Tool;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\ImageCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class InitializeFileTool extends Command
{
    protected $signature = 'filetool:initialize';

    protected $description = 'Migrate the database and initialize the production catalog and roles';

    public function handle(): int
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), strict: true);
        }
        if (! is_string($key) || ! Encrypter::supported($key, config('app.cipher'))) {
            $this->error('APP_KEY is missing or invalid for the configured encryption cipher.');

            return self::FAILURE;
        }
        if (app()->isProduction() && parse_url(config('app.url'), PHP_URL_SCHEME) !== 'https') {
            $this->error('Set APP_URL to the public HTTPS URL before initializing production.');

            return self::FAILURE;
        }
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        DB::transaction(function (): void {
            $initialized = DB::table('platform_flags')->insertOrIgnore([
                'name' => 'deployment_initialized',
                'enabled' => true,
            ]);
            if ($initialized === 0) {
                return;
            }

            if (! Role::where('name', 'Customer')->where('guard_name', 'web')->exists()) {
                app(RolePermissionSeeder::class)->run();
            }
            if (! Category::query()->exists() && ! Tool::query()->exists()) {
                app(FileKaroCatalogSeeder::class)->run();
                app(ImageCatalogSeeder::class)->run();
            }
        });

        $this->info('The database is ready.');

        return self::SUCCESS;
    }
}
