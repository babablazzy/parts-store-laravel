<?php

namespace App\Support;

/**
 * Multi-currency rules. Catalogue prices, shipping rates and coupon amounts are
 * stored in the base currency (NGN). Nigerian customers see and pay naira;
 * everyone else sees and pays US dollars, converted at the configured rate.
 *
 * The rate is "base units per 1 unit of the currency" (e.g. 1600 NGN per USD)
 * and is stored on each order, so old orders keep the rate they were charged at.
 */
class Currency
{
    public const string SESSION_KEY = 'currency';

    public static function base(): string
    {
        return strtoupper((string) config('store.currency', 'NGN'));
    }

    /**
     * @return array<int, string>
     */
    public static function supported(): array
    {
        return array_keys(config('store.checkout.exchange_rates'));
    }

    public static function isSupported(?string $currency): bool
    {
        return $currency !== null && in_array(strtoupper($currency), self::supported(), true);
    }

    /**
     * Naira for Nigerian addresses, US dollars everywhere else.
     */
    public static function forCountry(?string $countryCode): string
    {
        return $countryCode === null || strtoupper($countryCode) === (string) config('store.checkout.home_country', 'NG')
            ? self::base()
            : (string) config('store.checkout.international_currency', 'USD');
    }

    /**
     * Base-currency units per one unit of $currency.
     */
    public static function rate(string $currency): string
    {
        return (string) (config('store.checkout.exchange_rates.'.strtoupper($currency)) ?? '1');
    }

    /**
     * Convert a base-currency amount into $currency, rounded to 2 decimals.
     */
    public static function fromBase(string|int|float|null $amount, string $currency): string
    {
        $amount = number_format((float) $amount, 2, '.', '');

        if (strtoupper($currency) === self::base()) {
            return $amount;
        }

        return self::round(bcdiv($amount, self::rate($currency), 6));
    }

    public static function round(string $value): string
    {
        return number_format(round((float) $value, 2), 2, '.', '');
    }

    /**
     * The currency this visitor browses in: their own choice, else their
     * country (Cloudflare header, then account), else the base currency.
     */
    public function visitor(): string
    {
        $request = request();
        $chosen = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        if (self::isSupported($chosen)) {
            return strtoupper($chosen);
        }

        $country = $request->header('CF-IPCountry') ?: $request->user()?->country_code;

        return $country && preg_match('/^[A-Z]{2}$/i', $country) && strtoupper($country) !== 'XX' ? self::forCountry($country) : self::base();
    }

    /**
     * Format a base-currency amount in the visitor's currency.
     */
    public function display(string|int|float|null $baseAmount): string
    {
        $currency = $this->visitor();

        return Money::format(self::fromBase($baseAmount, $currency), $currency);
    }
}
