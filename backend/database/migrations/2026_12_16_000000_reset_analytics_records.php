<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Start analytics collection from zero while preserving campaigns and business data.
        foreach ([
            'campaign_impressions',
            'campaign_daily_metrics',
            'catalog_traffic',
            'catalog_visits',
            'daily_visits',
        ] as $table) {
            DB::table($table)->delete();
        }
    }

    public function down(): void
    {
        // Deleted analytics records cannot be restored.
    }
};
