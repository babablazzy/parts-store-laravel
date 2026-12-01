<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCompatibility;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_product_page_shows_identifying_details_and_seo_metadata(): void
    {
        $product = Product::factory()->create([
            'name' => 'LG 43in Power Board EAX67209001',
            'sku' => 'PWB-LG-001',
            'mpn' => 'EAX67209001',
            'product_type_id' => ProductType::factory()->create(['name' => 'TV Power Board'])->id,
            'short_description' => 'Replacement power board for LG 43in TVs.',
            'price' => '42500.00',
            'currency' => 'NGN',
            'warranty_information' => '6-month warranty.',
        ]);
        ProductImage::factory()->for($product)->create(['alt_text' => 'Front of the power board']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('<title>LG 43in Power Board EAX67209001 | '.config('store.name').'</title>', false)
            ->assertSee('<meta name="description" content="Replacement power board for LG 43in TVs.">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('PWB-LG-001')
            ->assertSee('EAX67209001')
            ->assertSee('TV Power Board')
            ->assertSee('₦42,500.00')
            ->assertSee('6-month warranty.')
            ->assertSee('alt="Front of the power board"', false)
            ->assertSee('BreadcrumbList');
    }

    public function test_specifications_render_by_group_for_a_power_board(): void
    {
        $product = Product::factory()->create(['product_type_id' => ProductType::factory()->create(['name' => 'TV Power Board'])->id]);
        ProductSpecification::factory()->for($product)->create(['group' => 'Electrical', 'key' => 'input_voltage', 'label' => 'Input Voltage', 'value' => '100–240', 'unit' => 'VAC', 'sort_order' => 1]);
        ProductSpecification::factory()->for($product)->create(['group' => 'Board Details', 'key' => 'board_number', 'label' => 'Board Number', 'value' => 'EAX67209001', 'unit' => null, 'sort_order' => 0]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeInOrder(['Board Details', 'Board Number', 'EAX67209001', 'Electrical', 'Input Voltage', '100–240 VAC']);
    }

    public function test_specifications_render_different_attributes_for_a_capacitor(): void
    {
        $product = Product::factory()->create(['product_type_id' => ProductType::factory()->create(['name' => 'Capacitor'])->id]);
        ProductSpecification::factory()->for($product)->create(['group' => 'Electrical', 'key' => 'capacitance', 'label' => 'Capacitance', 'value' => '1000', 'unit' => 'µF']);
        ProductSpecification::factory()->for($product)->create(['group' => 'Physical', 'key' => 'package_type', 'label' => 'Package Type', 'value' => 'Radial', 'unit' => null, 'sort_order' => 1]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('1000 µF')
            ->assertSee('Package Type')
            ->assertDontSee('Input Voltage');
    }

    public function test_specifications_with_empty_values_are_hidden(): void
    {
        $product = Product::factory()->create();
        ProductSpecification::factory()->for($product)->create(['label' => 'Refresh Rate', 'value' => null]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Refresh Rate')
            ->assertSee('Technical specifications for this part have not been published yet.');
    }

    public function test_compatibility_table_shows_compatible_models(): void
    {
        $product = Product::factory()->create();
        ProductCompatibility::factory()->for($product)->create(['manufacturer' => 'LG', 'model_number' => '43UK6300PVB', 'board_number' => 'EAX67209001']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeInOrder(['Compatibility', '43UK6300PVB', 'LG', 'EAX67209001']);
    }

    public function test_out_of_stock_product_disables_add_to_cart(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Out of stock')
            ->assertDontSee('Add to cart');
    }

    public function test_purchase_controls_offer_help_quoting_the_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'SKU-CART-1']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Add to cart')
            ->assertSee('Not sure it fits?')
            ->assertSee('SKU-CART-1');
    }

    public function test_related_products_come_from_the_same_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();
        $related = Product::factory()->for($category)->create(['name' => 'Sibling Part']);
        $unrelated = Product::factory()->create(['name' => 'Other Category Part']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Related products')
            ->assertSee($related->name)
            ->assertDontSee($unrelated->name);
    }

    public function test_draft_product_is_not_found(): void
    {
        $product = Product::factory()->draft()->create();

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_unknown_product_slug_is_not_found(): void
    {
        $this->get('/product/does-not-exist')->assertNotFound();
    }
}
