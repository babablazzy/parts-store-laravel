<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function structuredData(Product $product): array
    {
        $html = $this->get(route('products.show', $product))->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        return collect($matches[1])->map(fn ($json) => json_decode($json, true))->firstWhere('@type', 'Product');
    }

    public function test_product_structured_data_comes_from_the_product(): void
    {
        $product = Product::factory()->for(Brand::factory()->create(['name' => 'LG']))->onSale('900.00')->create([
            'name' => 'LG Board', 'sku' => 'SKU-1', 'mpn' => 'MPN-1', 'price' => '1000.00', 'currency' => 'NGN', 'stock_quantity' => 0,
        ]);
        ProductImage::factory()->for($product)->create();

        $data = $this->structuredData($product);

        $this->assertSame('LG Board', $data['name']);
        $this->assertSame('SKU-1', $data['sku']);
        $this->assertSame('MPN-1', $data['mpn']);
        $this->assertSame('LG', $data['brand']['name']);
        $this->assertSame('900.00', $data['offers']['price']);
        $this->assertSame('NGN', $data['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/OutOfStock', $data['offers']['availability']);
        $this->assertCount(1, $data['image']);
    }

    public function test_missing_values_are_left_out_of_structured_data(): void
    {
        $product = Product::factory()->create(['mpn' => null, 'brand_id' => null]);

        $data = $this->structuredData($product);

        $this->assertArrayNotHasKey('mpn', $data);
        $this->assertArrayNotHasKey('brand', $data);
        $this->assertArrayNotHasKey('image', $data);
    }

    public function test_custom_seo_fields_override_defaults(): void
    {
        $product = Product::factory()->create([
            'seo_title' => 'Cheap LG Board',
            'meta_description' => 'Custom description.',
            'canonical_url' => 'https://example.com/main-version',
        ]);

        $this->get(route('products.show', $product))
            ->assertSee('<title>Cheap LG Board | '.config('store.name').'</title>', false)
            ->assertSee('<meta name="description" content="Custom description.">', false)
            ->assertSee('<link rel="canonical" href="https://example.com/main-version">', false);
    }

    public function test_sale_prices_show_the_regular_price_struck_through(): void
    {
        $product = Product::factory()->onSale('900.00')->create(['price' => '1000.00']);

        $this->get(route('products.show', $product))
            ->assertSee('₦900.00')
            ->assertSee('<del', false)
            ->assertSee('₦1,000.00');
    }

    public function test_old_slugs_of_unpublished_products_return_not_found(): void
    {
        $product = Product::factory()->create(['slug' => 'first']);
        $product->update(['slug' => 'second', 'status' => 'draft']);

        $this->get('/product/first')->assertNotFound();
    }
}
