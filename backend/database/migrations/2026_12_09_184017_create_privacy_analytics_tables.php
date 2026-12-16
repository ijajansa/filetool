<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_visits', function (Blueprint $table) {
            $table->date('day');
            $table->char('visitor', 64);
            $table->string('device', 16);
            $table->string('browser', 16);
            $table->char('country', 2)->nullable();
            $table->primary(['day', 'visitor']);
        });
        Schema::create('campaign_daily_metrics', function (Blueprint $table) {
            $table->date('day');
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->primary(['day', 'campaign_id']);
        });
        Schema::create('campaign_impressions', function (Blueprint $table) {
            $table->date('day');
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->char('visitor', 64);
            $table->primary(['day', 'campaign_id', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_impressions');
        Schema::dropIfExists('campaign_daily_metrics');
        Schema::dropIfExists('catalog_visits');
    }
};
