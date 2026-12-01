<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storefront Identity
    |--------------------------------------------------------------------------
    |
    | Business details shown in the header, footer and public pages. Leave a
    | value empty until it is confirmed; empty values are hidden on the site
    | instead of showing invented contact details.
    |
    */

    'name' => env('STORE_NAME', env('APP_NAME', 'Femi Store')),

    'tagline' => env('STORE_TAGLINE', 'Genuine electronics spare parts'),

    'contact' => [
        'email' => env('STORE_EMAIL'),
        'phone' => env('STORE_PHONE'),
        'whatsapp' => env('STORE_WHATSAPP'),
        'address' => env('STORE_ADDRESS'),
        'business_hours' => env('STORE_BUSINESS_HOURS'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Catalogue Settings
    |--------------------------------------------------------------------------
    */

    'currency' => env('STORE_CURRENCY', 'NGN'),

    'currency_symbols' => [
        'NGN' => '₦',
        'USD' => '$',
        'GBP' => '£',
        'EUR' => '€',
    ],

    'low_stock_threshold' => (int) env('STORE_LOW_STOCK_THRESHOLD', 5),

    'per_page' => 12,

    /*
    |--------------------------------------------------------------------------
    | Checkout & Orders
    |--------------------------------------------------------------------------
    |
    | NGN is the base currency: catalogue prices, shipping rates and coupons
    | are entered in naira. Nigerian customers pay in NGN; everyone else pays
    | in USD at STORE_NGN_PER_USD. Each order stores the currency it was
    | charged in and the rate used.
    |
    | Stock for an unpaid order is reserved for "reservation_minutes"; the
    | scheduler releases it afterwards. tax_rate is a percentage (0 = no tax).
    |
    */

    'checkout' => [
        'reservation_minutes' => (int) env('ORDER_RESERVATION_MINUTES', 60),
        'tax_rate' => (string) env('STORE_TAX_RATE', '0'),
        'tax_label' => env('STORE_TAX_LABEL', 'VAT'),
        // Naira per 1 unit of each currency. Customers in home_country pay in the
        // base currency (NGN); everyone else pays in international_currency (USD).
        'exchange_rates' => [
            'NGN' => '1',
            'USD' => (string) env('STORE_NGN_PER_USD', '1600'),
        ],
        'home_country' => 'NG',
        'international_currency' => 'USD',
        'order_prefix' => env('ORDER_NUMBER_PREFIX', 'FS'),
    ],

    'payment_gateway' => env('PAYMENT_GATEWAY', 'flutterwave'),

    /*
    |--------------------------------------------------------------------------
    | Notifications and Support Chat
    |--------------------------------------------------------------------------
    |
    | Admin → Settings can override these values.
    |
    */

    'notifications' => [
        'admin_email' => env('STORE_ADMIN_ALERT_EMAIL'),
    ],

    'chat' => [
        'enabled' => (bool) env('STORE_CHAT_ENABLED', true),
        'welcome' => env('STORE_CHAT_WELCOME', 'Hi! Send us your question or the part number you need and our team will reply here.'),
        'max_attachment_kb' => 5120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Web setup page (/setup.php)
    |--------------------------------------------------------------------------
    |
    | The page is switched off (404) unless SETUP_TOKEN holds a random secret of
    | at least 32 characters. After a successful run it locks itself until the
    | token is changed. Remove the token once the store is set up.
    |
    */

    'setup' => [
        'token' => env('SETUP_TOKEN'),
    ],

];
