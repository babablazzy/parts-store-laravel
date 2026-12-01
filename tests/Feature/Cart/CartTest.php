<?php

namespace Tests\Feature\Cart;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function addToCart(Product $product, int $quantity = 1, array $extra = []): TestResponse
    {
        return $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => $quantity, ...$extra]);
    }

    public function test_guests_can_add_products_and_the_cart_persists_in_the_database(): void
    {
        $product = Product::factory()->create(['price' => '1500.00', 'stock_quantity' => 10]);

        $this->addToCart($product, 2)
            ->assertOk()
            ->assertJsonPath('cart.count', 2)
            ->assertJsonPath('cart.subtotal', '3000.00')
            ->assertJsonPath('cart.items.0.sku', $product->sku);

        $cart = Cart::sole();
        $this->assertNull($cart->user_id);
        $this->assertNotNull($cart->session_id);
        $this->assertSame(2, $cart->items()->sole()->quantity);

        // Same browser session on a later request sees the same cart.
        $this->getJson(route('cart.summary'))->assertJsonPath('cart.count', 2);
        $this->get(route('cart.show'))->assertOk()->assertSee($product->sku);
    }

    public function test_adding_the_same_product_again_combines_quantities(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->addToCart($product, 2);
        $this->addToCart($product, 3)->assertJsonPath('cart.items.0.quantity', 5);

        $this->assertSame(1, Cart::sole()->items()->count());
    }

    public function test_prices_always_come_from_the_database(): void
    {
        $product = Product::factory()->create(['price' => '2000.00', 'stock_quantity' => 5]);

        $this->addToCart($product, 1, ['price' => '1.00', 'unit_price' => '1.00'])->assertJsonPath('cart.subtotal', '2000.00');

        $product->update(['price' => '2500.00', 'sale_price' => '2250.50']);

        $this->getJson(route('cart.summary'))
            ->assertJsonPath('cart.subtotal', '2250.50')
            ->assertJsonPath('cart.items.0.formatted_regular_price', '₦2,500.00');
    }

    public function test_totals_are_decimal_safe(): void
    {
        $this->addToCart(Product::factory()->create(['price' => '0.10', 'stock_quantity' => 10]), 3);
        $this->addToCart(Product::factory()->create(['price' => '0.20', 'stock_quantity' => 10]), 1)
            ->assertJsonPath('cart.subtotal', '0.50');
    }

    public function test_stock_limits_are_enforced_when_adding_and_updating(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);

        $this->addToCart($product, 4)->assertUnprocessable()->assertJsonValidationErrors(['quantity' => 'Only 3 available.']);

        $this->addToCart($product, 2)->assertOk();
        $this->addToCart($product, 2)->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity' => 'Only 3 available and you already have 2 in your cart.']);

        $item = Cart::sole()->items()->sole();
        $this->patchJson(route('cart.items.update', $item), ['quantity' => 5])->assertUnprocessable();
        $this->patchJson(route('cart.items.update', $item), ['quantity' => 3])->assertOk()->assertJsonPath('cart.count', 3);
    }

    public function test_backorderable_products_can_exceed_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 0, 'allow_backorders' => true]);

        $this->addToCart($product, 4)->assertOk()->assertJsonPath('cart.count', 4);
    }

    public function test_unpublished_archived_and_out_of_stock_products_cannot_be_added(): void
    {
        $this->addToCart(Product::factory()->draft()->create())->assertUnprocessable()->assertJsonValidationErrors('product');
        $this->addToCart(Product::factory()->archived()->create())->assertUnprocessable()->assertJsonValidationErrors('product');
        $this->addToCart(Product::factory()->outOfStock()->create())->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(0, Cart::query()->withCount('items')->get()->sum('items_count'));
    }

    public function test_quantities_must_be_positive_integers(): void
    {
        $product = Product::factory()->create();

        foreach ([0, -1, 1.5, 'two', 1000] as $quantity) {
            $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => $quantity])->assertUnprocessable();
        }
    }

    public function test_items_can_be_removed_and_the_cart_cleared(): void
    {
        $first = Product::factory()->create();
        $second = Product::factory()->create();
        $this->addToCart($first);
        $this->addToCart($second);

        $item = Cart::sole()->items()->where('product_id', $first->id)->sole();
        $this->deleteJson(route('cart.items.destroy', $item))->assertOk()->assertJsonPath('cart.count', 1);

        $this->deleteJson(route('cart.clear'))->assertOk()->assertJsonPath('cart.count', 0)->assertJsonPath('cart.items', []);
    }

    public function test_unavailable_products_already_in_a_cart_are_flagged_and_excluded_from_the_total(): void
    {
        $kept = Product::factory()->create(['price' => '100.00']);
        $withdrawn = Product::factory()->create(['price' => '900.00']);
        $this->addToCart($kept);
        $this->addToCart($withdrawn);

        $withdrawn->update(['status' => 'archived']);

        $this->getJson(route('cart.summary'))
            ->assertJsonPath('cart.subtotal', '100.00')
            ->assertJsonPath('cart.has_issues', true)
            ->assertJsonFragment(['issue' => 'No longer available. Remove it to continue.']);
    }

    public function test_visitors_cannot_change_items_in_another_cart(): void
    {
        $owner = User::factory()->create();
        $product = Product::factory()->create();
        $this->actingAs($owner)->addToCart($product, 2);
        $item = Cart::sole()->items()->sole();

        $this->actingAs(User::factory()->create())->patchJson(route('cart.items.update', $item), ['quantity' => 1])->assertNotFound();
        $this->actingAs(User::factory()->create())->deleteJson(route('cart.items.destroy', $item))->assertNotFound();

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_a_customers_cart_persists_across_sessions(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);
        $product = Product::factory()->create();

        $this->actingAs($user)->addToCart($product, 2);
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123']);
        $this->getJson(route('cart.summary'))->assertJsonPath('cart.count', 2);

        $this->assertSame(1, Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->count());
    }

    public function test_signing_in_merges_the_guest_cart_into_the_account_cart(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);
        $shared = Product::factory()->create(['stock_quantity' => 5]);
        $guestOnly = Product::factory()->create(['stock_quantity' => 10]);
        $accountOnly = Product::factory()->create();
        $soldOut = Product::factory()->create(['stock_quantity' => 3]);

        $accountCart = Cart::create(['user_id' => $user->id, 'status' => CartStatus::Active, 'currency' => 'NGN']);
        $accountCart->items()->create(['product_id' => $shared->id, 'quantity' => 3]);
        $accountCart->items()->create(['product_id' => $accountOnly->id, 'quantity' => 1]);

        $this->addToCart($shared, 4);
        $this->addToCart($guestOnly, 2);
        $this->addToCart($soldOut, 1);
        $guestCart = Cart::query()->whereNull('user_id')->sole();
        $soldOut->update(['stock_quantity' => 0]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123'])
            ->assertSessionHas('cart_merge_notice');

        $quantities = $accountCart->items()->pluck('quantity', 'product_id');
        $this->assertSame(5, $quantities[$shared->id], 'Combined 3 + 4 and capped at the 5 in stock.');
        $this->assertSame(2, $quantities[$guestOnly->id]);
        $this->assertSame(1, $quantities[$accountOnly->id], 'Existing account items are kept.');
        $this->assertArrayNotHasKey($soldOut->id, $quantities->all(), 'Unavailable products are left out.');

        $this->assertSame(CartStatus::Merged, $guestCart->fresh()->status);
        $this->assertSame($accountCart->id, $guestCart->fresh()->merged_into_cart_id);
        $this->assertSame(1, Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->count());
    }

    public function test_registering_adopts_the_guest_cart(): void
    {
        $product = Product::factory()->create();
        $this->addToCart($product, 2);

        $this->post(route('register'), [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.com', 'phone' => '+2348012345678', 'country_code' => 'NG',
            'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
        ]);

        $user = User::firstWhere('email', 'ada@example.com');
        $this->assertSame(2, $user->activeCart->items()->sole()->quantity);
    }

    public function test_a_guest_cart_is_only_merged_once(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 50]);
        $guestCart = Cart::create(['session_id' => 'token', 'status' => CartStatus::Active, 'currency' => 'NGN']);
        $guestCart->items()->create(['product_id' => $product->id, 'quantity' => 2]);

        $service = app(CartService::class);
        $service->merge($guestCart, $user);
        $service->merge($guestCart, $user);

        $this->assertSame(2, $user->activeCart->items()->sole()->quantity);
    }

    public function test_the_header_shows_the_persisted_cart_count(): void
    {
        $this->addToCart(Product::factory()->create(), 3);

        $this->get(route('home'))->assertOk()->assertSee('$store.cart.boot(3', false);
    }
}
