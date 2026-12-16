<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('keep_processing_history')->default(false);
        });

        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->boolean('show_in_customer_history')->default(false);
            $table->unsignedBigInteger('processing_ms')->nullable();
            $table->unsignedBigInteger('queue_wait_ms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('processing_jobs', function (Blueprint $table) {
            $table->dropColumn(['show_in_customer_history', 'processing_ms', 'queue_wait_ms']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('keep_processing_history');
        });
    }
};
