@php
    $field = 'h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none';
    $value = fn (string $key) => old('settings.'.str_replace('.', '__', $key), $values[$key] ?? null);
    $sections = [
        ['title' => 'Store and checkout', 'icon' => 'cart', 'description' => 'Prices are entered in naira. Customers outside Nigeria pay in US dollars at this rate; each order keeps the rate it was charged at.', 'fields' => [
            ['store.name', 'Store name', 'text'],
            ['store.tagline', 'Tagline', 'text'],
            ['checkout.ngn_per_usd', 'Exchange rate: naira per 1 US dollar', 'number', 'e.g. 1600. Changes apply to new orders immediately.'],
            ['checkout.tax_rate', 'Tax rate (%)', 'number', '0 = no tax added at checkout.'],
            ['checkout.tax_label', 'Tax label', 'text', 'Shown to customers, e.g. VAT.'],
            ['checkout.reservation_minutes', 'Hold stock for unpaid orders (minutes)', 'number', 'Unpaid orders are cancelled and their stock released after this time.'],
            ['stock.low_threshold', 'Low-stock warning level', 'number', 'Products at or below this quantity show "Low stock" (each product can override it).'],
        ]],
        ['title' => 'GIG Logistics', 'icon' => 'truck', 'description' => 'Merchant API access. Leave the password blank to keep the saved one.', 'fields' => [
            ['gig.enabled', 'Enable GIG Logistics', 'checkbox'],
            ['gig.base_url', 'API base URL', 'url', 'GIG publishes only the development URL; ask GIG for the live one.'],
            ['gig.email', 'Merchant email', 'email'],
            ['gig.password', 'Merchant password', 'secret'],
            ['gig.customer_code', 'Customer code', 'text'],
            ['gig.tracking_url', 'Public tracking URL', 'url', 'Optional. Use {waybill} where the number goes. Leave blank if GIG gives none.'],
            ['gig.intl_logistics_company', 'International LogisticsCompany', 'number', 'Account value from GIG; needed to book international parcels.'],
            ['gig.intl_delivery_type', 'International DeliveryType', 'number', 'Account value from GIG.'],
        ]],
        ['title' => 'Shipping origin', 'icon' => 'map-pin', 'description' => 'Where parcels are dispatched from. Carrier quotes stay off until this is filled in.', 'fields' => [
            ['origin.name', 'Sender name', 'text'],
            ['origin.phone', 'Sender phone', 'text'],
            ['origin.address', 'Pickup address', 'text'],
            ['origin.city', 'City', 'text'],
            ['origin.state', 'State', 'text'],
            ['origin.gig_station_id', 'GIG station ID', 'number', 'Your nearest GIG station (test the connection to see the list on an order page).'],
            ['origin.latitude', 'Latitude', 'text'],
            ['origin.longitude', 'Longitude', 'text'],
        ]],
        ['title' => 'Default package', 'icon' => 'cube', 'description' => 'Used when products have no weight or size. Staff can still change it per order.', 'fields' => [
            ['package.weight', 'Weight (kg)', 'number'],
            ['package.length', 'Length (cm)', 'number'],
            ['package.width', 'Width (cm)', 'number'],
            ['package.height', 'Height (cm)', 'number'],
            ['shipping.blocked_countries', 'Do not ship to (country codes)', 'text', 'Comma separated, e.g. KP, IR'],
        ]],
        ['title' => 'Email', 'icon' => 'mail', 'description' => 'Sent through Resend when MAIL_MAILER=resend. Verify your sending domain in Resend first.', 'fields' => [
            ['mail.from_address', 'From address', 'email'],
            ['mail.from_name', 'From name', 'text'],
            ['mail.resend_key', 'Resend API key', 'secret', 'Starts with re_.'],
            ['mail.resend_webhook_secret', 'Resend webhook signing secret', 'secret', 'Starts with whsec_. Webhook URL: '.route('webhooks.resend')],
            ['mail.admin_alerts', 'Staff alert address', 'email'],
        ]],
        ['title' => 'SEO and analytics', 'icon' => 'search', 'description' => 'Homepage search listing, sharing image and Google tools. Analytics only loads after a visitor accepts cookies.', 'fields' => [
            ['seo.home_title', 'Homepage title', 'text', 'Up to 70 characters. Leave blank for "Store name — tagline".'],
            ['seo.home_description', 'Homepage description', 'text', 'Up to 160 characters.'],
            ['seo.default_image', 'Default sharing image URL', 'url', 'Used when a page has no image of its own (1200 × 630 works best).'],
            ['seo.google_site_verification', 'Google Search Console verification code', 'text', 'Only the content="…" value of the HTML tag method.'],
            ['analytics.ga4_id', 'Google Analytics 4 measurement ID', 'text', 'Looks like G-XXXXXXX.'],
            ['analytics.gtm_id', 'Google Tag Manager container ID', 'text', 'Optional. Looks like GTM-XXXXXX. Use either GA4 or GTM, not both, to avoid double counting.'],
        ]],
        ['title' => 'Support and contact', 'icon' => 'chat', 'description' => 'Shown in the header, footer, contact page, emails and chat.', 'fields' => [
            ['chat.enabled', 'Live chat is available', 'checkbox'],
            ['chat.welcome', 'Chat welcome message', 'text'],
            ['contact.email', 'Support email', 'email'],
            ['contact.phone', 'Support phone', 'text'],
            ['contact.whatsapp', 'WhatsApp number', 'text'],
            ['contact.address', 'Store address', 'text'],
            ['contact.business_hours', 'Business hours', 'text'],
        ]],
    ];
