<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
        // Signing secret (whsec_...) from Resend → Webhooks, used to verify delivery events.
        'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
     * Product media. When cloud_name, api_key and api_secret are all set,
     * uploads go to Cloudinary; otherwise they are stored on the local
     * "public" disk so the admin keeps working in development.
     * The secret is only ever used server-side to sign API requests.
     */
    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'femi-store'),
    ],

    /*
     * "Continue with Google". The button only appears when both values are set.
     * Authorised redirect URI in Google Cloud: {APP_URL}/auth/google/callback
     */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
    ],

    /*
     * Cloudflare Turnstile human check in front of every sign-in page.
     * Enforced only when APP_ENV=production. Without keys in production the
     * gate fails closed (sign-in pages stay locked) and logs an error.
     */
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        // Minutes a passed check lasts before the visitor is asked again.
        'lifetime' => (int) env('TURNSTILE_LIFETIME', 30),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Flutterwave (v3). The secret key and webhook hash never leave the server.
    | Use test keys (FLWSECK_TEST-...) for sandbox; the same base URL serves both.
    */
    'flutterwave' => [
        'public_key' => env('FLUTTERWAVE_PUBLIC_KEY'),
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'secret_hash' => env('FLUTTERWAVE_SECRET_HASH'),
        'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        'timeout' => (int) env('FLUTTERWAVE_TIMEOUT', 20),
        'payment_options' => env('FLUTTERWAVE_PAYMENT_OPTIONS', 'card,banktransfer,ussd'),
    ],

    /*
    | GIG Logistics third-party API (docs: dev-thirdpartynode.theagilitysystems.com/docs).
    | Only the development server is published; GIG gives the live base URL with
    | merchant credentials. The API signs in with the merchant email + password.
    */
    'gig' => [
        'enabled' => (bool) env('GIG_ENABLED', false),
        'base_url' => env('GIG_BASE_URL', 'https://dev-thirdpartynode.theagilitysystems.com'),
        'email' => env('GIG_EMAIL'),
        'password' => env('GIG_PASSWORD'),
        'customer_code' => env('GIG_CUSTOMER_CODE'),
        'timeout' => (int) env('GIG_TIMEOUT', 20),
        // Public tracking page with a {waybill} placeholder, only if GIG provides one.
        'tracking_url' => env('GIG_TRACKING_URL'),
        // Enum values from the API schema whose meanings GIG does not publish.
        // Defaults follow the documented examples; confirm them with GIG.
        'vehicle_type' => (int) env('GIG_VEHICLE_TYPE', 2),
        'pickup_option' => (int) env('GIG_PICKUP_OPTION', 1),
        'shipment_type' => (int) env('GIG_SHIPMENT_TYPE', 1),
        'intl_item_type' => (int) env('GIG_INTL_ITEM_TYPE', 0),
        // Account-specific values for international bookings (no defaults on purpose).
        'intl_logistics_company' => env('GIG_INTL_LOGISTICS_COMPANY'),
        'intl_delivery_type' => env('GIG_INTL_DELIVERY_TYPE'),
    ],

    /*
    | Google Analytics 4 / Tag Manager. Loaded only after the visitor accepts
    | analytics cookies; no personal data is sent.
    */
    'analytics' => [
        'ga4_id' => env('GA4_MEASUREMENT_ID'),
        'gtm_id' => env('GTM_CONTAINER_ID'),
    ],

];
