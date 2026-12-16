<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tool;
use App\Services\CatalogSeo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class CatalogSeoPreviewController extends Controller
{
    private const DRAFT_RULES = [
        'name' => ['nullable', 'string', 'max:255'],
        'slug' => ['nullable', 'string', 'max:255'],
        'description' => ['nullable', 'string'],
        'is_active' => ['required', 'boolean'],
        ...CatalogSeo::OVERRIDE_RULES,
    ];

    public function category(Request $request, ?Category $category = null): JsonResponse
    {
        $category ??= new Category;
        $draft = $request->validate(self::DRAFT_RULES);
        $examples = $category->exists && blank($draft['description'] ?? null)
            ? $category->tools()->publicCatalog()->orderBy('sort_order')->limit(3)->pluck('name')->all()
            : [];

        $category->fill($draft);
        $category->slug = ($draft['slug'] ?? null) ?: Str::slug($draft['name'] ?? '');

        return $this->preview(CatalogSeo::category($category, $examples));
    }

    public function tool(Request $request, ?Tool $tool = null): JsonResponse
    {
        $tool ??= new Tool;
        $draft = $request->validate([
            ...self::DRAFT_RULES,
            'python_task' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'is_private' => ['sometimes', 'boolean'],
        ]);

        $category = isset($draft['category_id']) ? Category::find($draft['category_id']) : null;
        $tool->fill($draft);
        $tool->slug = ($draft['slug'] ?? null) ?: Str::slug($draft['name'] ?? '');

        return $this->preview(CatalogSeo::tool($tool, $category));
    }

    private function preview(array $seo): JsonResponse
    {
        return response()->json(Arr::only($seo, ['title', 'description', 'url', 'canonical']))
            ->header('Cache-Control', 'private, no-store');
    }
}
