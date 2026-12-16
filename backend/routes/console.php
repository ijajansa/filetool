<?php

use App\Services\PythonService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('jobs:sync-status')->everyMinute()->withoutOverlapping();

Artisan::command('files:cleanup', function (PythonService $service) {
    $removed = $service->cleanup();
    if ($removed > 0) {
        DB::table('administrative_audits')->insert([
            'actor_id' => null,
            'event' => 'files.cleanup',
            'subject' => (string) $removed,
            'created_at' => now(),
        ]);
    }
    $this->info('Expired file sets removed: '.$removed);
})->purpose('Remove expired processing files');

Schedule::command('files:cleanup')->hourly()->withoutOverlapping();

Artisan::command('analytics:prune', function () {
    $cutoff = today()->subDays(89)->toDateString();
    $visits = DB::table('catalog_visits')->where('day', '<', $cutoff)->delete();
    $traffic = DB::table('catalog_traffic')->where('day', '<', $cutoff)->delete();
    $impressions = DB::table('campaign_impressions')->where('day', '<', $cutoff)->delete();
    $this->info("Pruned {$visits} visitor records, {$traffic} traffic totals, and {$impressions} impression markers.");
})->purpose('Prune pseudonymous analytics records older than 90 days');

Schedule::command('analytics:prune')->daily()->withoutOverlapping();
