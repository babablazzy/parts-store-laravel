<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    private Product $lgBoard;

    private Product $samsungStrip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->lgBoard = Product::factory()
            ->for(Brand::factory()->create(['name' => 'LG', 'slug' => 'lg']))
            ->create(['name' => 'LG 43in Power Board', 'sku' => 'PWB-0001', 'mpn' => 'EAX67209001', 'price' => '42500.00']);

        $this->samsungStrip = Product::factory()
            ->for(Brand::factory()->create(['name' => 'Samsung', 'slug' => 'samsung']))
            ->create(['name' => 'Backlight Strip Set 55in', 'sku' => 'BLS-0002', 'mpn' => 'AOT-55-NU7100', 'price' => '38500.00']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function searchTerms(): array
    {
        return [
            'product name' => ['Power Board'],
            'SKU' => ['PWB-0001'],
            'manufacturer part number' => ['EAX67209'],
            'brand name' => ['LG'],
        ];
    }

    #[DataProvider('searchTerms')]
    public function test_shop_search_matches_products_by(string $term): void
    {
        // Product URLs are asserted because matched words in names are wrapped in <mark>.
        $this->get(route('shop', ['q' => $term]))
            ->assertOk()
            ->assertSee(route('products.show', $this->lgBoard), false)
            ->assertDontSee(route('products.show', $this->samsungStrip), false);
    }

    public function test_shop_search_matches_specification_values(): void
    {
        $this->lgBoard->specifications()->create(['key' => 'board_number', 'label' => 'Board Number', 'value' => 'EAX99887766']);

        $this->get(route('shop', ['q' => 'EAX998877']))
            ->assertOk()
            ->assertSee(route('products.show', $this->lgBoard), false)
            ->assertDontSee(route('products.show', $this->samsungStrip), false);
    }

    public function test_search_results_highlight_the_search_term(): void
    {
        $this->get(route('shop', ['q' => 'Power']))
            ->assertOk()
            ->assertSee('LG 43in <mark class="rounded-sm bg-brand-100 px-0.5 text-ink-900">Power</mark> Board', false);
    }

    public function test_search_highlighting_escapes_html_in_product_names(): void
    {
        Product::factory()->create(['name' => '<script>alert(1)</script> Power Strip']);

        $this->get(route('shop', ['q' => 'Power']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_sale_price_is_used_for_price_filtering(): void
    {
        $this->samsungStrip->update(['sale_price' => '30000.00']);

        $this->get(route('shop', ['max_price' => 35000]))
            ->assertOk()
            ->assertSee(route('products.show', $this->samsungStrip), false)
            ->assertDontSee(route('products.show', $this->lgBoard), false);
    }

    public function test_search_suggestions_return_matching_published_products(): void
    {
        Product::factory()->draft()->create(['name' => 'Hidden Power Prototype', 'sku' => 'PWB-DRAFT']);

        $this->getJson(route('search.suggestions', ['q' => 'PWB']))
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.sku', 'PWB-0001')
            ->assertJsonPath('products.0.url', route('products.show', $this->lgBoard));
    }

    public function test_search_suggestions_require_at_least_two_characters(): void
    {
        $this->getJson(route('search.suggestions', ['q' => 'P']))->assertUnprocessable();
    }

    public function test_search_treats_wildcard_characters_literally(): void
    {
        $this->get(route('shop', ['q' => '%']))
            ->assertOk()
            ->assertDontSee($this->lgBoard->name)
            ->assertSee('No products match your search');
    }

    public function test_shop_hides_draft_products(): void
    {
        $draft = Product::factory()->draft()->create(['name' => 'Unreleased Mainboard']);

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee($this->lgBoard->name)
            ->assertDontSee($draft->name);
    }

    public function test_shop_filters_by_brand(): void
    {
        $this->get(route('shop', ['brand' => ['samsung']]))
            ->assertOk()
            ->assertSee($this->samsungStrip->name)
            ->assertDontSee($this->lgBoard->name);
    }

    public function test_shop_category_filter_includes_sub_categories(): void
    {
        $parent = Category::factory()->create(['slug' => 'tv-parts']);
        $child = Category::factory()->for($parent, 'parent')->create();
        $childProduct = Product::factory()->for($child)->create(['name' => 'Child Category Board']);

        $this->get(route('shop', ['category' => ['tv-parts']]))
            ->assertOk()
            ->assertSee($childProduct->name)
            ->assertDontSee($this->lgBoard->name);
    }

    public function test_shop_filters_by_price_range(): void
    {
        $this->get(route('shop', ['min_price' => 40000, 'max_price' => 50000]))
            ->assertOk()
            ->assertSee($this->lgBoard->name)
            ->assertDontSee($this->samsungStrip->name);
    }

    public function test_shop_filters_to_in_stock_products(): void
    {
        $soldOut = Product::factory()->outOfStock()->create(['name' => 'Sold Out Capacitor']);

        $this->get(route('shop', ['in_stock' => 1]))
            ->assertOk()
            ->assertSee($this->lgBoard->name)
            ->assertDontSee($soldOut->name);
    }

    public function test_shop_sorts_by_price(): void
    {
        $this->get(route('shop', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$this->samsungStrip->name, $this->lgBoard->name]);

        $this->get(route('shop', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$this->lgBoard->name, $this->samsungStrip->name]);
    }

    public function test_shop_rejects_a_maximum_price_below_the_minimum(): void
    {
        $this->from(route('shop'))
            ->get(route('shop', ['min_price' => 500, 'max_price' => 100]))
            ->assertRedirect(route('shop'))
            ->assertSessionHasErrors(['max_price' => 'The maximum price must be greater than or equal to the minimum price.']);
    }

    public function test_shop_paginates_results(): void
    {
        Product::factory()->count(config('store.per_page'))->create();

        $this->get(route('shop'))
            ->assertOk()
            ->assertSee('rel="next"', false);
    }

    public function test_filtered_listings_are_not_indexed(): void
    {
        $this->get(route('shop'))->assertDontSee('noindex');
        $this->get(route('shop', ['q' => 'board']))->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_category_page_lists_products_from_the_category_and_its_children(): void
    {
        $parent = Category::factory()->create(['name' => 'TV Spare Parts', 'description' => 'Parts for televisions.']);
        $child = Category::factory()->for($parent, 'parent')->create(['name' => 'Power Boards']);
        $parentProduct = Product::factory()->for($parent)->create(['name' => 'Parent Level Part']);
        $childProduct = Product::factory()->for($child)->create(['name' => 'Child Level Part']);

        $this->get(route('categories.show', $parent))
            ->assertOk()
            ->assertSee('<title>TV Spare Parts | '.config('store.name').'</title>', false)
            ->assertSee('Parts for televisions.')
            ->assertSee($parentProduct->name)
            ->assertSee($childProduct->name)
            ->assertDontSee($this->lgBoard->name);
    }

    public function test_child_category_page_shows_parent_in_breadcrumbs(): void
    {
        $parent = Category::factory()->create(['name' => 'TV Spare Parts']);
        $child = Category::factory()->for($parent, 'parent')->create(['name' => 'Power Boards']);

        $this->get(route('categories.show', $child))
            ->assertOk()
            ->assertSeeInOrder(['Home', 'Shop', 'TV Spare Parts', 'Power Boards']);
    }

    public function test_inactive_category_page_is_not_found(): void
    {
        $category = Category::factory()->inactive()->create();

        $this->get(route('categories.show', $category))->assertNotFound();
    }

    public function test_brand_page_lists_only_that_brands_products(): void
    {
        $this->get(route('brands.show', 'lg'))
            ->assertOk()
            ->assertSee('LG spare parts')
            ->assertSee($this->lgBoard->name)
            ->assertDontSee($this->samsungStrip->name);
    }

    public function test_inactive_brand_page_is_not_found(): void
    {
        $brand = Brand::factory()->inactive()->create();

        $this->get(route('brands.show', $brand))->assertNotFound();
    }
}
