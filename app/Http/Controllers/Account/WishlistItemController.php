<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\Account\WishlistService;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class WishlistItemController extends Controller
{
    public function __construct(private WishlistService $wishlists) {}

    /**
     * Toggle a product in a wishlist (the default one unless another is chosen).
     * Used by the heart button on product pages.
     */
    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'wishlist_id' => ['nullable', 'integer'],
        ]);

        $wishlist = isset($validated['wishlist_id'])
            ? Wishlist::query()->findOrFail($validated['wishlist_id'])
            : $this->wishlists->defaultFor($request->user());
        Gate::authorize('update', $wishlist);

        $product = Product::query()->findOrFail($validated['product_id']);
        $saved = $this->wishlists->toggle($wishlist, $product);
        $message = $saved ? "Saved to {$wishlist->name}." : "Removed from {$wishlist->name}.";

        return $request->expectsJson()
            ? response()->json(['saved' => $saved, 'message' => $message])
            : back()->with('toast', $message);
    }

    public function destroy(Request $request, WishlistItem $item): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $item->wishlist);

        $item->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Removed from your wishlist.'])
            : back()->with('toast', 'Removed from your wishlist.');
    }

    public function moveToCart(Request $request, WishlistItem $item, CartService $carts): RedirectResponse
    {
        Gate::authorize('update', $item->wishlist);

        $name = $item->product->name;
        $this->wishlists->moveToCart($item, $carts->current($request->user(), $request->session(), create: true));

        return back()->with('toast', "{$name} moved to your cart.");
    }
}
