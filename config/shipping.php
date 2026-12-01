<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shipping Origin and Packages
    |--------------------------------------------------------------------------
    |
    | Where parcels are dispatched from and the package used when a product
    | has no dimensions. Set these in Admin → Settings (values here are only
    | the fallback). No city is assumed: carrier quotes stay disabled until
    | the origin is filled in.
    |
    */

    'origin' => [
        'name' => env('SHIPPING_ORIGIN_NAME', env('STORE_NAME')),
        'phone' => env('SHIPPING_ORIGIN_PHONE'),
        'address' => env('SHIPPING_ORIGIN_ADDRESS'),
        'city' => env('SHIPPING_ORIGIN_CITY'),
        'state' => env('SHIPPING_ORIGIN_STATE'),
        'latitude' => env('SHIPPING_ORIGIN_LATITUDE'),
        'longitude' => env('SHIPPING_ORIGIN_LONGITUDE'),
        'gig_station_id' => env('SHIPPING_ORIGIN_GIG_STATION_ID'),
    ],

    // Kilograms and centimetres.
    'default_package' => [
        'weight' => env('SHIPPING_DEFAULT_WEIGHT'),
        'length' => env('SHIPPING_DEFAULT_LENGTH'),
        'width' => env('SHIPPING_DEFAULT_WIDTH'),
        'height' => env('SHIPPING_DEFAULT_HEIGHT'),
    ],

    // ISO country codes the store will not ship to.
    'blocked_countries' => [],

    // How often to poll carriers for tracking updates (no carrier webhooks exist).
    'tracking' => [
        'interval_minutes' => (int) env('SHIPPING_TRACKING_INTERVAL', 120),
        'stop_after_days' => 30,
    ],

];
