<?php

namespace Tests\Feature;

use App\Models\ProcessingJob;
use App\Models\User;
use App\Services\PrivacyAnalytics;
use App\Services\SystemControls;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformControlsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const JOB = '1970f8e6-09db-49af-be8d-4ec4f9398b31';

    public function test_super_admin_controls_disable_registration_image_tools_and_emergency_processing(): void
    {
        $this->seed([RolePermissionSeeder::class, FileKaroCatalogSeeder::class]);
        $admin = User::factory()->create()->assignRole('Admin');
        $super = User::factory()->create()->assignRole('Super Admin');
        $settings = SystemControls::current() + ['ads_enabled' => false];

        Http::preventStrayRequests();
        $this->actingAs($admin)->patch(route('admin.system.update'), $settings)->assertForbidden();
        $this->actingAs($super)->patch(route('admin.system.update'), [
            ...$settings, 'registration_enabled' => false, 'image_enabled' => false,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson('/api/pdf/to-images')->assertServiceUnavailable();
        $this->postJson('/api/pdf/split')->assertUnprocessable();

        $this->actingAs($super)->patch(route('admin.system.update'), [
            ...$settings, 'emergency_maintenance' => true,
        ])->assertRedirect();
        $this->get('/')->assertServiceUnavailable();
        $this->postJson('/api/pdf/split')->assertServiceUnavailable();
        Http::assertNothingSent();
    }

    public function test_registration_history_and_session_revocation_are_customer_controlled(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->post(route('customer.register.submit'), [
            'name' => 'New Customer', 'email' => 'new@example.test',
            'password' => 'long-password-fixture', 'password_confirmation' => 'long-password-fixture',
        ])->assertRedirect(route('customer.account'));
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Customer'));
        $this->get(route('customer.account'))->assertOk()->assertSeeText('Enable history to see new jobs here.');

        $this->patch(route('customer.account.preferences'), ['keep_processing_history' => true])->assertRedirect();
        $job = ProcessingJob::create([
            'id' => self::JOB, 'operation' => 'merge_pdf', 'tool_name' => 'Personal job',
            'input_count' => 2, 'input_bytes' => 100, 'status' => 'SUCCESS', 'user_id' => $user->id,
            'show_in_customer_history' => true,
        ]);
        $this->get(route('customer.account'))->assertSeeText('Personal job');
        $this->patch(route('customer.account.preferences'), ['keep_processing_history' => false])->assertRedirect();
        $this->assertFalse($job->fresh()->show_in_customer_history);

        $another = User::factory()->create();
        $ownSession = Str::random(40);
        $anotherSession = Str::random(40);
        DB::table('sessions')->insert([
            ['id' => $ownSession, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp],
            ['id' => $anotherSession, 'user_id' => $another->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ]);
        config(['session.driver' => 'database']);
        $this->delete(route('customer.account.session.revoke', $anotherSession))->assertNotFound();
        $this->delete(route('customer.account.session.revoke', $ownSession))->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => $ownSession]);
        $this->assertDatabaseHas('sessions', ['id' => $anotherSession]);
    }

    public function test_global_upload_and_active_job_limits_are_enforced_before_dispatch(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        DB::table('platform_controls')->insert([
            'id' => 1, 'max_upload_mb' => 1, 'max_active_jobs' => 1, 'retention_hours' => 24,
        ]);
        ProcessingJob::create([
            'id' => self::JOB, 'operation' => 'split_pdf', 'tool_name' => 'Split PDF',
            'input_count' => 1, 'input_bytes' => 1024, 'status' => 'PENDING',
        ]);
        Http::preventStrayRequests();
        $this->post('/api/pdf/split', ['file' => UploadedFile::fake()->createWithContent('source.pdf', "%PDF-1.4\n")->size(1025)])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post('/api/pdf/split', ['file' => UploadedFile::fake()->createWithContent('source.pdf', "%PDF-1.4\n")])
            ->assertTooManyRequests();
        Http::assertNothingSent();
    }

    public function test_analytics_deduplicates_visitors_and_impressions_and_honors_opt_outs(): void
    {
        $visitor = (string) Str::uuid();
        $this->withCookie(PrivacyAnalytics::COOKIE, $visitor)->get('/', ['User-Agent' => 'Mozilla Chrome/123 Mobile'])->assertOk();
        $this->get('/')->assertOk();
        $this->withCookie(PrivacyAnalytics::COOKIE, (string) Str::uuid())->get('/', ['Sec-GPC' => '1'])->assertOk();
        $this->assertDatabaseCount('catalog_visits', 1);
        $this->assertDatabaseHas('catalog_visits', ['browser' => 'Chrome', 'device' => 'Mobile', 'country' => null]);

        $campaign = DB::table('campaigns')->insertGetId([
            'channel' => 'sponsorship', 'name' => 'Example sponsor', 'target_url' => 'https://example.test',
            'placement' => 'home', 'is_active' => true,
        ]);
        $impression = URL::temporarySignedRoute('analytics.impression', now()->addMinutes(10), compact('campaign'), absolute: false);
        $this->withCookie(PrivacyAnalytics::COOKIE, $visitor)->post($impression)->assertNoContent();
        $this->post($impression)->assertNoContent();
        $this->get(route('sponsor.click', $campaign))->assertRedirect('https://example.test');
        $this->assertDatabaseHas('campaign_daily_metrics', ['campaign_id' => $campaign, 'impressions' => 1, 'clicks' => 1]);
    }

    public function test_finance_and_support_roles_have_distinct_permissions(): void
    {
        config(['monetization.admin_visible' => true]);
        $this->seed(RolePermissionSeeder::class);
        $finance = User::factory()->create()->assignRole('Finance Manager');
        $support = User::factory()->create()->assignRole('Support');
        $this->actingAs($finance)->get('/admin/monetization')->assertOk();
        $this->get('/admin/customers')->assertForbidden();
        $this->get('/admin/system')->assertForbidden();
        $this->actingAs($support)->get('/admin/jobs')->assertOk();
        $this->get('/admin/monetization')->assertForbidden();
        $this->patch(route('admin.people.update', $finance), ['role' => 'Super Admin'])->assertForbidden();

        $super = User::factory()->create()->assignRole('Super Admin');
        $this->actingAs($super)->patch(route('admin.people.update', $support), [
            'role' => 'Admin',
            'permission_overrides' => ['tools.view'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($support->fresh())->get('/admin/tools')->assertOk();
        $this->get('/admin/customers')->assertForbidden();
        $this->get('/admin/system')->assertForbidden();
    }
}
