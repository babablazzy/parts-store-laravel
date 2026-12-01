{{-- An analytics event sent once, after consent, by resources/js/analytics.js. Never pass personal data. --}}
@props(['name', 'params' => []])

@if (config('services.analytics.ga4_id') || config('services.analytics.gtm_id'))
    <div hidden data-analytics-event="{{ json_encode(['name' => $name, 'params' => $params], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"></div>
@endif
