<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('monthly_quota');
            $table->boolean('is_active')->default(true);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('api_plan_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::create('api_usage', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period');
            $table->unsignedInteger('jobs')->default(0);
            $table->primary(['user_id', 'period']);
        });
        Schema::create('affiliate_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20)->index();
            $table->string('name');
            $table->string('placement', 20);
            $table->foreignId('affiliate_partner_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_url', 2048)->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->text('ad_markup')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedBigInteger('clicks')->default(0);
        });
        Schema::create('platform_flags', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->boolean('enabled')->default(false);
        });
        Schema::create('api_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('reference')->unique();
            $table->string('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->string('state', 15);
            $table->timestamp('created_at');
        });
        Schema::create('api_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_invoice_id')->constrained();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->timestamp('received_at');
        });
        Schema::create('revenue_entries', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->string('state', 15);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['revenue_entries', 'api_payments', 'api_invoices', 'platform_flags', 'campaigns', 'affiliate_partners', 'api_usage'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('api_plan_id');
        });
        Schema::dropIfExists('api_plans');
    }
};
