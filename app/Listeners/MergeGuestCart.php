<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Session\Session;

/**
 * When a visitor signs in or registers, move their guest cart into their account cart.
 */
class MergeGuestCart
{
    public function __construct(private CartService $carts, private Session $session) {}

    public function handle(Login $event): void
    {
        $token = $this->session->get(CartService::SESSION_KEY);

        if (! $token || ! $event->user instanceof User) {
            return;
        }

        $guestCart = $this->carts->guestCart($token);
        $this->session->forget(CartService::SESSION_KEY);

        if ($guestCart === null) {
            return;
        }

        $report = $this->carts->merge($guestCart, $event->user);

        if ($report['adjusted'] !== [] || $report['skipped'] !== []) {
            $this->session->flash('cart_merge_notice', $report);
        }
    }
}