@endphp

<x-layouts.admin title="Settings" subtitle="Integrations, shipping origin, email and support. Secrets are encrypted and never shown again.">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.settings.test-gig') }}">@csrf<x-ui.button type="submit" variant="secondary" size="sm" icon="truck">Test GIG connection</x-ui.button></form>
        <form method="POST" action="{{ route('admin.settings.test-email') }}">@csrf<x-ui.button type="submit" variant="secondary" size="sm" icon="mail">Send test email</x-ui.button></form>
    </x-slot:actions>

    @if ($errors->any())
        <x-ui.alert type="error" class="mb-5" title="Some settings need attention">{{ $errors->first() }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf @method('PUT')

        @foreach ($sections as $section)
            <x-admin.form-section :title="$section['title']" :icon="$section['icon']" :description="$section['description']">
                @if ($section['title'] === 'Email')
                    <p class="mb-4 rounded-lg bg-surface px-3 py-2 text-xs text-muted">Current mailer: <span class="font-mono font-semibold">{{ $mailer }}</span>{{ $mailer === 'log' ? ' — emails are written to the log, not delivered.' : '' }}</p>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($section['fields'] as $definition)
                        @php
                            [$key, $label, $type, $hint] = array_pad($definition, 4, null);
                            $name = 'settings['.str_replace('.', '__', $key).']';
                            $id = 'setting-'.str_replace('.', '-', $key);
                        @endphp
                        <div @class(['flex flex-col gap-1.5', 'sm:col-span-2' => in_array($type, ['url', 'checkbox'], true) || str_contains($key, 'address') || str_contains($key, 'welcome')])>
                            @if ($type === 'checkbox')
                                <input type="hidden" name="{{ $name }}" value="0">
                                <label for="{{ $id }}" class="flex items-center gap-2.5 text-sm font-medium text-ink-800">
                                    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked($value($key)) class="size-4 rounded accent-brand-600"> {{ $label }}
                                </label>
                            @else
                                <label for="{{ $id }}" class="text-sm font-medium text-ink-800">{{ $label }}</label>
                                @if ($type === 'secret')
                                    <input id="{{ $id }}" type="password" name="{{ $name }}" autocomplete="new-password" placeholder="{{ $secretHints[$key] ? 'Saved ('.$secretHints[$key].') — leave blank to keep' : 'Not set' }}" class="{{ $field }}">
                                @else
                                    <input id="{{ $id }}" type="{{ $type === 'number' ? 'text' : $type }}" @if ($type === 'number') inputmode="decimal" @endif name="{{ $name }}" value="{{ $value($key) }}" class="{{ $field }}">
                                @endif
                            @endif
                            @if ($hint ?? null)<p class="text-xs text-muted">{{ $hint }}</p>@endif
                            @error($key)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </x-admin.form-section>
        @endforeach

        <x-ui.button type="submit" size="lg">Save settings</x-ui.button>
    </form>
</x-layouts.admin>
