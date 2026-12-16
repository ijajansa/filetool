<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable();
        });

        Schema::create('blocked_addresses', function (Blueprint $table) {
            $table->string('address_key', 32)->primary();
            $table->string('address', 45);
            $table->timestamp('created_at');
        });

        Schema::create('administrative_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('event', 80);
            $table->string('subject', 100);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrative_audits');
        Schema::dropIfExists('blocked_addresses');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('blocked_at');
        });
    }
};
