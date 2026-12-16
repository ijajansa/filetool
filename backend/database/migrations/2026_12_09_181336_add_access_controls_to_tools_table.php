<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $table->boolean('is_private')->default(false);
            $table->boolean('allow_guests')->default(true);
            $table->unsignedInteger('max_pdf_pages')->nullable();
            $table->string('allowed_formats', 100)->nullable();
            $table->json('operation_defaults')->nullable();
            $table->unsignedSmallInteger('requests_per_minute')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $table->dropColumn(['is_private', 'allow_guests', 'max_pdf_pages', 'allowed_formats', 'operation_defaults', 'requests_per_minute']);
        });
    }
};
