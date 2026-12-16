<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use App\Services\BusinessApi;
use Database\Seeders\FileKaroCatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BusinessOperationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const JOB = '87afdcde-1200-43ee-9f1b-335bfb4af421';

    public function test_private_tools_and_signed_jobs_are_restricted_to_the_customer(): void
    {
        $this->seed([RolePermissionSeeder::class, FileKaroCatalogSeeder::class]);
        $tool = Tool::where('slug', 'rotate-pdf')->firstOrFail();
        $tool->update(['is_private' => true, 'max_pdf_pages' => 2, 'operation_defaults' => ['rotation' => 180]]);
        $this->get('/tool/rotate-pdf')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/tool/rotate-pdf');
        $this->postJson('/api/pdf/rotate')->assertForbidden();

        $customer = User::factory()->create()->assignRole('Customer');
        $this->actingAs($customer)->get('/tool/rotate-pdf')->assertOk();

        Http::preventStrayRequests();
        Http::fake([
            '*/api/pdf/rotate?rotation=180' => Http::response(['job_id' => self::JOB, 'message' => 'Accepted']),
            '*/api/pdf/status/'.self::JOB => Http::response(['status' => 'SUCCESS']),
        ]);
        $response = $this->post(route('pdf.web.submit', ['task' => 'rotate_pdf', 'tool' => 'rotate-pdf']), [
            'file' => UploadedFile::fake()->createWithContent('paper.pdf', "%PDF-1.4\n"),
        ])->assertAccepted();
        Http::assertSent(fn ($request) => $request->hasHeader('X-FileTool-Max-Pages', '2'));

        $this->getJson($response->json('status_url'))->assertOk();
        $this->actingAs(User::factory()->create()->assignRole('Customer'))
            ->getJson($response->json('status_url'))->assertForbidden();
    }

    public function test_api_key_quota_blocks_future_reservations_and_revocation_invalidates_the_key(): void
    {
        $this->seed([RolePermissionSeeder::class, FileKaroCatalogSeeder::class]);
        $customer = User::factory()->create()->assignRole('Customer');
        $plan = DB::table('api_plans')->insertGetId(['name' => 'Starter', 'monthly_quota' => 1]);
        $customer->forceFill(['api_plan_id' => $plan])->save();
        $key = $customer->createToken('Business API', ['pdf:process']);
        Http::preventStrayRequests();
        Http::fake(['*/api/pdf/split' => Http::response(['job_id' => self::JOB, 'message' => 'Accepted'])]);

        $this->withToken($key->plainTextToken)->post('/api/pdf/split', [
            'file' => UploadedFile::fake()->createWithContent('test.pdf', "%PDF-1.4\n"),
        ])->assertAccepted();
        $this->assertDatabaseHas('api_usage', ['user_id' => $customer->id, 'period' => BusinessApi::period(), 'jobs' => 1]);
        $this->post('/api/pdf/split', ['file' => UploadedFile::fake()->createWithContent('test.pdf', "%PDF-1.4\n")])->assertTooManyRequests();
        $key->accessToken->delete();
        $this->post('/api/pdf/split')->assertUnauthorized();
        Http::assertSentCount(1);
    }

    public function test_revenue_report_distinguishes_estimates_issued_invoices_and_payments(): void
    {
        config(['monetization.admin_visible' => true]);
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('Super Admin'));
        $customer = User::factory()->create()->assignRole('Customer');
        foreach (['draft' => '80.00', 'issued' => '120.00'] as $state => $amount) {
            $this->post(route('admin.monetization.invoices'), [
                'user_id' => $customer->id,
                'reference' => $state,
                'currency' => 'AED',
                'state' => $state,
                'amount' => $amount,
            ])->assertRedirect()->assertSessionHasNoErrors();
        }
        $invoice = DB::table('api_invoices')->where('state', 'issued')->value('id');
        $this->post(route('admin.monetization.payments'), [
            'api_invoice_id' => $invoice, 'reference' => 'payment-one', 'amount' => '50.00',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('admin.monetization.payments'), [
            'api_invoice_id' => $invoice, 'reference' => 'overpayment', 'amount' => '80.00',
        ])->assertSessionHasErrors('amount');

        $this->get(route('admin.monetization.index'))->assertOk()->assertViewHas('report', fn ($rows) => $rows->first() === [
            'channel' => 'api', 'currency' => 'AED', 'estimated' => 8000, 'confirmed' => 12000, 'received' => 5000,
        ]);
    }

    public function test_affiliate_clicks_are_counted_and_advertisements_respect_the_site_switch(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        $affiliate = DB::table('campaigns')->insertGetId([
            'name' => 'Referral', 'channel' => 'affiliate', 'placement' => 'home',
            'target_url' => 'https://example.test/referral', 'is_active' => true,
        ]);
        DB::table('campaigns')->insert([
            'name' => 'Sponsor ad', 'channel' => 'advertising', 'placement' => 'home',
            'ad_markup' => '<p>Ad network markup</p>', 'is_active' => true,
        ]);

        $this->get('/')->assertDontSeeText('Sponsor ad')->assertSeeText('Referral');
        $this->get(route('affiliate.click', $affiliate))->assertRedirect('https://example.test/referral');
        $this->assertDatabaseHas('campaigns', ['id' => $affiliate, 'clicks' => 1]);
        DB::table('platform_flags')->insert(['name' => 'advertisements', 'enabled' => true]);
        $this->get('/')->assertSee('sandbox="allow-scripts allow-popups"', false);
    }

    public function test_uploads_are_rejected_when_signatures_or_configured_scans_fail(): void
    {
        $this->seed(FileKaroCatalogSeeder::class);
        Http::preventStrayRequests();

        $this->post('/api/pdf/split', [
            'file' => UploadedFile::fake()->create('document.pdf', 1, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $scanner = tempnam(sys_get_temp_dir(), 'filetool-scan-');
        try {
            file_put_contents($scanner, "#!/bin/sh\nexit 1\n");
            chmod($scanner, 0700);
            config(['services.filetool_python.malware_scanner' => $scanner]);

            $this->post('/api/pdf/split', [
                'file' => UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n"),
            ])->assertUnprocessable()->assertJsonPath('errors.file.0', 'The file did not pass the malware scan.');

            file_put_contents($scanner, "#!/bin/sh\nexit 2\n");
            $this->post('/api/pdf/split', [
                'file' => UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n"),
            ])->assertServiceUnavailable();
        } finally {
            unlink($scanner);
        }
        Http::assertNothingSent();
    }

    public function test_adsense_publisher_configuration_renders_the_slot_and_ads_txt(): void
    {
        $this->seed([FileKaroCatalogSeeder::class, RolePermissionSeeder::class]);
        $this->actingAs(User::factory()->create()->assignRole('Super Admin'));

        config(['monetization.admin_visible' => true]);
        $this->post(route('admin.monetization.campaigns'), [
            'channel' => 'advertising', 'name' => 'Homepage slot', 'placement' => 'home', 'is_active' => true,
            'adsense_client' => 'ca-pub-1234567890123456', 'adsense_slot' => '9001',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/ads.txt')->assertOk()->assertSeeText('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
        $this->get('/')->assertDontSee('data-ad-slot="9001"', false);
        $this->post(route('admin.monetization.ads'), ['enabled' => true])->assertRedirect();
        $this->get('/')->assertSee('data-ad-slot="9001"', false)->assertSee('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js', false);
    }

    public function test_production_requests_require_https_and_emit_hsts(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('http://localhost/robots.txt')->assertStatus(426);
        $this->get('https://localhost/robots.txt')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
