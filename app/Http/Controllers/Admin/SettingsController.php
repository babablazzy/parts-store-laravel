<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShippingProviderException;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Settings\SettingsStore;
use App\Services\Shipping\Gig\GigClient;
use App\Services\Shipping\Gig\GigLogisticsCarrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

/**
 * Integration and store settings (GIG Logistics, shipping origin, email,
 * support). Secrets are encrypted and never shown again after saving.
 */
class SettingsController extends Controller
{
    /**
     * Settings that hold secrets: their inputs start empty and a blank value keeps the stored one.
     *
     * @var array<int, string>
     */
    private const array SECRETS = ['gig.password', 'mail.resend_key', 'mail.resend_webhook_secret'];

    public function __construct(private SettingsStore $settings, private AuditLogger $audit) {}

    public function edit(): View
    {
        $values = collect(SettingsStore::DEFINITIONS)
            ->reject(fn (array $definition, string $key): bool => in_array($key, self::SECRETS, true))
            ->map(fn (array $definition): mixed => is_array($value = config($definition[0])) ? implode(', ', $value) : $value)
            ->all();

        return view('admin.settings.edit', [
            'values' => $values,
            'secretHints' => collect(self::SECRETS)->mapWithKeys(fn (string $key): array => [$key => $this->settings->secretHint($key) ?? (filled(config(SettingsStore::DEFINITIONS[$key][0])) ? 'set in .env' : null)])->all(),
            'mailer' => config('mail.default'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = collect($request->input('settings', []))->mapWithKeys(fn (mixed $value, string $key): array => [str_replace('__', '.', $key) => $value])->all();
        $input['gig.enabled'] = (bool) ($input['gig.enabled'] ?? false);
        $input['chat.enabled'] = (bool) ($input['chat.enabled'] ?? false);

        $validated = Validator::make(Arr::undot($input), [
            'store.name' => ['nullable', 'string', 'max:80'],
            'store.tagline' => ['nullable', 'string', 'max:120'],
            'checkout.ngn_per_usd' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'checkout.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'checkout.tax_label' => ['nullable', 'string', 'max:30'],
            'checkout.reservation_minutes' => ['nullable', 'integer', 'min:10', 'max:2880'],
            'stock.low_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'gig.enabled' => ['boolean'],
            'gig.base_url' => ['nullable', 'url:https', 'max:255'],
            'gig.email' => ['nullable', 'email', 'max:255'],
            'gig.password' => ['nullable', 'string', 'max:255'],
            'gig.customer_code' => ['nullable', 'string', 'max:50'],
            'gig.tracking_url' => ['nullable', 'url:https', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && ! str_contains((string) $value, '{waybill}')) {
                    $fail('The tracking URL must contain {waybill} where the waybill number goes.');
                }
            }],
            'gig.intl_logistics_company' => ['nullable', 'integer', 'min:0'],
            'gig.intl_delivery_type' => ['nullable', 'integer', 'min:0'],
            'origin.name' => ['nullable', 'string', 'max:150'],
            'origin.phone' => ['nullable', 'string', 'max:30'],
            'origin.address' => ['nullable', 'string', 'max:255'],
            'origin.city' => ['nullable', 'string', 'max:100'],
            'origin.state' => ['nullable', 'string', 'max:100'],
            'origin.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'origin.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'origin.gig_station_id' => ['nullable', 'integer', 'min:1'],
            'package.weight' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'package.length' => ['nullable', 'numeric', 'gt:0', 'max:500'],
            'package.width' => ['nullable', 'numeric', 'gt:0', 'max:500'],
            'package.height' => ['nullable', 'numeric', 'gt:0', 'max:500'],
            'shipping.blocked_countries' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail): void {
                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $code) {
                    if (! array_key_exists(strtoupper($code), config('countries.list'))) {
                        $fail("“{$code}” is not a country code.");
                    }
                }
            }],
            'mail.from_address' => ['nullable', 'email', 'max:255'],
            'mail.from_name' => ['nullable', 'string', 'max:100'],
            'mail.resend_key' => ['nullable', 'string', 'starts_with:re_', 'max:255'],
            'mail.resend_webhook_secret' => ['nullable', 'string', 'starts_with:whsec_', 'max:255'],
            'mail.admin_alerts' => ['nullable', 'email', 'max:255'],
            'contact.email' => ['nullable', 'email', 'max:255'],
            'contact.phone' => ['nullable', 'string', 'max:30'],
            'contact.whatsapp' => ['nullable', 'string', 'max:30'],
            'contact.address' => ['nullable', 'string', 'max:255'],
            'contact.business_hours' => ['nullable', 'string', 'max:150'],
            'seo.home_title' => ['nullable', 'string', 'max:70'],
            'seo.home_description' => ['nullable', 'string', 'max:160'],
            'seo.default_image' => ['nullable', 'url:https', 'max:500'],
            'seo.google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'analytics.ga4_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,15}$/'],
            'analytics.gtm_id' => ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'chat.enabled' => ['boolean'],
            'chat.welcome' => ['nullable', 'string', 'max:300'],
        ])->validate();
        $validated = Arr::dot($validated);

        $this->settings->save($validated, $request->user());
        app(GigClient::class)->forgetToken();
        cache()->forget('gig.local-stations');

        $this->audit->log('settings.updated', null, 'Updated store settings.', [
            'keys' => array_keys(array_filter($validated, fn (mixed $value): bool => $value !== null && $value !== '')),
        ]);

        return redirect()->route('admin.settings.edit')->with('toast', 'Settings saved.');
    }

    /**
     * Check the GIG credentials by signing in and loading the station list.
     */
    public function testGig(GigLogisticsCarrier $gig): RedirectResponse
    {
        try {
            $stations = $gig->localStations();
        } catch (ShippingProviderException $exception) {
            return back()->with('toast', $exception->getMessage())->with('toast_type', 'error');
        }

        return back()->with('toast', 'Connected to GIG Logistics. '.count($stations).' stations found.');
    }

    /**
     * Send a test email to the signed-in admin through the configured mailer.
     */
    public function testEmail(Request $request): RedirectResponse
    {
        $request->validate(['confirm' => ['nullable']]);

        try {
            Mail::raw('This is a test email from '.config('store.name').'. If you received it, email delivery is working.', function ($message) use ($request): void {
                $message->to($request->user()->email)->subject(config('store.name').': test email');
            });
        } catch (Throwable $exception) {
            return back()->with('toast', 'The test email could not be sent: '.mb_substr($exception->getMessage(), 0, 200))->with('toast_type', 'error');
        }

        return back()->with('toast', 'Test email sent to '.$request->user()->email.' via '.config('mail.default').'.');
    }
}
