<?php

namespace Database\Seeders;

use App\Enums\SpecificationFieldType;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSpecificationSeeder extends Seeder
{
    /**
     * Seed specification values (linked to each product type's field definitions)
     * and compatible models for the demo products.
     */
    public function run(): void
    {
        $catalogue = require database_path('seeders/data/catalogue.php');
        $products = Product::query()
            ->whereIn('sku', array_column($catalogue['products'], 'sku'))
            ->with('productType.specificationFields')
            ->get()
            ->keyBy('sku');

        DB::transaction(function () use ($catalogue, $products): void {
            foreach ($catalogue['products'] as $productData) {
                $product = $products[$productData['sku']];
                $fields = $product->productType?->specificationFields->keyBy('name') ?? collect();

                $product->specifications()->delete();
                $product->compatibilities()->delete();

                foreach ($productData['specifications'] as $position => $specification) {
                    $key = Str::snake(Str::ascii($specification['label']));
                    $field = $fields->get($key);
                    $value = $field?->field_type === SpecificationFieldType::Boolean
                        ? (in_array(Str::lower($specification['value']), ['yes', 'true', '1'], true) ? 'Yes' : 'No')
                        : $specification['value'];

                    $product->specifications()->create([
                        'product_type_specification_id' => $field?->id,
                        'group' => $field?->group ?? $specification['group'],
                        'key' => $key,
                        'label' => $field?->label ?? $specification['label'],
                        'value' => $value,
                        'unit' => $specification['unit'] ?? ($field?->field_type->hasUnit() ? $field->unit : null),
                        'sort_order' => $field?->sort_order ?? 100 + $position,
                    ]);
                }

                $product->compatibilities()->createMany($productData['compatibility']);
            }
        });
    }
}
