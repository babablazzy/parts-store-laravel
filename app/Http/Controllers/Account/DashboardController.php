<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\WishlistItem;
use App\Services\Cart\CartService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CartService $carts): View
    {
        $user = $request->user();
        $wishlistIds = $user->wishlists()->pluck('id');

        return view('account.dashboard', [
            'user' => $user,
            'cartCount' => $carts->count($carts->current($user, $request->session())),
            'wishlistCount' => WishlistItem::query()->whereIn('wishlist_id', $wishlistIds)->distinct()->count('product_id'),
            'recentWishlistItems' => WishlistItem::query()->whereIn('wishlist_id', $wishlistIds)
                ->with('product.primaryImage')->latest('id')->limit(4)->get(),
            'defaultShipping' => $user->addresses()->where('is_default_shipping', true)->first(),
            'defaultBilling' => $user->addresses()->where('is_default_billing', true)->first(),
            'addressCount' => $user->addresses()->count(),
            'recentOrders' => $user->orders()->latest('placed_at')->latest('id')->limit(3)->get(),
        ]);
    }
}
