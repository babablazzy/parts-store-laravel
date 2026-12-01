<?php

namespace App\Services\Cart;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Currency;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Database-backed cart for guests (identified by a random token kept in their
 * session) and customers (one active cart each).
 *
 * Prices are never accepted from the browser: every total is recalculated
 * from current product prices with decimal-safe (bcmath) arithmetic.
 * Stock is checked against available quantity; units are reserved when an order is placed.
 */
class CartService
{
    public const string SESSION_KEY = 'cart_token';

    public const int MAX_LINE_QUANTITY = 999;

    public const int GUEST_CART_DAYS = 30;

    /**
     * The visitor's active cart, optionally creating it.
     */
    public function current(?User $user, Session $session, bool $create = false): ?Cart
    {
        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->first();

            return $cart ?? ($create ? $this->createForUser($user) : null);
        }

        $token = $session->get(self::SESSION_KEY);
        $cart = $token ? $this->guestCart($token) : null;

        if ($cart || ! $create) {
            return $cart;
        }

        $token = Str::random(48);
        $session->put(self::SESSION_KEY, $token);

        return Cart::create([
            'session_id' => $token,
            'currency' => config('store.currency'),
            'status' => CartStatus::Active,
            'expires_at' => now()->addDays(self::GUEST_CART_DAYS),
        ]);
    }

    public function guestCart(string $token): ?Cart
    {
        return Cart::query()
            ->where('session_id', $token)
            ->whereNull('user_id')
            ->where('status', CartStatus::Active)
            ->first();
    }

    /**
     * @throws ValidationException when the product cannot be bought in that quantity.
     */
    public function add(Cart $cart, Product $product, int $quantity): CartItem
    {
        $this->assertValidQuantity($quantity);
        $this->assertPurchasable($product);

        return DB::transaction(function () use ($cart, $product, $quantity): CartItem {
            $item = $cart->items()->where('product_id', $product->id)->where('variant_key', 0)->lockForUpdate()->first();
            $newQuantity = ($item?->quantity ?? 0) + $quantity;

            $this->assertStockAvailable($product, $newQuantity, $item?->quantity ?? 0);

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                $item = $cart->items()->create(['product_id' => $product->id, 'variant_key' => 0, 'quantity' => $newQuantity]);
            }

            $cart->touch();

            return $item;
        });
    }

    /**
     * @throws ValidationException
     */
    public function updateQuantity(CartItem $item, int $quantity): CartItem
    {
        $this->assertValidQuantity($quantity);

        $product = Product::query()->findOrFail($item->product_id);
        $this->assertPurchasable($product);
        $this->assertStockAvailable($product, $quantity);

        $item->update(['quantity' => $quantity]);
        $item->cart->touch();

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    /**
     * Whether an item belongs to the given cart (ownership check for item routes).
     */
    public function owns(?Cart $cart, CartItem $item): bool
    {
        return $cart !== null && $item->cart_id === $cart->id;
    }

    /**
     * Server-calculated cart contents and totals. Lines that can no longer be
     * bought are flagged and excluded from the subtotal.
     *
     * @return array{count: int, subtotal: string, formatted_subtotal: string, currency: string, has_issues: bool, items: array<int, array<string, mixed>>}
     */
    public function summary(?Cart $cart): array
    {
        $currency = $cart?->currency ?? config('store.currency');
        $items = $cart ? $cart->items()->with(['product.primaryImage', 'product.brand:id,name'])->get() : collect();
        $subtotal = '0.00';
        $lines = [];

        foreach ($items as $item) {
            $product = $item->product;
            $issue = $this->issueFor($product, $item->quantity);
            $unitPrice = $product->currentPrice();
            $lineTotal = bcmul((string) $unitPrice, (string) $item->quantity, 2);

            if ($issue === null || $issue['blocking'] === false) {
                $subtotal = bcadd($subtotal, $lineTotal, 2);
            }

            $lines[] = [
                'id' => $item->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'brand' => $product->brand?->name,
                'url' => route('products.show', $product),
                'image' => $product->primaryImage?->src('thumb'),
                'quantity' => $item->quantity,
                'max_quantity' => $product->allow_backorders ? self::MAX_LINE_QUANTITY : min(self::MAX_LINE_QUANTITY, $product->availableQuantity()),
                'unit_price' => $unitPrice,
                'formatted_unit_price' => app(Currency::class)->display($unitPrice),
                'formatted_regular_price' => $product->isOnSale() ? $product->formattedRegularPrice() : null,
                'line_total' => $lineTotal,
                'formatted_line_total' => app(Currency::class)->display($lineTotal),
                'stock_label' => $product->stockStatus()->label(),
                'issue' => $issue['message'] ?? null,
                'issue_blocking' => $issue['blocking'] ?? false,
            ];
        }

        return [
            'count' => (int) $items->sum('quantity'),
            'subtotal' => $subtotal,
            'formatted_subtotal' => app(Currency::class)->display($subtotal),
            'currency' => $currency,
            'display_currency' => app(Currency::class)->visitor(),
            'has_issues' => collect($lines)->contains(fn (array $line): bool => $line['issue'] !== null),
            'items' => $lines,
        ];
    }

    public function count(?Cart $cart): int
    {
        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    /**
     * Merge a guest cart into the customer's active cart after sign-in.
     * Quantities of matching products are combined and capped at available
     * stock; unavailable products are skipped. Safe to call twice: a cart that
     * has already been merged is ignored.
     *
     * @return array{merged: int, adjusted: array<int, string>, skipped: array<int, string>}
     */
    public function merge(Cart $guestCart, User $user): array
    {
        $report = ['merged' => 0, 'adjusted' => [], 'skipped' => []];

        DB::transaction(function () use ($guestCart, $user, &$report): void {
            $guest = Cart::query()->lockForUpdate()->find($guestCart->id);

            if (! $guest || ! $guest->isActive() || $guest->user_id !== null) {
                return;
            }

            $target = $this->current($user, app('session.store'), create: true);
            $target = Cart::query()->lockForUpdate()->find($target->id);

            foreach ($guest->items()->with('product')->get() as $guestItem) {
                $product = $guestItem->product;

                if ($product === null || ! $product->isPublished() || ! $product->stockStatus()->isPurchasable()) {
                    $report['skipped'][] = $product?->name ?? 'A product that no longer exists';

                    continue;
                }

                $existing = $target->items()->where('product_id', $product->id)->where('variant_key', $guestItem->variant_key)->first();
                $wanted = ($existing?->quantity ?? 0) + $guestItem->quantity;
                $allowed = $product->allow_backorders ? self::MAX_LINE_QUANTITY : min(self::MAX_LINE_QUANTITY, $product->availableQuantity());
                $quantity = min($wanted, $allowed);

                if ($quantity < $wanted) {
                    $report['adjusted'][] = $product->name;
                }

                $target->items()->updateOrCreate(
                    ['product_id' => $product->id, 'variant_key' => $guestItem->variant_key],
                    ['product_variant_id' => $guestItem->product_variant_id, 'quantity' => $quantity],
                );
                $report['merged']++;
            }

            $guest->forceFill(['status' => CartStatus::Merged, 'merged_into_cart_id' => $target->id])->save();
            $target->touch();
        });

        return $report;
    }

    /**
     * @throws ValidationException
     */
    public function assertPurchasable(Product $product): void
    {
        if (! $product->isPublished()) {
            throw ValidationException::withMessages(['product' => 'This product is not available.']);
        }

        if (! $product->stockStatus()->isPurchasable()) {
            throw ValidationException::withMessages(['quantity' => "{$product->name} is out of stock."]);
        }
    }

    private function createForUser(User $user): Cart
    {
        try {
            return Cart::create(['user_id' => $user->id, 'currency' => config('store.currency'), 'status' => CartStatus::Active]);
        } catch (QueryException) {
            // Another request created the cart at the same moment (unique active_user_id).
            return Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->firstOrFail();
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertValidQuantity(int $quantity): void
    {
        if ($quantity < 1 || $quantity > self::MAX_LINE_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'Choose a quantity between 1 and '.self::MAX_LINE_QUANTITY.'.']);
        }
    }

    /**
     * @throws ValidationException
     */
    private function assertStockAvailable(Product $product, int $quantity, int $alreadyInCart = 0): void
    {
        if ($product->allow_backorders || $quantity <= $product->availableQuantity()) {
            return;
        }

        $message = $alreadyInCart > 0
            ? "Only {$product->availableQuantity()} available and you already have {$alreadyInCart} in your cart."
            : "Only {$product->availableQuantity()} available.";

        throw ValidationException::withMessages(['quantity' => $message]);
    }

    /**
     * @return array{message: string, blocking: bool}|null
     */
    private function issueFor(Product $product, int $quantity): ?array
    {
        return match (true) {
            ! $product->isPublished() => ['message' => 'No longer available. Remove it to continue.', 'blocking' => true],
            ! $product->stockStatus()->isPurchasable() => ['message' => 'Out of stock. Remove it to continue.', 'blocking' => true],
            ! $product->allow_backorders && $quantity > $product->availableQuantity() => ['message' => "Only {$product->availableQuantity()} available. Reduce the quantity.", 'blocking' => true],
            default => null,
        };
    }
}
