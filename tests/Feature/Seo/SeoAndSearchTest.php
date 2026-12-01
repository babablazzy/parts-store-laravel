<?php

namespace Tests\Feature\Seo;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCompatibility;
use App\Models\SearchTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function compatible(Product $product, string $manufacturer, string $model, array $extra = []): ProductCompatibility
    {
        return $product->compatibilities()->create(['manufacturer' => $manufacturer, 'model_number' => $model] + $extra);
    }

    public function test_search_finds_parts_by_compatible_tv_model_and_panel_number(): void
    {
        $board = Product::factory()->create(['name' => 'Main Board Assembly']);
        $other = Product::factory()->create(['name' => 'Unrelated Capacitor']);
        $this->compatible($board, 'LG', '43LM6300PVB', ['panel_model' => 'HC430DGG-SLTL1-211']);

        $this->get(route('shop', ['q' => '43LM6300']))->assertOk()->assertSee($board->name)->assertDontSee($other->name);
        $this->get(route('shop', ['q' => 'HC430DGG']))->assertSee($board->name);
    }

    public function test_part_numbers_match_with_or_without_separators(): void
    {
        $product = Product::factory()->create(['name' => 'Power Supply Board', 'mpn' => 'EAX67209001']);

        $this->get(route('shop', ['q' => 'EAX-6720 9001']))->assertSee($product->name);
        $this->get(route('shop', ['q' => 'eax67209001']))->assertSee($product->name);
    }

    public function test_every_word_must_match_and_exact_part_numbers_rank_first(): void
    {
        $brand = Brand::factory()->create(['name' => 'Samsung']);
        $samsungBoard = Product::factory()->for($brand)->create(['name' => 'TV Power Board BN44', 'sku' => 'SKU-POWER-1']);
        $lgBoard = Product::factory()->create(['name' => 'TV Power Board LG']);
        $exact = Product::factory()->for($brand)->create(['name' => 'Zeta Power Board', 'mpn' => 'BN44-00932A']);

        $this->get(route('shop', ['q' => 'samsung power board']))
            ->assertSee($samsungBoard->name)
            ->assertDontSee($lgBoard->name);

        $this->get(route('shop', ['q' => 'BN44-00932A']))->assertSeeInOrder([$exact->name]);
    }

    public function test_searches_are_counted_without_personal_data_and_zero_results_are_tracked(): void
    {
        Product::factory()->create(['name' => 'Backlight Strip Set']);

        $this->get(route('shop', ['q' => 'Backlight']));
        $this->get(route('shop', ['q' => 'backlight']));
        $this->get(route('shop', ['q' => 'NOSUCHPART123']));
        $this->get(route('shop', ['q' => 'someone@example.com']));
        $this->get(route('shop', ['q' => '+234 801 234 5678']));

        $this->assertSame(2, SearchTerm::query()->where('term', 'backlight')->value('searches'));
        $this->assertSame(1, SearchTerm::query()->where('term', 'nosuchpart123')->value('zero_result_searches'));
        $this->assertSame(2, SearchTerm::count());
    }

    public function test_compatibility_pages_are_indexed_only_when_populated(): void
    {
        $first = Product::factory()->create();
        $second = Product::factory()->create();
        $this->compatible($first, 'Samsung', 'UA55NU7100');
        $this->compatible($second, 'Samsung', 'UA55NU7100', ['board_number' => 'BN41-02635A']);
        $lonely = Product::factory()->create();
        $this->compatible($lonely, 'Sony', 'KD-43X7000');

        $this->get(route('compatibility.show', 'samsung-ua55nu7100'))
            ->assertOk()
            ->assertSee('Spare parts for Samsung UA55NU7100')
            ->assertSee('BN41-02635A')
            ->assertSee($first->name)
            ->assertDontSee('noindex', false);

        $this->get(route('compatibility.show', 'sony-kd-43x7000'))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('compatibility.show', 'nothing-here'))->assertNotFound();

        $this->get(route('sitemap'))
            ->assertSee(route('compatibility.show', 'samsung-ua55nu7100'), false)
            ->assertDontSee(route('compatibility.show', 'sony-kd-43x7000'), false);

        // The product page links its model to the landing page.
        $this->get(route('products.show', $first))->assertSee(route('compatibility.show', 'samsung-ua55nu7100'), false);
    }

    public function test_retired_products_return_410_and_drafts_404(): void
    {
        $this->get(route('products.show', Product::factory()->archived()->create()))->assertStatus(410)->assertSee('This item has been retired');
        $this->get(route('products.show', Product::factory()->draft()->create()))->assertNotFound()->assertSee("We couldn't find that page", false);
    }

    public function test_product_pages_have_complete_metadata_and_valid_schema(): void
    {
        $product = Product::factory()->create(['price' => '25000.00', 'mpn' => 'MPN-1']);

        $response = $this->get(route('products.show', $product))->assertOk();
        $html = $response->getContent();

        $response->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false);

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $schemas = array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
        $types = array_column($schemas, '@type');

        $this->assertContains('Product', $types);
        $this->assertContains('BreadcrumbList', $types);
        $productSchema = $schemas[array_search('Product', $types, true)];
        $this->assertSame($product->sku, $productSchema['sku']);
        $this->assertSame('25000.00', $productSchema['offers']['price']);
        $this->assertSame('https://schema.org/InStock', $productSchema['offers']['availability']);
        $this->assertArrayNotHasKey('aggregateRating', $productSchema, 'Ratings are never invented.');
    }

    public function test_homepage_has_organization_schema_and_admin_controlled_metadata(): void
    {
        config(['seo.home_title' => 'Genuine TV spare parts in Nigeria', 'seo.home_description' => 'Screens, boards and backlights matched by part number.', 'seo.google_site_verification' => 'abc123']);

        $this->get(route('home'))
            ->assertSee('<title>Genuine TV spare parts in Nigeria</title>', false)
            ->assertSee('Screens, boards and backlights matched by part number.')
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('<meta name="google-site-verification" content="abc123">', false);
    }

    public function test_filtered_and_sorted_listings_are_noindex_and_canonical_to_the_clean_url(): void
    {
        $category = Category::factory()->create();

        $this->get(route('categories.show', [$category, 'sort' => 'price_asc']))
            ->assertSee('noindex, follow', false)
            ->assertSee('<link rel="canonical" href="'.route('categories.show', $category).'">', false);
    }

    public function test_sitemap_lists_blog_and_cms_content_and_splits_when_large(): void
    {
        $post = Post::factory()->create();
        $draft = Post::factory()->draft()->create();
        $scheduled = Post::factory()->scheduled()->create();

        $this->get(route('sitemap'))
            ->assertSee(route('blog.show', $post), false)
            ->assertDontSee(route('blog.show', $draft), false)
            ->assertDontSee(route('blog.show', $scheduled), false)
            ->assertDontSee('/account', false)
            ->assertDontSee('/checkout', false);

        config(['seo.sitemap_page_size' => 2]);
        Product::factory()->count(3)->create();

        $this->get(route('sitemap'))->assertSee('<sitemapindex', false)->assertSee(route('sitemap.section', ['section' => 'products', 'page' => 2]), false);
        $this->get(route('sitemap.section', ['section' => 'products', 'page' => 2]))->assertOk()->assertSee('<urlset', false);
        $this->get(route('sitemap.section', ['section' => 'products', 'page' => 9]))->assertNotFound();
    }

    public function test_cached_navigation_survives_a_serializing_cache_store(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => storage_path('framework/testing/cache')]);
        cache()->flush();
        $parent = Category::factory()->create(['name' => 'TV Spare Parts']);
        Category::factory()->create(['name' => 'Backlight Strips', 'parent_id' => $parent->id]);

        $this->get(route('home'))->assertOk()->assertSee('TV Spare Parts');
        $this->get(route('shop'))->assertOk()->assertSee('Backlight Strips');

        cache()->flush();
    }

    public function test_robots_blocks_private_areas_but_not_assets_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('robots'))
            ->assertSee('Disallow: /checkout')
            ->assertSee('Disallow: /cart')
            ->assertSee('Disallow: /*?*sort=')
            ->assertSee('Allow: /build/')
            ->assertDontSee('Disallow: /product');
    }

    public function test_pages_fall_back_to_the_default_share_image(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('<meta property="og:image" content="'.asset('images/og-default.png').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta name="theme-color" content="#ffffff">', false);
        $this->assertFileExists(public_path('images/og-default.png'));
    }

    public function test_unfiltered_listings_describe_their_products_as_an_item_list(): void
    {
        $product = Product::factory()->create(['name' => 'Listed Power Board']);

        $this->get(route('shop'))->assertOk()
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"url":"'.route('products.show', $product).'"', false);

        $this->get(route('shop', ['q' => 'board']))->assertOk()->assertDontSee('"@type":"ItemList"', false);
    }
}
