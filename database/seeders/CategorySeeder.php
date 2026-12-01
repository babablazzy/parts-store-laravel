<?php

namespace Database\Seeders;

use App\Enums\RecordStatus;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed the demo category tree.
     */
    public function run(): void
    {
        $categories = require database_path('seeders/data/catalogue.php');

        foreach ($categories['categories'] as $parentPosition => $parentData) {
            $parent = Category::updateOrCreate(['slug' => $parentData['slug']], [
                'name' => $parentData['name'],
                'description' => $parentData['description'],
                'status' => RecordStatus::Active,
                'sort_order' => $parentPosition,
            ]);

            foreach ($parentData['children'] as $childPosition => $childData) {
                Category::updateOrCreate(['slug' => $childData['slug']], [
                    'parent_id' => $parent->id,
                    'name' => $childData['name'],
                    'description' => $childData['description'],
                    'status' => RecordStatus::Active,
                    'sort_order' => $childPosition,
                ]);
            }
        }
    }
}
