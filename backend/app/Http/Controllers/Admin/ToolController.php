<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tool;
use App\Services\AccessAdministration;
use App\Services\CatalogSeo;
use App\Services\ProcessingTools;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ToolController extends Controller
{
    public function index(Request $request)
    {
        $tools = Tool::with('category')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->category_id, function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('sort_order')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.tools.index', compact('tools', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.tools.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            ...CatalogSeo::OVERRIDE_RULES,
            ...$this->processingRules($request),
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:255'],
            'processing_type' => ['nullable', 'string', 'max:255'],
            'python_task' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $validated = $this->normalizeControls($validated);
        $validated['slug'] = ($validated['slug'] ?? null)
            ?: Str::slug($validated['name']);

        $request->merge(['slug' => $validated['slug']]);

        $request->validate([
            'slug' => ['required', 'string', 'max:255', 'unique:tools,slug'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $tool = Tool::create($validated);
        AccessAdministration::audit($request, 'tool.created', $tool->id);

        return redirect()
            ->route('admin.tools.index')
            ->with('success', 'Tool created successfully.');
    }

    public function edit(Tool $tool)
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.tools.edit', compact('tool', 'categories'));
    }

    public function update(Request $request, Tool $tool)
    {
        $validated = $request->validate([
            ...CatalogSeo::OVERRIDE_RULES,
            ...$this->processingRules($request),
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:255'],
            'processing_type' => ['nullable', 'string', 'max:255'],
            'python_task' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $validated = $this->normalizeControls($validated);
        $validated['slug'] = ($validated['slug'] ?? null)
            ?: Str::slug($validated['name']);

        $request->merge(['slug' => $validated['slug']]);

        $request->validate([
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tools', 'slug')->ignore($tool->id),
            ],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $tool->update($validated);
        AccessAdministration::audit($request, 'tool.updated', $tool->id);

        return redirect()
            ->route('admin.tools.index')
            ->with('success', 'Tool updated successfully.');
    }

    public function toggleStatus(Request $request, Tool $tool)
    {
        $tool->update([
            'is_active' => ! $tool->is_active,
        ]);
        AccessAdministration::audit($request, $tool->is_active ? 'tool.enabled' : 'tool.disabled', $tool->id);

        return back()->with('success', 'Tool status updated.');
    }

    public function toggleFeatured(Tool $tool)
    {
        $tool->update([
            'is_featured' => ! $tool->is_featured,
        ]);

        return back()->with('success', 'Tool featured status updated.');
    }

    public function destroy(Tool $tool)
    {
        $tool->delete();

        return back()->with('success', 'Tool deleted successfully.');
    }

    private function processingRules(Request $request): array
    {
        $task = $request->input('python_task');
        $operation = is_string($task) ? (ProcessingTools::OPERATIONS[$task] ?? null) : null;
        [$minimum, $maximum] = $operation['multiple'] ?? [1, $operation ? 1 : null];

        return [
            'is_private' => ['sometimes', 'boolean'],
            'allow_guests' => ['sometimes', 'boolean'],
            'max_pdf_pages' => ['nullable', 'integer', 'between:1,100000'],
            'requests_per_minute' => ['nullable', 'integer', 'between:1,300'],
            'allowed_formats' => ['nullable', 'string', 'max:100'],
            'operation_defaults' => ['nullable', 'json', 'max:2000'],
            'maintenance_mode' => ['sometimes', 'boolean'],
            'max_upload_mb' => ['nullable', 'integer', 'between:1,'.(ProcessingTools::family(is_string($task) ? $task : '') === 'image' ? 25 : 50)],
            'max_files' => ['nullable', 'integer', 'between:'.$minimum.','.($maximum ?? 100)],
        ];
    }

    private function normalizeControls(array $values): array
    {
        $task = $values['python_task'] ?? '';
        $operation = ProcessingTools::OPERATIONS[$task] ?? [];
        if (filled($values['allowed_formats'] ?? null)) {
            $formats = array_unique(array_map(
                fn (string $format) => strtolower(trim($format)),
                explode(',', $values['allowed_formats']),
            ));
            if (array_diff($formats, explode(',', ProcessingTools::extensions($task))) !== []) {
                throw ValidationException::withMessages([
                    'allowed_formats' => 'Choose formats supported by the selected processing operation.',
                ]);
            }
            $values['allowed_formats'] = implode(',', $formats);
        }
        if (filled($values['operation_defaults'] ?? null)) {
            $defaults = json_decode($values['operation_defaults'], true);
            $keys = $task === 'add_watermark'
                ? ['opacity', 'rotation', 'position'] : ($operation['defaults'] ?? $operation['query'] ?? []);
            if (! is_array($defaults) || array_diff(array_keys($defaults), $keys) !== []) {
                throw ValidationException::withMessages([
                    'operation_defaults' => 'Use a JSON object containing supported settings for this operation.',
                ]);
            }
            $values['operation_defaults'] = validator($defaults, Arr::only($operation['rules'] ?? [], array_keys($defaults)))->validate();
        }

        return $values;
    }
}
