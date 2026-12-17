<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CatalogSeoPreviewController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MonetizationController;
use App\Http\Controllers\Admin\ProcessingJobController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\StaffAccessController;
use App\Http\Controllers\Admin\SystemControlController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\WebsiteSettingsController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CodeToolsController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerSessionController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\MonetizationAccess;
use App\Http\Middleware\TrackCatalogVisits;
use App\Services\ImageTools;
use App\Services\PdfTools;
use App\Services\WebsiteSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(TrackCatalogVisits::class)->group(function () {
    Route::get('/', [PublicController::class, 'home'])->name('home');

    Route::get('/tools', [PublicController::class, 'tools'])->name('tools.index');

    Route::get('/category/{slug}', [PublicController::class, 'category'])
        ->name('category.show');

    Route::get('/tool/{slug}', [PublicController::class, 'tool'])
        ->name('tool.show');

    Route::get('/about', [PublicController::class, 'about'])->name('website.about');
    Route::get('/contact', [PublicController::class, 'contact'])->name('website.contact');
    Route::get('/privacy-policy', [PublicController::class, 'legal'])->defaults('page', 'privacy')->name('website.privacy');
    Route::get('/terms', [PublicController::class, 'legal'])->defaults('page', 'terms')->name('website.terms');

    Route::get('/search', [PublicController::class, 'search'])
        ->name('search');
});

Route::get('/website-assets/{asset}', [PublicController::class, 'brandingAsset'])
    ->where('asset', WebsiteSettings::ASSET_PATTERN)->name('website.asset');

Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::post('/tool/{slug}/format', [CodeToolsController::class, 'process'])
    ->middleware('throttle:30,1')->name('code-tools.process');
Route::get('/affiliate/{campaign}', [CampaignController::class, 'affiliate'])->whereNumber('campaign')->middleware('throttle:60,1')->name('affiliate.click');
Route::get('/sponsor/{campaign}', [CampaignController::class, 'affiliate'])->whereNumber('campaign')->middleware('throttle:60,1')->name('sponsor.click');
Route::post('/analytics/placement/{campaign}', [CampaignController::class, 'impression'])->whereNumber('campaign')
    ->middleware(['signed:relative', 'throttle:120,1'])->name('analytics.impression');
Route::get('/ads.txt', [CampaignController::class, 'adsTxt'])->name('advertising.ads-txt');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('robots');

foreach (['pdf' => PdfTools::OPERATIONS, 'image' => ImageTools::OPERATIONS] as $family => $operations) {
    Route::prefix('process/'.$family)->name($family.'.web.')->group(function () use ($operations): void {
        Route::post('/{task}', [PdfController::class, 'submit'])
            ->whereIn('task', array_keys($operations))->name('submit');
        Route::get('/status/{jobId}', [PdfController::class, 'status'])
            ->whereUuid('jobId')->middleware('signed:relative')->name('status');
        Route::get('/download/{jobId}/{task}', [PdfController::class, 'download'])
            ->whereUuid('jobId')->whereIn('task', array_keys($operations))
            ->middleware('signed:relative')->name('download');
    });
}

Route::get('/process/image/preview/{jobId}/{page}', [PdfController::class, 'preview'])
    ->whereUuid('jobId')->whereNumber('page')->middleware('signed:relative')->name('image.web.preview');

