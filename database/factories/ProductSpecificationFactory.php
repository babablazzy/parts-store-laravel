<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductSpecification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductSpecification>
 */
class ProductSpecificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = Str::title(fake()->unique()->words(2, true));

        return [
            'product_id' => Product::factory(),
            'group' => 'Electrical',
            'key' => Str::snake($label),
            'label' => $label,
            'value' => (string) fake()->numberBetween(1, 240),
            'unit' => 'V',
            'sort_order' => 0,
        ];
    }
}
