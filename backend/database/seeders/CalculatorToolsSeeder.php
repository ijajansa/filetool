<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CalculatorToolsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categoryData = config('calculator_catalog.category');
            $category = Category::firstOrCreate(['slug' => $categoryData['slug']], $categoryData + ['is_active' => true]);

            $sortOrder = 1;
            foreach (config('calculator_catalog.tools') as $task => $toolData) {
                Tool::firstOrCreate(['slug' => $toolData['slug']], [
                    'category_id' => $category->id,
                    'name' => $toolData['name'],
                    'description' => $toolData['summary'],
                    'seo_title' => $toolData['seo_title'],
                    'seo_description' => $toolData['seo_description'],
                    'icon' => $toolData['icon'],
                    'processing_type' => 'calculator',
                    'python_task' => $task,
                    'sort_order' => $sortOrder++,
                    'is_active' => true,
                    'is_featured' => $toolData['featured'] ?? false,
                    'allow_guests' => true,
                ]);
            }
        });
    }
}
