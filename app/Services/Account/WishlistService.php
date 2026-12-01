<?php

namespace App\Services\Account;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\Cart\CartService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer wishlists. Every customer has one default list (created on demand)
 * and may add more. Items are kept even when a product goes out of stock.
 */
class WishlistService
{
    public const int MAX_WISHLISTS = 20;

    public function __construct(private CartService $carts) {}

    public function defaultFor(User $user): Wishlist
    {
        $wishlist = $user->wishlists()->where('is_default', true)->first();

        if ($wishlist) {
            return $wishlist;
        }

        $wishlist = $user->wishlists()->make(['name' => 'My wishlist', 'visibility' => 'private']);
        $wishlist->is_default = true;
        $wishlist->save();

        return $wishlist;
    }

    /**
     * @throws ValidationException
     */
    public function create(User $user, string $name): Wishlist
    {
        if ($user->wishlists()->count() >= self::MAX_WISHLISTS) {
            throw ValidationException::withMessages(['name' => 'You can have up to '.self::MAX_WISHLISTS.' wishlists.']);
        }

        $this->defaultFor($user);

        return $user->wishlists()->create(['name' => $name, 'visibility' => 'private']);
    }

    public function rename(Wishlist $wishlist, string $name): void
    {
        $wishlist->update(['name' => $name]);
    }

    /**
     * @throws ValidationException
     */
    public function delete(Wishlist $wishlist): void
    {
        if ($wishlist->is_default) {
            throw ValidationException::withMessages(['wishlist' => 'Your default wishlist cannot be deleted.']);
        }

        $wishlist->delete();
    }

    /**
     * Add a product, ignoring it if it is already in the list.
     *
     * @throws ValidationException
     */
    public function add(Wishlist $wishlist, Product $product): WishlistItem
    {
        if (! $product->isPublished()) {
            throw ValidationException::withMessages(['product' => 'This product is not available.']);
        }

        try {
            return $wishlist->items()->firstOrCreate(['product_id' => $product->id]);
        } catch (QueryException) {
            // A parallel request added it first (unique wishlist_id + product_id).
            return $wishlist->items()->where('product_id', $product->id)->firstOrFail();
        }
    }

    /**
     * Add the product to the list, or remove it if it is already there.
     *
     * @return bool Whether the product is in the list afterwards.
     */
    public function toggle(Wishlist $wishlist, Product $product): bool
    {
        $existing = $wishlist->items()->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();

            return false;
        }

        $this->add($wishlist, $product);

        return true;
    }

    public function contains(User $user, Product $product): bool
    {
        return WishlistItem::query()
            ->where('product_id', $product->id)
            ->whereIn('wishlist_id', $user->wishlists()->select('id'))
            ->exists();
    }

    /**
     * Add one unit to the cart and remove the item from the wishlist.
     *
     * @throws ValidationException when the product cannot be added to the cart.
     */
    public function moveToCart(WishlistItem $item, Cart $cart): void
    {
        DB::transaction(function () use ($item, $cart): void {
            $this->carts->add($cart, $item->product, 1);
            $item->delete();
        });
    }
}
