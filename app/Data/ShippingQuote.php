<?php

namespace App\Data;

use App\Models\ShippingMethod;
use App\Support\Currency;
use App\Support\Money;

/**
 * The price of one shipping method for one cart and destination. $amount is in the
 * base currency; toArray() converts it to the currency the customer pays in.
 */
final readonly class ShippingQuote
{
    public function __construct(
        public ShippingMethod $method,
        public string $amount,
        public bool $isFree,
        public bool $isEstimate = true,
    ) {}

    /**
     * @return array{id: int, code: string, name: string, description: ?string, delivery_estimate: ?string, amount: string, formatted_amount: string, is_free: bool, is_estimate: bool, free_shipping_threshold: ?string}
     */
    public function toArray(string $currency): array
    {
        $amount = Currency::fromBase($this->amount, $currency);

        return [
            'id' => $this->method->id,
            'code' => $this->method->code,
            'name' => $this->method->name,
            'description' => $this->method->description,
            'delivery_estimate' => $this->method->delivery_estimate,
            'amount' => $amount,
            'formatted_amount' => $this->isFree ? 'Free' : Money::format($amount, $currency),
            'is_free' => $this->isFree,
            'is_estimate' => $this->isEstimate,
            'free_shipping_threshold' => $this->method->free_shipping_threshold !== null ? Currency::fromBase($this->method->free_shipping_threshold, $currency) : null,
        ];
    }
}
