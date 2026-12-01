<?php

namespace App\Services\Settings;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Admin-editable settings layered over config. Each setting maps to a config
 * key, so code keeps reading config() and a saved value simply overrides the
 * .env default. Secrets are encrypted with the app key and never shown again.
 */
class SettingsStore
{
    private const string CACHE_KEY = 'settings.v1';

    /**
     * @var array<string, ?string>|null
     */
    private ?array $resolved = null;

    /**
     * Setting key => [config key, is secret].
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    public const array DEFINITIONS = [
        // Store, prices and checkout
        'store.name' => ['store.name', false],
        'store.tagline' => ['store.tagline', false],
        'checkout.ngn_per_usd' => ['store.checkout.exchange_rates.USD', false],
        'checkout.tax_rate' => ['store.checkout.tax_rate', false],
        'checkout.tax_label' => ['store.checkout.tax_label', false],
        'checkout.reservation_minutes' => ['store.checkout.reservation_minutes', false],
        'stock.low_threshold' => ['store.low_stock_threshold', false],

        // GIG Logistics
        'gig.enabled' => ['services.gig.enabled', false],
        'gig.base_url' => ['services.gig.base_url', false],
        'gig.email' => ['services.gig.email', false],
        'gig.password' => ['services.gig.password', true],
        'gig.customer_code' => ['services.gig.customer_code', false],
        'gig.tracking_url' => ['services.gig.tracking_url', false],
        'gig.intl_logistics_company' => ['services.gig.intl_logistics_company', false],
        'gig.intl_delivery_type' => ['services.gig.intl_delivery_type', false],

        // Shipping origin (where parcels are dispatched from)
        'origin.name' => ['shipping.origin.name', false],
        'origin.phone' => ['shipping.origin.phone', false],
        'origin.address' => ['shipping.origin.address', false],
        'origin.city' => ['shipping.origin.city', false],
        'origin.state' => ['shipping.origin.state', false],
        'origin.latitude' => ['shipping.origin.latitude', false],
        'origin.longitude' => ['shipping.origin.longitude', false],
        'origin.gig_station_id' => ['shipping.origin.gig_station_id', false],

        // Default package used when a product has no dimensions
        'package.weight' => ['shipping.default_package.weight', false],
        'package.length' => ['shipping.default_package.length', false],
        'package.width' => ['shipping.default_package.width', false],
        'package.height' => ['shipping.default_package.height', false],
        'shipping.blocked_countries' => ['shipping.blocked_countries', false],

        // Email
        'mail.from_address' => ['mail.from.address', false],
        'mail.from_name' => ['mail.from.name', false],
        'mail.resend_key' => ['services.resend.key', true],
        'mail.resend_webhook_secret' => ['services.resend.webhook_secret', true],
        'mail.admin_alerts' => ['store.notifications.admin_email', false],

        // SEO and analytics
        'seo.home_title' => ['seo.home_title', false],
        'seo.home_description' => ['seo.home_description', false],
        'seo.default_image' => ['seo.default_image', false],
        'seo.google_site_verification' => ['seo.google_site_verification', false],
        'analytics.ga4_id' => ['services.analytics.ga4_id', false],
        'analytics.gtm_id' => ['services.analytics.gtm_id', false],

        // Support and contact
        'contact.email' => ['store.contact.email', false],
        'contact.phone' => ['store.contact.phone', false],
        'contact.whatsapp' => ['store.contact.whatsapp', false],
        'contact.address' => ['store.contact.address', false],
        'contact.business_hours' => ['store.contact.business_hours', false],
        'chat.enabled' => ['store.chat.enabled', false],
        'chat.welcome' => ['store.chat.welcome', false],
    ];

    /**
     * Apply saved settings to the running config. Safe before migrations have run.
     */
    public function applyToConfig(): void
    {
        foreach ($this->all() as $key => $value) {
            if (isset(self::DEFINITIONS[$key]) && $value !== null && $value !== '') {
                config([self::DEFINITIONS[$key][0] => $this->cast($key, $value)]);
            }
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return $value === null || $value === '' ? $default : $this->cast($key, $value);
    }

    public function has(string $key): bool
    {
        return filled($this->all()[$key] ?? null);
    }

    /**
     * Save settings. A blank secret keeps the stored one (forms never echo secrets back).
     *
     * @param  array<string, mixed>  $values
     */
    public function save(array $values, ?User $user = null): void
    {
        foreach ($values as $key => $value) {
            if (! isset(self::DEFINITIONS[$key])) {
                continue;
            }

            $isSecret = self::DEFINITIONS[$key][1];
            $value = is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? implode(',', $value) : ($value === null ? null : trim((string) $value)));

            if ($isSecret && ($value === null || $value === '')) {
                continue;
            }

            Setting::query()->updateOrCreate(['key' => $key], [
                'value' => $isSecret ? Crypt::encryptString($value) : $value,
                'is_encrypted' => $isSecret,
                'updated_by' => $user?->id,
            ]);
        }

        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
        $this->applyToConfig();
    }

    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();
        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
    }

    /**
     * Last four characters of a stored secret, for "saved (…abcd)" hints.
     */
    public function secretHint(string $key): ?string
    {
        $value = $this->all()[$key] ?? null;

        return filled($value) ? '…'.mb_substr((string) $value, -4) : null;
    }

    /**
     * @return array<string, ?string>
     */
    private function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        try {
            // The cache holds secrets still encrypted; they are decrypted only in memory.
            $rows = Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::query()
                ->get(['key', 'value', 'is_encrypted'])
                ->mapWithKeys(fn (Setting $setting): array => [$setting->key => [$setting->value, $setting->is_encrypted]])
                ->all());
        } catch (Throwable) {
            // Table not migrated yet (fresh install or tests): fall back to .env config.
            return [];
        }

        return $this->resolved = collect($rows)->map(fn (array $row, string $key): ?string => $this->decrypt($key, $row[0], (bool) $row[1]))->all();
    }

    private function decrypt(string $key, ?string $value, bool $isEncrypted): ?string
    {
        if (! $isEncrypted || $value === null) {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            Log::warning('A stored secret setting could not be decrypted (was APP_KEY changed?).', ['key' => $key]);

            return null;
        }
    }

    private function cast(string $key, string $value): mixed
    {
        return match (true) {
            in_array($key, ['gig.enabled', 'chat.enabled'], true) => $value === '1',
            in_array($key, ['checkout.reservation_minutes', 'stock.low_threshold'], true) => (int) $value,
            $key === 'shipping.blocked_countries' => array_values(array_filter(array_map(fn (string $code): string => strtoupper(trim($code)), explode(',', $value)))),
            default => $value,
        };
    }
}
