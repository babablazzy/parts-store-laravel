<?php

namespace Tests\Feature;

use App\Enums\StockStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCompatibility;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogueModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_tree_relationships(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->for($parent, 'parent')->create();

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($child));
        $this->assertEqualsCanonicalizing([$parent->id, $child->id], $parent->selfAndChildIds());
    }

    public function test_product_belongs_to_category_and_brand(): void
    {
        $product = Product::factory()->create();

        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertInstanceOf(Brand::class, $product->brand);
        $this->assertTrue($product->category->products->first()->is($product));
        $this->assertTrue($product->brand->products->first()->is($product));
    }

    public function test_product_specifications_and_images_are_ordered_by_sort_order(): void
    {
        $product = Product::factory()->create();
        ProductSpecification::factory()->for($product)->create(['key' => 'second', 'sort_order' => 2]);
        ProductSpecification::factory()->for($product)->create(['key' => 'first', 'sort_order' => 1]);
        $secondImage = ProductImage::factory()->for($product)->create(['sort_order' => 1]);
        $firstImage = ProductImage::factory()->for($product)->create(['sort_order' => 0]);

        $this->assertSame(['first', 'second'], $product->specifications->pluck('key')->all());
        $this->assertTrue($product->images->first()->is($firstImage));
        $this->assertTrue($product->primaryImage->is($firstImage));
        $this->assertTrue($product->images->last()->is($secondImage));
    }

    public function test_deleting_a_product_removes_its_specifications_images_and_compatibilities(): void
    {
        $product = Product::factory()->create();
        ProductSpecification::factory()->for($product)->create();
        ProductImage::factory()->for($product)->create();
        ProductCompatibility::factory()->for($product)->create();

        $product->delete();

        $this->assertDatabaseCount('product_specifications', 0);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertDatabaseCount('product_compatibilities', 0);
    }

    public function test_a_product_cannot_have_the_same_specification_key_twice(): void
    {
        $product = Product::factory()->create();
        ProductSpecification::factory()->for($product)->create(['key' => 'voltage']);

        $this->expectException(QueryException::class);

        ProductSpecification::factory()->for($product)->create(['key' => 'voltage']);
    }

    public function test_product_skus_are_unique(): void
    {
        Product::factory()->create(['sku' => 'DUPLICATE-SKU']);

        $this->expectException(QueryException::class);

        Product::factory()->create(['sku' => 'DUPLICATE-SKU']);
    }

    public function test_price_is_stored_as_an_exact_decimal(): void
    {
        $product = Product::factory()->create(['price' => '1234.50']);

        $this->assertSame('1234.50', $product->fresh()->price);
        $this->assertSame('₦1,234.50', $product->formattedPrice());
    }

    #[TestWith([0, StockStatus::OutOfStock])]
    #[TestWith([5, StockStatus::LowStock])]
    #[TestWith([6, StockStatus::InStock])]
    public function test_stock_status_is_derived_from_quantity(int $quantity, StockStatus $expected): void
    {
        config(['store.low_stock_threshold' => 5]);

        $product = Product::factory()->make(['stock_quantity' => $quantity]);

        $this->assertSame($expected, $product->stockStatus());
    }

    public function test_demo_seeders_build_a_complete_catalogue(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('products', 15);
        $this->assertSame(0, Product::doesntHave('specifications')->count());
        $this->assertSame(0, Product::doesntHave('images')->count());
        $this->assertGreaterThanOrEqual(6, Product::distinct()->count('product_type_id'));
        $this->assertSame(0, ProductSpecification::whereNull('product_type_specification_id')->count());
        $this->assertSame(0, ProductImage::where('url', 'like', '%/.svg')->count(), 'Every placeholder image is named after its product type.');

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('products', 15);
    }
}
