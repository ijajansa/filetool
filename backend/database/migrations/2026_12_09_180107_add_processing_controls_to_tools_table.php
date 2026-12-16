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
            $table->boolean('maintenance_mode')->default(false);
            $table->unsignedSmallInteger('max_upload_mb')->nullable();
            $table->unsignedSmallInteger('max_files')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tools', function (Blueprint $table) {
            $table->dropColumn(['maintenance_mode', 'max_upload_mb', 'max_files']);
        });
    }
};
