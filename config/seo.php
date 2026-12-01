<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Search Engine Settings
    |--------------------------------------------------------------------------
    |
    | Homepage metadata and the default sharing image can be overridden in
    | Admin → Settings. A TV-model compatibility page is indexed only when at
    | least "compatibility_min_products" published products fit that model.
    |
    */

    'home_title' => env('SEO_HOME_TITLE'),
    'home_description' => env('SEO_HOME_DESCRIPTION'),
    'default_image' => env('SEO_DEFAULT_IMAGE'),

    'compatibility_min_products' => (int) env('SEO_COMPATIBILITY_MIN_PRODUCTS', 2),

    // URLs per sitemap file before it is split into several files.
    'sitemap_page_size' => 5000,

    // Search Console verification meta tag content.
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),

];
