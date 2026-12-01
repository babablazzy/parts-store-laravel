<?php

namespace Tests\Feature\Account;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Account\WishlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
    }

    public function test_toggling_adds_and_removes_a_product_from_the_default_wishlist(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()->assertJson(['saved' => true, 'message' => 'Saved to My wishlist.']);

        $default = $this->user->wishlists()->sole();
        $this->assertTrue($default->is_default);
        $this->assertSame([$product->id], $default->items()->pluck('product_id')->all());

        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()->assertJson(['saved' => false]);
        $this->assertSame(0, $default->items()->count());
    }

    public function test_guests_are_asked_to_sign_in(): void
    {
        $this->postJson(route('wishlist.toggle'), ['product_id' => Product::factory()->create()->id])->assertUnauthorized();
        $this->get(route('account.wishlist'))->assertRedirect(route('login'));
    }

    public function test_the_same_product_cannot_be_added_twice(): void
    {
        $product = Product::factory()->create();
        $wishlist = Wishlist::factory()->for($this->user)->default()->create();
        $service = app(WishlistService::class);

        $service->add($wishlist, $product);
        $service->add($wishlist, $product);

        $this->assertSame(1, $wishlist->items()->count());
    }

    public function test_customers_can_have_several_wishlists_but_not_delete_the_default(): void
    {
        $this->actingAs($this->user)->post(route('account.wishlists.store'), ['name' => 'Workshop'])->assertRedirect();
        $workshop = $this->user->wishlists()->where('name', 'Workshop')->sole();
        $default = $this->user->wishlists()->where('is_default', true)->sole();

        $this->actingAs($this->user)->patch(route('account.wishlists.update', $workshop), ['name' => 'Workshop stock']);
        $this->assertSame('Workshop stock', $workshop->fresh()->name);

        $product = Product::factory()->create();
        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => $product->id, 'wishlist_id' => $workshop->id])->assertJson(['saved' => true]);
        $this->assertSame(1, $workshop->items()->count());

        $this->actingAs($this->user)->delete(route('account.wishlists.destroy', $default))->assertSessionHasErrors('wishlist');
        $this->assertModelExists($default);

        $this->actingAs($this->user)->delete(route('account.wishlists.destroy', $workshop))->assertRedirect(route('account.wishlist'));
        $this->assertModelMissing($workshop);
    }

    public function test_out_of_stock_products_stay_in_the_wishlist(): void
    {
        $product = Product::factory()->create(['name' => 'Rare Panel', 'stock_quantity' => 2]);
        $wishlist = Wishlist::factory()->for($this->user)->default()->create();
        $wishlist->items()->create(['product_id' => $product->id]);

        $product->update(['stock_quantity' => 0]);

        $this->actingAs($this->user)->get(route('account.wishlist'))
            ->assertOk()
            ->assertSee('Rare Panel')
            ->assertSee('Out of stock')
            ->assertSee('Unavailable');
    }

    public function test_moving_an_item_to_the_cart(): void
    {
        $product = Product::factory()->create();
        $wishlist = Wishlist::factory()->for($this->user)->default()->create();
        $item = $wishlist->items()->create(['product_id' => $product->id]);

        $this->actingAs($this->user)->post(route('account.wishlist-items.move-to-cart', $item))->assertSessionHas('toast');

        $this->assertModelMissing($item);
        $this->assertSame($product->id, Cart::sole()->items()->sole()->product_id);
    }

    public function test_customers_cannot_touch_another_customers_wishlists(): void
    {
        $otherList = Wishlist::factory()->default()->create();
        $otherItem = $otherList->items()->create(['product_id' => Product::factory()->create()->id]);

        $this->actingAs($this->user)->get(route('account.wishlists.show', $otherList))->assertForbidden();
        $this->actingAs($this->user)->patch(route('account.wishlists.update', $otherList), ['name' => 'Mine'])->assertForbidden();
        $this->actingAs($this->user)->delete(route('account.wishlist-items.destroy', $otherItem))->assertForbidden();
        $this->actingAs($this->user)->post(route('account.wishlist-items.move-to-cart', $otherItem))->assertForbidden();
        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => $otherItem->product_id, 'wishlist_id' => $otherList->id])->assertForbidden();

        $this->assertModelExists($otherItem);
        $this->assertSame('My wishlist', $otherList->fresh()->name);
    }

    public function test_product_page_shows_the_saved_state(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->user)->get(route('products.show', $product))->assertSee('Add to wishlist');

        $this->actingAs($this->user)->postJson(route('wishlist.toggle'), ['product_id' => $product->id]);

        $this->actingAs($this->user)->get(route('products.show', $product))->assertSee('Saved to wishlist');
    }
}
