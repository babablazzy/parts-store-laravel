<?php

namespace App\Support;

/**
 * Formats decimal money strings for display without converting them to floats
 * for storage. Works without the intl extension.
 */
class Money
{
    public static function format(string|int|float|null $amount, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? config('store.currency'));
        $symbol = config("store.currency_symbols.{$currency}");
        $number = number_format((float) $amount, 2);

        return $symbol ? $symbol.$number : "{$currency} {$number}";
    }
}
