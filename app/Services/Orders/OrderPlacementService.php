<?php

namespace App\Services\Orders;

use App\Enums\CartStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Checkout\CouponService;
use App\Services\Inventory\InventoryReservationService;
use App\Support\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns a cart into an order: prices it again on the server, snapshots items
 * and addresses, redeems the coupon and reserves stock, all in one transaction.
 * Placing the same checkout twice (double click, refresh) returns the first order.
 */
class OrderPlacementService
{
    public function __construct(
        private CheckoutPricing $pricing,
        private CouponService $coupons,
        private InventoryReservationService $inventory,
        private OrderNotifier $notifier,
    ) {}

    /**
     * @param  array{
     *     checkout_key: string, first_name: string, last_name: string, email: string, phone: string,
     *     country_code: string, state: string, city: string, postal_code?: ?string, street_address: string,
     *     address_line_2?: ?string, billing_same_as_shipping?: bool, billing?: array<string, ?string>,
     *     shipping_method_id: int|string, coupon_code?: ?string, delivery_instructions?: ?string,
     * }  $data
     *
     * @throws ValidationException
     */
    public function place(Cart $cart, array $data, ?User $user): Order
    {
        $existing = Order::query()->where('checkout_key', $data['checkout_key'])->first();

        if ($existing !== null) {
            return $existing;
        }

        $order = DB::transaction(function () use ($cart, $data, $user): Order {
            $cart = Cart::query()->lockForUpdate()->findOrFail($cart->id);

            if (! $cart->isActive()) {
                throw ValidationException::withMessages(['cart' => 'This cart has already been checked out. Start a new cart to place another order.']);
            }

            $pricing = $this->pricing->price($cart, [
                'country_code' => $data['country_code'],
                'state' => $data['state'],
                'shipping_method_id' => $data['shipping_method_id'],
                'coupon_code' => $data['coupon_code'] ?? null,
                'email' => $data['email'],
            ], $user);

            $this->assertPlaceable($pricing);

            $order = new Order([
                'number' => $this->newOrderNumber(),
                'user_id' => $user?->id,
                'checkout_key' => $data['checkout_key'],
                'customer_name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'],
                'currency' => $pricing['currency'],
                'base_currency' => Currency::base(),
                'exchange_rate' => $pricing['exchange_rate'],
                'subtotal' => $pricing['subtotal'],
                'discount_total' => $pricing['discount'],
                'shipping_total' => $pricing['shipping_total'],
                'tax_total' => $pricing['tax'],
                'grand_total' => $pricing['grand_total'],
                'coupon_id' => $pricing['coupon']?->id,
                'coupon_code' => $pricing['coupon']?->code,
                'shipping_method_id' => $pricing['shipping']->method->id,
                'shipping_method_name' => $pricing['shipping']->method->name,
                'shipping_delivery_estimate' => $pricing['shipping']->method->delivery_estimate,
                'shipping_is_estimate' => $pricing['shipping']->isEstimate,
                'total_weight' => $pricing['weight'],
                'delivery_instructions' => $data['delivery_instructions'] ?? null,
                'payment_method' => config('store.payment_gateway'),
                'placed_at' => now(),
                'reservation_expires_at' => now()->addMinutes((int) config('store.checkout.reservation_minutes')),
            ]);
            $order->forceFill([
                'access_token_hash' => bin2hex(random_bytes(32)),
                'status' => OrderStatus::PendingPayment,
                'payment_status' => PaymentStatus::Pending,
            ])->save();

            foreach ($pricing['items'] as $index => $item) {
                $product = $item->product;
                $line = $pricing['lines'][$index];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'mpn' => $product->mpn,
                    'product_slug' => $product->slug,
                    'image_url' => $product->primaryImage?->src('thumb'),
                    'unit_price' => $line['unit_price'],
                    'quantity' => $item->quantity,
                    'discount_amount' => '0.00',
                    'line_total' => $line['line_total'],
                    'unit_weight' => $product->weight,
                ]);
            }

            $this->createAddresses($order, $data);

            if ($pricing['coupon'] !== null) {
                $this->coupons->redeem($pricing['coupon'], $order, $pricing['discount'], $user);
            }

            $this->inventory->reserve($order);

            $order->statusHistory()->create(['to_status' => OrderStatus::PendingPayment, 'user_id' => $user?->id, 'note' => 'Order placed.']);

            $cart->forceFill(['status' => CartStatus::Converted])->save();

            return $order;
        });

        $this->notifier->send($order, 'placed');

        return $order;
    }

    /**
     * @param  array<string, mixed>  $pricing
     *
     * @throws ValidationException
     */
    private function assertPlaceable(array $pricing): void
    {
        if ($pricing['items']->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        if ($pricing['has_blocking_issues']) {
            throw ValidationException::withMessages(['cart' => 'Some items in your cart are no longer available in the quantity you chose. Review your cart to continue.']);
        }

        if ($pricing['coupon_error'] !== null) {
            throw ValidationException::withMessages(['coupon_code' => $pricing['coupon_error']]);
        }

        if ($pricing['shipping'] === null) {
            throw ValidationException::withMessages(['shipping_method_id' => 'Choose a delivery method available for your address.']);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createAddresses(Order $order, array $data): void
    {
        $shipping = [
            'recipient_name' => trim($data['first_name'].' '.$data['last_name']),
            'phone' => $data['phone'],
            'country_code' => strtoupper($data['country_code']),
            'state' => $data['state'],
            'city' => $data['city'],
            'postal_code' => $data['postal_code'] ?? null,
            'street_address' => $data['street_address'],
            'address_line_2' => $data['address_line_2'] ?? null,
        ];

        $order->addresses()->create(['type' => 'shipping'] + $shipping);

        $billing = ($data['billing_same_as_shipping'] ?? true) || empty($data['billing'])
            ? $shipping
            : array_merge($shipping, array_filter($data['billing'], fn (?string $value): bool => $value !== null && $value !== ''));

        $order->addresses()->create(['type' => 'billing'] + $billing);
    }

    private function newOrderNumber(): string
    {
        do {
            $number = config('store.checkout.order_prefix').'-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
