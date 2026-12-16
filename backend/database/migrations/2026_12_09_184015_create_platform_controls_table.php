<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_controls', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('pdf_enabled')->default(true);
            $table->boolean('image_enabled')->default(true);
            $table->boolean('guest_enabled')->default(true);
            $table->boolean('registration_enabled')->default(true);
            $table->boolean('api_enabled')->default(true);
            $table->boolean('emergency_maintenance')->default(false);
            $table->unsignedSmallInteger('max_upload_mb')->default(50);
            $table->unsignedInteger('max_active_jobs')->nullable();
            $table->unsignedSmallInteger('retention_hours');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_controls');
    }
};
