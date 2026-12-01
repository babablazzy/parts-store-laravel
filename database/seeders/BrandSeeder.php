<?php

namespace Database\Seeders;

use App\Enums\RecordStatus;
use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Seed the demo brands.
     */
    public function run(): void
    {
        $catalogue = require database_path('seeders/data/catalogue.php');

        foreach ($catalogue['brands'] as $brandData) {
            Brand::updateOrCreate(['slug' => $brandData['slug']], [
                'name' => $brandData['name'],
                'description' => $brandData['description'],
                'is_featured' => $brandData['is_featured'],
                'status' => RecordStatus::Active,
            ]);
        }
    }
}
