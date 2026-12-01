<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Cart page and cart operations. Operations answer JSON for the Alpine UI
 * (with server-calculated totals) and redirect back for plain form posts.
 */
class CartController extends Controller
{
    public function __construct(private CartService $carts) {}

    public function show(Request $request): View
    {
        return view('storefront.cart.show', [
            'cart' => $this->carts->summary($this->carts->current($request->user(), $request->session())),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        return response()->json(['cart' => $this->carts->summary($this->carts->current($request->user(), $request->session()))]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_LINE_QUANTITY],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $cart = $this->carts->current($request->user(), $request->session(), create: true);
        $this->carts->add($cart, $product, (int) $validated['quantity']);

        return $this->respond($request, "{$product->name} was added to your cart.");
    }

    public function update(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_LINE_QUANTITY]]);
        $this->carts->updateQuantity($item, (int) $validated['quantity']);

        return $this->respond($request, 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $this->carts->remove($item);

        return $this->respond($request, 'Item removed from your cart.');
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $cart = $this->carts->current($request->user(), $request->session());

        if ($cart) {
            $this->carts->clear($cart);
        }

        return $this->respond($request, 'Your cart is now empty.');
    }

    /**
     * Items can only be changed through the cart they belong to. Another
     * visitor's item looks exactly like one that does not exist.
     */
    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($this->carts->owns($this->carts->current($request->user(), $request->session()), $item), 404);
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $this->carts->summary($this->carts->current($request->user(), $request->session())),
            ]);
        }

        return back()->with('toast', $message);
    }
}
