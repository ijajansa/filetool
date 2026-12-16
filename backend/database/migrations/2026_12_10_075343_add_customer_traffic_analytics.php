<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog_visits', function (Blueprint $table): void {
            $table->boolean('guest_seen')->default(false);
            $table->boolean('customer_seen')->default(false);
        });
        Schema::create('catalog_traffic', function (Blueprint $table): void {
            $table->date('day');
            $table->string('path', 255);
            $table->string('source', 16);
            $table->string('audience', 8);
            $table->unsignedBigInteger('page_views')->default(0);
            $table->unsignedBigInteger('sessions')->default(0);
            $table->primary(['day', 'path', 'source', 'audience']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_traffic');
        Schema::table('catalog_visits', function (Blueprint $table): void {
            $table->dropColumn(['guest_seen', 'customer_seen']);
        });
    }
};
