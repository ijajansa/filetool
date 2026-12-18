<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CodeToolsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categoryData = config('code_catalog.category');
            $category = Category::firstOrCreate(['slug' => $categoryData['slug']], $categoryData + ['is_active' => true]);
            $developerCategoryData = config('developer_catalog.category');
            $developerCategory = Category::firstOrCreate(['slug' => $developerCategoryData['slug']], $developerCategoryData + ['is_active' => true]);
            $developerCategory->fill($developerCategoryData)->save();

            $sortOrder = 1;
            foreach ([...config('code_catalog.tools'), ...config('developer_catalog.tools')] as $task => $toolData) {
                $developer = isset(config('developer_catalog.tools')[$task]);
                $targetCategory = $developer ? $developerCategory : $category;
                $tool = Tool::firstOrCreate(['slug' => $toolData['slug']], [
                    'category_id' => $targetCategory->id,
                    'name' => $toolData['name'],
                    'description' => $toolData['summary'],
                    'seo_title' => $toolData['seo_title'],
                    'seo_description' => $toolData['seo_description'],
                    'icon' => $toolData['icon'],
                    'processing_type' => 'python',
                    'python_task' => $task,
                    'sort_order' => $sortOrder++,
                    'is_active' => true,
                    'is_featured' => $toolData['featured'] ?? false,
                    'allow_guests' => true,
                ]);
                if ($developer) {
                    $tool->fill([
                        'category_id' => $developerCategory->id,
                        'name' => $toolData['name'], 'description' => $toolData['summary'],
                        'seo_title' => $toolData['seo_title'], 'seo_description' => $toolData['seo_description'],
                        'icon' => $toolData['icon'], 'processing_type' => 'python', 'python_task' => $task,
                        'is_active' => true, 'allow_guests' => true,
                    ])->save();
                }
            }
        });
    }
}