Route::get('/account/sign-in', [CustomerSessionController::class, 'create'])->middleware('guest')->name('customer.login');
Route::post('/account/sign-in', [CustomerSessionController::class, 'store'])->middleware(['guest', 'throttle:10,1'])->name('customer.login.submit');
Route::post('/account/sign-out', [CustomerSessionController::class, 'destroy'])->middleware('auth')->name('customer.logout');
Route::middleware('guest')->group(function () {
    Route::get('/account/register', [CustomerAccountController::class, 'registration'])->name('customer.register');
    Route::post('/account/register', [CustomerAccountController::class, 'register'])->middleware('throttle:6,1')->name('customer.register.submit');
});
Route::prefix('account')->name('customer.account')->middleware(['auth', 'role:Customer'])->group(function () {
    Route::get('/', [CustomerAccountController::class, 'index']);
    Route::patch('/', [CustomerAccountController::class, 'update'])->name('.update');
    Route::patch('/preferences', [CustomerAccountController::class, 'preferences'])->name('.preferences');
    Route::delete('/sessions/{session}', [CustomerAccountController::class, 'revokeSession'])
        ->where('session', '[A-Za-z0-9]{40}')->name('.session.revoke');
    Route::post('/keys', [CustomerAccountController::class, 'issueKey'])->middleware('throttle:10,1')->name('.key.issue');
    Route::delete('/keys/{key}', [CustomerAccountController::class, 'revokeKey'])->whereNumber('key')->name('.key.revoke');
});

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login.submit');
    });

    Route::middleware(['auth', 'admin.access'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/jobs', [ProcessingJobController::class, 'index'])
            ->middleware('permission:jobs.view')
            ->name('jobs.index');

        Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:users.view')->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:users.create')->name('customers.store');
        Route::middleware('permission:users.update')->group(function () {
            Route::patch('/customers/{customer}', [CustomerController::class, 'access'])->name('customers.access');
            Route::post('/customers/{customer}/key', [CustomerController::class, 'issueKey'])->name('customers.key');
            Route::delete('/customers/{customer}/keys', [CustomerController::class, 'revokeKeys'])->name('customers.revoke');
            Route::delete('/customers/{customer}/keys/{key}', [CustomerController::class, 'revokeKey'])
                ->whereNumber('key')->name('customers.revoke-key');
            Route::post('/blocked-addresses', [CustomerController::class, 'blockAddress'])->name('customers.address-block');
            Route::delete('/blocked-addresses/{address}', [CustomerController::class, 'unblockAddress'])->name('customers.address-unblock');
        });

        Route::get('/analytics', [AnalyticsController::class, 'index'])->middleware('permission:reports.view')->name('analytics.index');
        Route::middleware('role:Super Admin')->group(function () {
            Route::get('/website-settings', [WebsiteSettingsController::class, 'index'])->name('website.index');
            Route::patch('/website-settings', [WebsiteSettingsController::class, 'update'])->name('website.update');
            Route::get('/system', [SystemControlController::class, 'index'])->name('system.index');
            Route::patch('/system', [SystemControlController::class, 'update'])->name('system.update');
            Route::post('/system/workers', [SystemControlController::class, 'workers'])->name('system.workers');
            Route::get('/system/people', [StaffAccessController::class, 'index'])->name('people.index');
            Route::patch('/system/people/{staff}', [StaffAccessController::class, 'update'])->name('people.update');
        });

        Route::view('/workspace', 'admin.workspace')->name('workspace');
        Route::middleware(MonetizationAccess::class)->group(function () {
            Route::get('/monetization', [MonetizationController::class, 'index'])
                ->middleware('permission:revenue.view|advertisements.manage')->name('monetization.index');
            Route::middleware('role:Super Admin')->post('/monetization/ads', [MonetizationController::class, 'ads'])->name('monetization.ads');
            Route::middleware('permission:advertisements.manage')->group(function () {
                Route::post('/monetization/partners', [MonetizationController::class, 'partner'])->name('monetization.partners');
                Route::post('/monetization/campaigns', [MonetizationController::class, 'campaign'])->name('monetization.campaigns');
            });
            Route::middleware('permission:billing.manage')->group(function () {
                Route::post('/monetization/plans', [MonetizationController::class, 'plan'])->name('monetization.plans');
                Route::post('/monetization/invoices', [MonetizationController::class, 'invoice'])->name('monetization.invoices');
                Route::patch('/monetization/invoices/{invoice}/issue', [MonetizationController::class, 'issueInvoice'])->whereNumber('invoice')->name('monetization.invoices.issue');
                Route::post('/monetization/payments', [MonetizationController::class, 'payment'])->name('monetization.payments');
                Route::post('/monetization/revenue', [MonetizationController::class, 'revenue'])->name('monetization.revenue');
            });
        });

        // Category Management
        Route::middleware('permission:categories.view')->group(function () {
            Route::get('/categories', [CategoryController::class, 'index'])
                ->name('categories.index');
        });

        Route::middleware('permission:categories.create')->group(function () {
            Route::get('/categories/create', [CategoryController::class, 'create'])
                ->name('categories.create');

            Route::post('/categories', [CategoryController::class, 'store'])
                ->name('categories.store');

            Route::post('/categories/seo-preview', [CatalogSeoPreviewController::class, 'category'])
                ->name('categories.seo-preview.create');
        });

        Route::middleware('permission:categories.update')->group(function () {
            Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
                ->name('categories.edit');

            Route::put('/categories/{category}', [CategoryController::class, 'update'])
                ->name('categories.update');

            Route::patch('/categories/{category}/status', [CategoryController::class, 'toggleStatus'])
                ->name('categories.toggle');

            Route::post('/categories/{category}/seo-preview', [CatalogSeoPreviewController::class, 'category'])
                ->name('categories.seo-preview.update');
        });

        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:categories.delete')
            ->name('categories.destroy');

        // Tool Management
        Route::middleware('permission:tools.view')->group(function () {
            Route::get('/tools', [ToolController::class, 'index'])
                ->name('tools.index');
        });

        Route::middleware('permission:tools.create')->group(function () {
            Route::get('/tools/create', [ToolController::class, 'create'])
                ->name('tools.create');

            Route::post('/tools', [ToolController::class, 'store'])
                ->name('tools.store');

            Route::post('/tools/seo-preview', [CatalogSeoPreviewController::class, 'tool'])
                ->name('tools.seo-preview.create');
        });

        Route::middleware('permission:tools.update')->group(function () {
            Route::get('/tools/{tool}/edit', [ToolController::class, 'edit'])
                ->name('tools.edit');

            Route::put('/tools/{tool}', [ToolController::class, 'update'])
                ->name('tools.update');

            Route::patch('/tools/{tool}/status', [ToolController::class, 'toggleStatus'])
                ->name('tools.toggle');

            Route::patch('/tools/{tool}/featured', [ToolController::class, 'toggleFeatured'])
                ->name('tools.featured');

            Route::post('/tools/{tool}/seo-preview', [CatalogSeoPreviewController::class, 'tool'])
                ->name('tools.seo-preview.update');
        });

        Route::delete('/tools/{tool}', [ToolController::class, 'destroy'])
            ->middleware('permission:tools.delete')
            ->name('tools.destroy');
    });
});
