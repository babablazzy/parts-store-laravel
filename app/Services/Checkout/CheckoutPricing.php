<?php

namespace App\Services\Checkout;

use App\Contracts\ShippingRateProvider;
use App\Data\ShippingQuote;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\User;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Works out every checkout amount on the server from live product prices.
 * Browser-supplied totals are never trusted: the summary shown in checkout and
 * the order that gets placed both come from this class.
 *
 * Rules (coupons, free-shipping thresholds, rates) are applied in the base
 * currency (NGN). The result is then converted into the currency the customer
 * pays in: naira for Nigerian delivery addresses, US dollars for the rest.
 */
class CheckoutPricing
{
    public function __construct(private CouponService $coupons, private ShippingRateProvider $shipping) {}

    /**
     * @param  array{country_code?: ?string, state?: ?string, shipping_method_id?: int|string|null, coupon_code?: ?string, email?: ?string}  $input
     * @return array{
     *     currency: string,
     *     exchange_rate: string,
     *     items: Collection<int, CartItem>,
     *     lines: array<int, array{product_id: int, category_id: ?int, name: string, sku: string, quantity: int, unit_price: string, line_total: string, weight: string, image: ?string, issue: ?string}>,
     *     has_blocking_issues: bool,
     *     subtotal: string,
     *     coupon: ?Coupon,
     *     coupon_code: ?string,
     *     coupon_error: ?string,
     *     discount: string,
     *     weight: string,
     *     shipping_options: array<int, ShippingQuote>,
     *     shipping: ?ShippingQuote,
     *     shipping_total: string,
     *     tax: string,
     *     grand_total: string,
     * }
     */
    public function price(Cart $cart, array $input, ?User $user): array
    {
        $country = filled($input['country_code'] ?? null) ? strtoupper((string) $input['country_code']) : null;
        $currency = $country !== null ? Currency::forCountry($country) : app(Currency::class)->visitor();

        $items = $cart->items()->with(['product.primaryImage'])->get();
        $baseSubtotal = '0.00';
        $subtotal = '0.00';
        $weight = '0.000';
        $lines = [];
        $baseLines = [];
        $hasBlockingIssues = $items->isEmpty();

        foreach ($items as $item) {
            $product = $item->product;
            $issue = match (true) {
                ! $product->isPublished() => 'No longer available.',
                $country !== null && $country !== config('store.checkout.home_country', 'NG') && ! $product->ships_internationally => 'Can only be delivered within Nigeria. Remove it to continue.',
                ! $product->stockStatus()->isPurchasable() => 'Out of stock.',
                ! $product->allow_backorders && $item->quantity > $product->availableQuantity() => "Only {$product->availableQuantity()} available.",
                default => null,
            };
            $hasBlockingIssues = $hasBlockingIssues || $issue !== null;

            $baseUnit = bcadd((string) $product->currentPrice(), '0', 2);
            $baseLineTotal = bcmul($baseUnit, (string) $item->quantity, 2);
            $unitPrice = Currency::fromBase($baseUnit, $currency);
            $lineTotal = bcmul($unitPrice, (string) $item->quantity, 2);
            $lineWeight = bcmul((string) ($product->weight ?? '0'), (string) $item->quantity, 3);

            $baseSubtotal = bcadd($baseSubtotal, $baseLineTotal, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);
            $weight = bcadd($weight, $lineWeight, 3);
            $baseLines[] = ['product_id' => $product->id, 'category_id' => $product->category_id, 'line_total' => $baseLineTotal];

            $lines[] = [
                'product_id' => $product->id,
                'category_id' => $product->category_id,
                'name' => $product->name,
                'sku' => $product->sku,
                'quantity' => $item->quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'weight' => $lineWeight,
                'image' => $product->primaryImage?->src('thumb'),
                'issue' => $issue,
            ];
        }

        [$coupon, $baseDiscount, $couponError] = $this->applyCoupon($input['coupon_code'] ?? null, $baseLines, $baseSubtotal, $user, $input['email'] ?? null, $currency);

        $options = $country !== null && ! in_array($country, (array) config('shipping.blocked_countries'), true)
            ? $this->shipping->quotes($country, $input['state'] ?? null, bcsub($baseSubtotal, $baseDiscount, 2), $weight)->all()
            : [];
        $selected = collect($options)->first(fn (ShippingQuote $quote): bool => (string) $quote->method->id === (string) ($input['shipping_method_id'] ?? ''));

        $discount = Currency::fromBase($baseDiscount, $currency);
        $discount = bccomp($discount, $subtotal, 2) > 0 ? $subtotal : $discount;
        $merchandise = bcsub($subtotal, $discount, 2);
        $shippingTotal = Currency::fromBase($selected?->amount ?? '0', $currency);

        $taxRate = (string) config('store.checkout.tax_rate', '0');
        $tax = bccomp($taxRate, '0', 4) > 0 ? Currency::round(bcdiv(bcmul($merchandise, $taxRate, 4), '100', 4)) : '0.00';

        return [
            'currency' => $currency,
            'exchange_rate' => Currency::rate($currency),
            'items' => $items,
            'lines' => $lines,
            'has_blocking_issues' => $hasBlockingIssues,
            'subtotal' => $subtotal,
            'coupon' => $coupon,
            'coupon_code' => $coupon?->code,
            'coupon_error' => $couponError,
            'discount' => $discount,
            'weight' => $weight,
            'shipping_options' => $options,
            'shipping' => $selected,
            'shipping_total' => $shippingTotal,
            'tax' => $tax,
            'grand_total' => bcadd(bcadd($merchandise, $shippingTotal, 2), $tax, 2),
        ];
    }

