<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    /**
     * Seed placeholder images for the demo catalogue products only, so real
     * uploaded images on other products are never touched.
     */
    public function run(): void
    {
        $catalogue = require database_path('seeders/data/catalogue.php');

        Product::query()
            ->whereIn('sku', array_column($catalogue['products'], 'sku'))
            ->with('productType:id,slug')
            ->each(function (Product $product): void {
                $product->images()->where('disk', 'url')->delete();
                $typeSlug = $product->productType?->slug ?? 'part';

                $product->images()->createMany([
                    [
                        'disk' => 'url',
                        'url' => "images/placeholders/{$typeSlug}.svg",
                        'alt_text' => "{$product->name} (placeholder image)",
                        'sort_order' => 0,
                    ],
                    [
                        'disk' => 'url',
                        'url' => 'images/placeholders/part-label.svg',
                        'alt_text' => "{$product->name} part label (placeholder image)",
                        'sort_order' => 1,
                    ],
                ]);
            });
    }
}
