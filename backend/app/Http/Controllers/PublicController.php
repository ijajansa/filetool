<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tool;
use App\Services\CatalogSeo;
use App\Services\CodeTools;
use App\Services\ProcessingTools;
use App\Services\SystemControls;
use App\Services\WebsiteSettings;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicController extends Controller
{
    public function home(): View
    {
        $categories = Category::where('is_active', true)
            ->withCount([
                'tools' => function ($query) {
                    $query->publicCatalog();
                },
            ])
            ->orderBy('sort_order')
            ->get();

        $featuredTools = Tool::publicCatalog()
            ->where('is_featured', true)
            ->whereRelation('category', 'is_active', true)
            ->with('category')
            ->orderBy('sort_order')
            ->get();

        $website = WebsiteSettings::current();
        $seo = CatalogSeo::page($website['home_title'], $website['description'], CatalogSeo::url('home'));

        $campaigns = $this->campaigns('home');

        return view('public.home', compact('categories', 'featuredTools', 'seo', 'campaigns', 'website'));
    }

    public function tools(): View
    {
        $categories = Category::where('is_active', true)
            ->with(['tools' => function (HasMany $tools): void {
                $tools->chaperone('category')->indexableCatalog()
                    ->orderBy('sort_order')->orderBy('name')->orderBy('id');
            }])
            ->orderBy('sort_order')->orderBy('name')->orderBy('id')
            ->get()
            ->filter(fn (Category $category): bool => $category->tools->isNotEmpty());

        $tools = $categories->flatMap(fn (Category $category) => $category->tools)->values();
        $seo = CatalogSeo::directory($tools);

        return view('public.tools.index', compact('categories', 'seo'));
    }

    public function category(string $slug): View
    {
        $category = Category::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $tools = $category->tools()
            ->publicCatalog()
            ->with('category')
            ->orderBy('sort_order')
            ->get();

        $seo = CatalogSeo::category($category, $tools->take(3)->pluck('name')->all());
        $description = $seo['intro'];

        return view('public.categories.show', compact('category', 'tools', 'description', 'seo'));
    }

    public function tool(string $slug): View|RedirectResponse
    {
        $tool = Tool::where('slug', $slug)
            ->where('is_active', true)
            ->whereRelation('category', 'is_active', true)
            ->with('category')
            ->firstOrFail();

        abort_if($tool->is_private && ! $tool->permits(request()->user()), 404);
        $operation = ProcessingTools::OPERATIONS[$tool->python_task] ?? null;
        $platform = SystemControls::current();
        $unavailable = SystemControls::unavailable($platform, $tool->python_task ?? '');
        $requiresSignIn = ! $tool->permits(request()->user()) || (! $platform['guest_enabled'] && ! request()->user());
        $limits = $operation ? ProcessingTools::uploadLimits($tool, $operation, $platform['max_upload_mb']) : null;
        if ($tool->slug === 'images-to-pdf' && $tool->python_task === 'images_to_pdf' && ($replacement = Tool::imagePdfReplacement())) {
            abort_unless($replacement->is_active && $replacement->category?->is_active && ! $replacement->is_private, 404);

            return redirect()->route('tool.show', ['slug' => $replacement->slug], 301);
        }

        if ($tool->processing_type === 'calculator') {
            $requiresSignIn = ! $tool->permits(request()->user());
            $seo = CatalogSeo::tool($tool, $tool->category);
            $guide = $seo['guide'];
            $description = $seo['intro'];
            $calculator = $guide;
            $relatedTools = Tool::publicCatalog()
                ->where('category_id', $tool->category_id)
                ->where('id', '!=', $tool->id)
                ->with('category')
                ->orderBy('sort_order')
                ->limit(6)
                ->get();
            $campaigns = $tool->is_private ? collect() : $this->campaigns('tool');

            return view('public.calculators.show', compact(
                'tool', 'seo', 'guide', 'calculator', 'description', 'relatedTools', 'campaigns', 'requiresSignIn',
            ));
        }

        if (isset(CodeTools::OPERATIONS[$tool->python_task])) {
            $seo = CatalogSeo::tool($tool, $tool->category);
            $guide = $seo['guide'];
            $description = $seo['intro'];
            $relatedTasks = $guide['related'] ?? [];
            $relatedTools = $relatedTasks === [] ? collect() : Tool::publicCatalog()
                ->whereRelation('category', 'is_active', true)
                ->whereIn('python_task', $relatedTasks)
                ->with('category')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->unique('python_task')
                ->sortBy(fn (Tool $related): int => array_search($related->python_task, $relatedTasks, true));
            $campaigns = $tool->is_private ? collect() : $this->campaigns('tool');

            return view('public.code-tools.show', compact(
                'tool', 'seo', 'guide', 'description', 'relatedTools', 'campaigns', 'unavailable', 'requiresSignIn',
            ));
        }

        $seo = CatalogSeo::tool($tool, $tool->category);
        $family = ProcessingTools::family($tool->python_task ?? '');
        $guide = $seo['guide'];
        $description = $seo['intro'];
        $relatedTasks = $guide['related'] ?? [];
        $relatedTools = $relatedTasks === [] ? collect() : Tool::publicCatalog()
            ->whereRelation('category', 'is_active', true)
            ->whereIn('python_task', $relatedTasks)
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('python_task')
            ->sortBy(fn (Tool $related) => array_search($related->python_task, $relatedTasks, true));

        $campaigns = $tool->is_private ? collect() : $this->campaigns('tool');

        return view('public.tools.show', compact('tool', 'operation', 'family', 'limits', 'guide', 'description', 'relatedTools', 'seo', 'campaigns', 'unavailable', 'requiresSignIn'));
    }

    public function search(Request $request): View
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $search = trim($request->q);

        $tools = Tool::publicCatalog()
            ->whereRelation('category', 'is_active', true)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    });
            })
            ->with('category')
            ->orderBy('sort_order')
            ->paginate(12)
            ->withQueryString();

        $seo = CatalogSeo::page('Search Online Tools and Calculators', 'Find document converters, PDF and image tools, code formatters, or calculators for dates, percentages, tax, loans, and interest on '.WebsiteSettings::current()['name'].'.');

        return view('public.search', compact('tools', 'search', 'seo'));
    }

    public function brandingAsset(string $asset): BinaryFileResponse
    {
        $website = WebsiteSettings::current();
        abort_unless(in_array($asset, [$website['logo'], $website['favicon']], true), 404);
        $path = Storage::disk('local')->path(WebsiteSettings::ASSET_DIRECTORY.'/'.$asset);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => WebsiteSettings::ASSET_TYPES[pathinfo($asset, PATHINFO_EXTENSION)],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function about(): View
    {
        return view('public.about', [
            'website' => WebsiteSettings::current(),
            'seo' => CatalogSeo::about(),
        ]);
    }

    public function contact(): View
    {
        $website = WebsiteSettings::current();
        $hasContact = WebsiteSettings::hasContact($website);
        $seo = CatalogSeo::page('Contact Us', $website['contact_intro'], $hasContact ? CatalogSeo::url('website.contact') : null);

        return view('public.contact', compact('website', 'hasContact', 'seo'));
    }

    public function legal(string $page): View
    {
        $website = WebsiteSettings::current();
        abort_unless($website[$page.'_published'], 404);
        $title = $website[$page.'_title'];
        $body = preg_replace('/^(## [^\r\n]+)\R(?!\R)/m', "$1\n\n", $website[$page.'_body']);
        $blocks = preg_split('/\R[ \t]*\R/', $body, -1, PREG_SPLIT_NO_EMPTY);
        $seo = CatalogSeo::page($title, $website[$page.'_description'], CatalogSeo::url('website.'.$page));

        return view('public.legal', compact('website', 'title', 'blocks', 'seo'));
    }

    public function sitemap(): Response
    {
        $urls = [CatalogSeo::url('home'), CatalogSeo::url('tools.index'), CatalogSeo::url('website.about')];
        $website = WebsiteSettings::current();
        foreach (['contact' => WebsiteSettings::hasContact($website), 'privacy' => $website['privacy_published'], 'terms' => $website['terms_published']] as $page => $published) {
            if ($published) {
                $urls[] = CatalogSeo::url('website.'.$page);
            }
        }

        foreach (Category::where('is_active', true)->orderBy('id')->pluck('slug') as $slug) {
            $urls[] = CatalogSeo::url('category.show', ['slug' => $slug]);
        }

        foreach (Tool::indexableCatalog()
            ->whereRelation('category', 'is_active', true)
            ->orderBy('id')->pluck('slug') as $slug) {
            $urls[] = CatalogSeo::url('tool.show', ['slug' => $slug]);
        }

        return response()->view('public.sitemap', compact('urls'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $sitemap = CatalogSeo::url('sitemap');

        return response("User-agent: *\nAllow: /\n\nSitemap: {$sitemap}\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function campaigns(string $placement): Collection
    {
        $ads = (bool) DB::table('platform_flags')->where('name', 'advertisements')->value('enabled');

        return DB::table('campaigns')->where('placement', $placement)->where('is_active', true)
            ->when(! $ads, fn ($query) => $query->where('channel', '!=', 'advertising'))
            ->orderBy('id')->limit(5)->get();
    }
}
