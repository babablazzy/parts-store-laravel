<?php

namespace Database\Factories;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true)).' Board';

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'product_type_id' => ProductType::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'mpn' => strtoupper(fake()->bothify('??-####-??')),
            'short_description' => fake()->sentence(12),
            'description' => fake()->paragraphs(2, true),
            'price' => fake()->randomFloat(2, 2000, 150000),
            'currency' => 'NGN',
            'stock_quantity' => fake()->numberBetween(10, 50),
            'condition' => ProductCondition::New,
            'warranty_information' => '30-day replacement warranty.',
            'status' => ProductStatus::Active,
            'is_featured' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => ProductStatus::Draft]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['status' => ProductStatus::Archived]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['stock_quantity' => 0]);
    }

    public function onSale(string $salePrice): static
    {
        return $this->state(fn (): array => ['sale_price' => $salePrice]);
    }
}
