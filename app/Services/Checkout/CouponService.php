<?php

namespace App\Services\Checkout;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Validates coupons and works out their discount. Limits are checked again
 * under a row lock when the order is placed, so two simultaneous checkouts
 * cannot both use a coupon's last redemption.
 */
class CouponService
{
    public function find(?string $code): ?Coupon
    {
        $code = mb_strtoupper(trim((string) $code));

        return $code === '' ? null : Coupon::query()->with(['products:id', 'categories:id'])->where('code', $code)->first();
    }

    /**
     * Discount for the given cart lines. Lines, subtotal and the result are in the base currency;
     * $displayCurrency only changes how amounts appear in error messages.
     *
     * @param  array<int, array{product_id: int, category_id: ?int, line_total: string}>  $lines
     *
     * @throws ValidationException
     */
    public function discountFor(?Coupon $coupon, array $lines, string $subtotal, ?User $user, ?string $email, ?string $displayCurrency = null): string
    {
        if ($coupon === null || ! $coupon->is_active || ($coupon->starts_at !== null && $coupon->starts_at->isFuture())) {
            $this->fail('This coupon code is not valid.');
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            $this->fail('This coupon has expired.');
        }

        if ($coupon->usage_limit !== null && $coupon->redemptions()->count() >= $coupon->usage_limit) {
            $this->fail('This coupon has reached its usage limit.');
        }

        if ($coupon->per_customer_limit !== null && $this->customerRedemptions($coupon, $user, $email) >= $coupon->per_customer_limit) {
            $this->fail('You have already used this coupon the maximum number of times.');
        }

        if ($coupon->minimum_order_amount !== null && bccomp($subtotal, (string) $coupon->minimum_order_amount, 2) < 0) {
            $displayCurrency ??= Currency::base();
            $this->fail('Spend at least '.Money::format(Currency::fromBase($coupon->minimum_order_amount, $displayCurrency), $displayCurrency).' to use this coupon.');
        }

        $eligible = '0.00';

        foreach ($lines as $line) {
            if ($this->appliesTo($coupon, $line['product_id'], $line['category_id'])) {
                $eligible = bcadd($eligible, $line['line_total'], 2);
            }
        }

        if (bccomp($eligible, '0', 2) <= 0) {
            $this->fail('This coupon does not apply to the items in your cart.');
        }

        $discount = $coupon->type === CouponType::Percentage
            ? bcdiv(bcmul($eligible, (string) $coupon->value, 4), '100', 2)
            : bcadd((string) $coupon->value, '0', 2);

        if ($coupon->maximum_discount !== null && bccomp($discount, (string) $coupon->maximum_discount, 2) > 0) {
            $discount = bcadd((string) $coupon->maximum_discount, '0', 2);
        }

        return bccomp($discount, $eligible, 2) > 0 ? $eligible : $discount;
    }

    /**
     * Record that an order used the coupon. Must run inside the order transaction.
     *
     * @throws ValidationException when another order reached the coupon's limits meanwhile.
     */
    public function redeem(Coupon $coupon, Order $order, string $discount, ?User $user): void
    {
        $locked = Coupon::query()->lockForUpdate()->findOrFail($coupon->id);

        if ($locked->usage_limit !== null && $locked->redemptions()->count() >= $locked->usage_limit) {
            $this->fail('This coupon has just reached its usage limit. Remove it to continue.');
        }

        if ($locked->per_customer_limit !== null && $this->customerRedemptions($locked, $user, $order->email) >= $locked->per_customer_limit) {
            $this->fail('You have already used this coupon the maximum number of times.');
        }

        CouponRedemption::create([
            'coupon_id' => $locked->id,
            'order_id' => $order->id,
            'user_id' => $user?->id,
            'email' => mb_strtolower($order->email),
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Give the redemption back (the order was cancelled).
     */
    public function release(Order $order): void
    {
        CouponRedemption::query()->where('order_id', $order->id)->delete();
    }

    private function appliesTo(Coupon $coupon, int $productId, ?int $categoryId): bool
    {
        return match ($coupon->applies_to) {
            CouponScope::All => true,
            CouponScope::Products => $coupon->products->contains('id', $productId),
            CouponScope::Categories => $categoryId !== null && $coupon->categories->contains('id', $categoryId),
        };
    }

    private function customerRedemptions(Coupon $coupon, ?User $user, ?string $email): int
    {
        $email = mb_strtolower(trim((string) $email));

        if ($user === null && $email === '') {
            return 0;
        }

        return $coupon->redemptions()
            ->where(function (Builder $query) use ($user, $email): void {
                if ($user !== null) {
                    $query->orWhere('user_id', $user->id);
                }

                if ($email !== '') {
                    $query->orWhere('email', $email);
                }
            })
            ->count();
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['coupon_code' => $message]);
    }
}
