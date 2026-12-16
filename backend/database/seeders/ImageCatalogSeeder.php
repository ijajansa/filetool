<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tool;
use App\Services\ImageTools;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ImageCatalogSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [];
            foreach (config('image_catalog.categories') as $slug => $data) {
                $categories[$slug] = Category::firstOrCreate(['slug' => $slug], $data + [
                    'seo_description' => $data['description'],
                    'is_active' => true,
                ]);
            }

            foreach (config('image_catalog.tools') as $task => $data) {
                $category = $categories[$data['category']];
                $operation = ImageTools::OPERATIONS[$task];
                $tool = Tool::where('python_task', $task)->first();
                if ($tool !== null) {
                    continue;
                }

                Tool::firstOrCreate(['slug' => $data['slug']], [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'description' => $data['summary'],
                    'seo_title' => $data['name'].' Online — fileTool',
                    'seo_description' => $data['summary'],
                    'processing_type' => 'python',
                    'python_task' => $task,
                    'sort_order' => $category->tools()->max('sort_order') + 1,
                    'is_active' => true,
                    'is_featured' => $data['featured'] ?? false,
                    'max_upload_mb' => 25,
                    'max_files' => $operation['multiple'][1] ?? 1,
                ]);
            }
        });
    }
}
