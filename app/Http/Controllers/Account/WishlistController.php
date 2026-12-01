<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Services\Account\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(private WishlistService $wishlists) {}

    public function show(Request $request, ?Wishlist $wishlist = null): View
    {
        $wishlist ??= $this->wishlists->defaultFor($request->user());
        Gate::authorize('view', $wishlist);

        return view('account.wishlist', [
            'wishlist' => $wishlist,
            'items' => $wishlist->items()->with(['product.primaryImage', 'product.brand:id,name'])->get(),
            'wishlists' => $request->user()->wishlists()->withCount('items')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:80']])['name'];
        $wishlist = $this->wishlists->create($request->user(), $name);

        return redirect()->route('account.wishlists.show', $wishlist)->with('toast', "Wishlist “{$wishlist->name}” created.");
    }

    public function update(Request $request, Wishlist $wishlist): RedirectResponse
    {
        Gate::authorize('update', $wishlist);

        $this->wishlists->rename($wishlist, $request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return back()->with('toast', 'Wishlist renamed.');
    }

    public function destroy(Wishlist $wishlist): RedirectResponse
    {
        Gate::authorize('delete', $wishlist);

        $this->wishlists->delete($wishlist);

        return redirect()->route('account.wishlist')->with('toast', "Wishlist “{$wishlist->name}” deleted.");
    }
}
