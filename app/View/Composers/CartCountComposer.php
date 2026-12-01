<?php

namespace App\View\Composers;

use App\Services\Cart\CartService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shares the persisted cart item count with the storefront header and tab bar.
 */
class CartCountComposer
{
    private ?int $count = null;

    public function __construct(private CartService $carts, private Request $request) {}

    public function compose(View $view): void
    {
        $this->count ??= $this->request->hasSession()
            ? $this->carts->count($this->carts->current($this->request->user(), $this->request->session()))
            : 0;

        $view->with('cartCount', $this->count);
    }
}
