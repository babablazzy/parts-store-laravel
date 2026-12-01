{{-- Lets visitors choose NGN or USD for displayed prices. The checkout currency still follows the delivery country. --}}
@props(['tone' => 'light', 'location' => null])

@php
    $current = app(App\Support\Currency::class)->visitor();
    $selectId = 'currency-'.($location ?? $tone);
@endphp

<form method="POST" action="{{ route('currency.update') }}" x-data x-on:change="$el.requestSubmit()" {{ $attributes->class('inline-flex items-center gap-1.5') }}>
    @csrf
    <label for="{{ $selectId }}" class="sr-only">Currency</label>
    <select id="{{ $selectId }}" name="currency"
        @class([
            'cursor-pointer rounded border py-0.5 pr-7 pl-2 text-xs font-medium focus:ring-2 focus:outline-none',
            'border-white/20 bg-transparent text-white focus:ring-white/40 [&>option]:text-ink-900' => $tone === 'dark',
            'border-line bg-white text-ink-800 focus:border-brand-600 focus:ring-brand-600/20' => $tone === 'light',
        ])>
        @foreach (App\Support\Currency::supported() as $code)
            <option value="{{ $code }}" @selected($code === $current)>{{ config("store.currency_symbols.{$code}") }} {{ $code }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="text-xs underline">Set</button></noscript>
</form>
