<?php

namespace Tests\Feature;

use App\Models\ProcessingJob;
use App\Models\Tool;
use App\Models\User;
use App\Services\PrivacyAnalytics;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_first_party_traffic_keeps_session_source_without_storing_private_urls_or_queries(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, RolePermissionSeeder::class]);
        $this->withCookie(PrivacyAnalytics::COOKIE, (string) Str::uuid());
        $this->get('/?utm_source=secret-company', ['Referer' => 'https://www.google.com/search?q=private-query'])->assertOk();
        $this->get('/tool/merge-pdf?private=secret-file')->assertOk();
        $this->get('/search?q=merge')->assertOk();
        $tool = Tool::where('slug', 'merge-pdf')->firstOrFail();
        $tool->update(['is_private' => true]);

        $customer = User::factory()->create()->assignRole('Customer');
        $this->actingAs($customer)->get('/tool/merge-pdf')->assertOk();
        $this->get('/', ['Sec-GPC' => '1'])->assertOk();
        $this->get('/', ['User-Agent' => 'Googlebot/2.1'])->assertOk();
        $this->get('/', ['Referer' => 'https://www.instagram.com/example'])->assertOk();

        $this->assertDatabaseCount('catalog_traffic', 4);
        $this->assertDatabaseHas('catalog_traffic', ['path' => '/', 'source' => 'search', 'audience' => 'guest', 'page_views' => 1, 'sessions' => 1]);
        $this->assertDatabaseHas('catalog_traffic', ['path' => '/tool/merge-pdf', 'source' => 'search', 'audience' => 'guest', 'page_views' => 1, 'sessions' => 0]);
        $this->assertDatabaseHas('catalog_traffic', ['path' => '/search', 'source' => 'search', 'audience' => 'guest', 'page_views' => 1]);
        $this->assertDatabaseHas('catalog_traffic', ['path' => '/', 'source' => 'social', 'audience' => 'customer', 'page_views' => 1, 'sessions' => 1]);
        $this->assertDatabaseHas('catalog_visits', ['guest_seen' => true, 'customer_seen' => true]);
        $this->assertDatabaseCount('catalog_visits', 1);
    }

    public function test_analytics_filters_by_customer_and_fills_chart_gaps(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Http::fake(['*/internal/operations' => Http::response(['queued_messages' => 2])]);
        $customer = User::factory()->create()->assignRole('Customer');
        $this->actingAs($customer)->withCookie(PrivacyAnalytics::COOKIE, (string) Str::uuid())
            ->get('/?utm_medium=email&utm_campaign=never-stored')->assertOk();
        $this->assertDatabaseHas('catalog_traffic', ['source' => 'email', 'audience' => 'customer']);
        $this->job('SUCCESS', $customer->id);
        $this->job('FAILURE', null);
        $super = User::factory()->create()->assignRole('Super Admin');

        $this->actingAs($super)->get('/admin/analytics?days=7&audience=customer')
            ->assertOk()->assertSeeText('Website traffic')->assertSeeText('Top landing pages')
            ->assertViewHas('series', fn (array $series) => count($series) === 7
                && $series[0]['views'] === null
                && $series[6]['visitors'] === 1 && $series[6]['sessions'] === 1 && $series[6]['successful'] === 1 && $series[6]['failed'] === 0)
            ->assertViewHas('totals', fn (array $totals) => $totals['views'] === 1 && $totals['signups'] === 1 && $totals['jobs'] === 1)
            ->assertViewHas('previous', fn (array $previous) => count($previous) === 7);

        $today = today()->toDateString();
        $this->get('/admin/analytics?from='.$today.'&to='.$today.'&audience=guest')
            ->assertOk()->assertViewHas('series', fn (array $series) => count($series) === 1 && $series[0]['failed'] === 1 && $series[0]['sessions'] === 0);
    }

    public function test_monetization_is_hidden_and_analytics_remains_permissioned(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Http::fake(['*/internal/operations' => Http::response([])]);
        $super = User::factory()->create()->assignRole('Super Admin');
        $finance = User::factory()->create()->assignRole('Finance Manager');

        $this->actingAs($super)->get('/admin/analytics')->assertOk()->assertDontSeeText('Monetization')->assertDontSeeText('Campaign performance');
        $this->get('/admin/monetization')->assertNotFound();
        $this->post('/admin/monetization/ads', ['enabled' => true])->assertNotFound();
        $this->actingAs($finance)->get('/admin/analytics')->assertForbidden();
    }

    public function test_pruning_removes_traffic_totals_beyond_the_retention_period(): void
    {
        $data = ['path' => '/', 'source' => 'direct', 'audience' => 'guest', 'page_views' => 1, 'sessions' => 1];
        DB::table('catalog_traffic')->insert([
            ['day' => today()->subDays(90)->toDateString()] + $data,
            ['day' => today()->subDays(89)->toDateString()] + $data,
        ]);

        $this->artisan('analytics:prune')->assertSuccessful();
        $this->assertDatabaseCount('catalog_traffic', 1);
        $this->assertDatabaseHas('catalog_traffic', ['day' => today()->subDays(89)->toDateString()]);
    }

    private function job(string $status, ?int $customer): void
    {
        ProcessingJob::create([
            'id' => (string) Str::uuid(),
            'tool_name' => 'Merge PDF',
            'operation' => 'merge_pdf',
            'status' => $status,
            'user_id' => $customer,
            'input_count' => 2,
            'input_bytes' => 2048,
        ]);
    }
}