    /**
     * JSON for the checkout page's live order summary.
     *
     * @param  array<string, mixed>  $pricing  The result of price().
     * @return array<string, mixed>
     */
    public function toJson(array $pricing): array
    {
        $currency = $pricing['currency'];

        return [
            'currency' => $currency,
            'currency_note' => $currency === Currency::base()
                ? null
                : 'Prices are in US dollars because your delivery address is outside Nigeria ('.Money::format('1', $currency).' = '.Money::format($pricing['exchange_rate'], Currency::base()).').',
            'lines' => collect($pricing['lines'])->map(fn (array $line): array => $line + [
                'formatted_unit_price' => Money::format($line['unit_price'], $currency),
                'formatted_line_total' => Money::format($line['line_total'], $currency),
            ])->all(),
            'has_blocking_issues' => $pricing['has_blocking_issues'],
            'subtotal' => Money::format($pricing['subtotal'], $currency),
            'coupon_code' => $pricing['coupon_code'],
            'coupon_error' => $pricing['coupon_error'],
            'discount' => bccomp($pricing['discount'], '0', 2) > 0 ? Money::format($pricing['discount'], $currency) : null,
            'shipping_options' => collect($pricing['shipping_options'])->map(fn (ShippingQuote $quote): array => $quote->toArray($currency))->all(),
            'shipping_method_id' => $pricing['shipping']?->method->id,
            'shipping' => $pricing['shipping'] ? ($pricing['shipping']->isFree ? 'Free' : Money::format($pricing['shipping_total'], $currency)) : null,
            'tax' => bccomp($pricing['tax'], '0', 2) > 0 ? Money::format($pricing['tax'], $currency) : null,
            'tax_label' => config('store.checkout.tax_label'),
            'grand_total' => Money::format($pricing['grand_total'], $currency),
        ];
    }

    /**
     * @param  array<int, array{product_id: int, category_id: ?int, line_total: string}>  $lines  Base-currency lines.
     * @return array{0: ?Coupon, 1: string, 2: ?string}
     */
    private function applyCoupon(?string $code, array $lines, string $subtotal, ?User $user, ?string $email, string $currency): array
    {
        if (blank($code)) {
            return [null, '0.00', null];
        }

        $coupon = $this->coupons->find($code);

        try {
            return [$coupon, $this->coupons->discountFor($coupon, $lines, $subtotal, $user, $email, $currency), null];
        } catch (ValidationException $exception) {
            return [null, '0.00', $exception->errors()['coupon_code'][0] ?? $exception->getMessage()];
        }
    }
}
