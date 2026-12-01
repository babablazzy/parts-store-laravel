<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCompatibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductCompatibility>
 */
class ProductCompatibilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'manufacturer' => fake()->randomElement(['Samsung', 'LG', 'Sony', 'Hisense']),
            'equipment_type' => 'LED TV',
            'model_number' => strtoupper(fake()->bothify('##??####')),
        ];
    }
}
