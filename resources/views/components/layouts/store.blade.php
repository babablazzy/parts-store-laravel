{{--
    Public storefront layout. Every page passes its own title and description
    so no two pages share the same metadata.
--}}
@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'robots' => null,
])

@php
    $storeName = config('store.name');
    $fullTitle = $title ? "{$title} | {$storeName}" : (config('seo.home_title') ?: "{$storeName} — ".config('store.tagline'));
    $metaDescription = str($description ?? (config('seo.home_description') ?: config('store.tagline')))->squish()->limit(160);
    $canonicalUrl = $canonical ?? url()->current();
    $usesDefaultImage = ! $image && ! config('seo.default_image');
    $image ??= config('seo.default_image') ?: asset('images/og-default.png');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">

    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if ($robots)
        <meta name="robots" content="{{ $robots }}">
    @endif
    @if (config('seo.google_site_verification') && request()->routeIs('home'))
        <meta name="google-site-verification" content="{{ config('seo.google_site_verification') }}">
    @endif

    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title ?? $storeName }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="en_NG">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta property="og:image:alt" content="{{ $title ?? $storeName }}">
        @if ($usesDefaultImage)
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
        @endif
    @endif

    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $title ?? $storeName }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @if ($image)
        <meta name="twitter:image" content="{{ $image }}">
    @endif

    @stack('meta')

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @if (config('services.analytics.ga4_id') || config('services.analytics.gtm_id'))
        <meta name="analytics" data-ga4="{{ config('services.analytics.gtm_id') ? '' : config('services.analytics.ga4_id') }}" data-gtm="{{ config('services.analytics.gtm_id') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('structured-data')

    @if (request()->routeIs('home'))
        @php
            $organization = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $storeName,
                'url' => route('home'),
                'email' => config('store.contact.email') ?: null,
                'telephone' => config('store.contact.phone') ?: null,
                'address' => config('store.contact.address') ?: null,
            ]);
        @endphp
        <script type="application/ld+json">@json($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endif
</head>
<body class="flex min-h-full flex-col bg-white pb-[calc(4rem+env(safe-area-inset-bottom))] font-sans lg:pb-0">
    <a href="#main-content" class="sr-only z-50 rounded-lg bg-white px-4 py-2 font-semibold text-brand-700 shadow focus:not-sr-only focus:fixed focus:top-3 focus:left-3">
        Skip to main content
    </a>

    <x-store.header />

    <main id="main-content" class="flex-1">
        {{ $slot }}
    </main>

    <x-store.footer />

    <x-store.mobile-tab-bar />

    <x-store.mini-cart />

    @unless (request()->routeIs('checkout'))
        <x-store.floating-contact />
    @endunless

    @guest
        <x-ui.modal name="sign-in-prompt" title="Sign in to save items" max-width="md">
            <p class="text-sm text-muted">Create a free account or sign in to keep a wishlist of parts and see it on any device.</p>
            <div class="mt-6 flex flex-col gap-2 sm:flex-row">
                <x-ui.button :href="route('login', ['return' => '/'.request()->path()])" class="flex-1">Sign in</x-ui.button>
                <x-ui.button :href="route('register', ['return' => '/'.request()->path()])" variant="secondary" class="flex-1">Create account</x-ui.button>
            </div>
        </x-ui.modal>
    @endguest

    @if ($notice = session('cart_merge_notice'))
        <div x-data x-init="$nextTick(() => window.toast(@js('We added the items from your basket to your account cart.'.($notice['adjusted'] ? ' Some quantities were reduced to what is in stock.' : '').($notice['skipped'] ? ' Unavailable items were left out.' : '')), 'warning'))"></div>
    @endif

    @if (config('services.analytics.ga4_id') || config('services.analytics.gtm_id'))
        <div x-data="consentBanner" x-show="visible" x-cloak role="dialog" aria-label="Cookie choice"
            class="fixed inset-x-3 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-[55] mx-auto max-w-xl rounded-md border border-line bg-white p-4 shadow-lift sm:bottom-4 lg:bottom-6">
            <p class="text-sm text-ink-800">We use analytics cookies to understand which pages help shoppers find parts. No personal or payment details are shared. <a href="{{ route('pages.privacy') }}" class="font-semibold text-brand-700 underline">Privacy policy</a></p>
            <div class="mt-3 flex gap-2">
                <button type="button" x-on:click="accept()" class="h-10 flex-1 rounded-md bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Accept analytics</button>
                <button type="button" x-on:click="decline()" class="h-10 flex-1 rounded-md border border-line px-4 text-sm font-semibold text-ink-900 hover:bg-surface">No thanks</button>
            </div>
        </div>
    @endif

    <x-ui.toast />
</body>
</html>
