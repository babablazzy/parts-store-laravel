<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Seed the demo products. Requires categories, brands and product types.
     */
    public function run(InventoryService $inventory): void
    {
        $catalogue = require database_path('seeders/data/catalogue.php');

        $categoryIds = Category::pluck('id', 'slug');
        $brandIds = Brand::pluck('id', 'slug');
        $typeIds = ProductType::pluck('id', 'slug');

        foreach ($catalogue['products'] as $productData) {
            $product = Product::updateOrCreate(['sku' => $productData['sku']], [
                'category_id' => $categoryIds[$productData['category']],
                'brand_id' => $brandIds[$productData['brand']] ?? null,
                'product_type_id' => $typeIds[$productData['product_type']],
                'name' => $productData['name'],
                'slug' => Str::slug(str_replace('µ', 'u', $productData['name'])),
                'mpn' => $productData['mpn'],
                'short_description' => $productData['short_description'],
                'description' => $productData['description'],
                'price' => $productData['price'],
                // Illustrative cost (about 68% of price) so the dashboard can value demo stock.
                'cost_price' => number_format(round((float) $productData['price'] * 0.68, -1), 2, '.', ''),
                'currency' => 'NGN',
                'condition' => $productData['condition'],
                'warranty_information' => $productData['warranty'],
                'weight' => $productData['weight'] ?? null,
                'length' => $productData['length'] ?? null,
                'width' => $productData['width'] ?? null,
                'height' => $productData['height'] ?? null,
                'status' => ProductStatus::Active,
                'is_featured' => $productData['is_featured'],
            ]);

            $product->published_at ??= now();
            $product->saveQuietly();

            // Stock goes through the ledger so the stock history explains the quantity.
            if ($product->wasRecentlyCreated && $productData['stock_quantity'] > 0) {
                $product->forceFill(['stock_quantity' => $productData['stock_quantity']])->saveQuietly();
                $inventory->recordOpeningStock($product, $productData['stock_quantity'], null);
            }
        }
    }
}
