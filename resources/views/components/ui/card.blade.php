@props(['padding' => true])

<div {{ $attributes->class(['rounded-(--radius-card) border border-line bg-white shadow-card', 'p-5 sm:p-6' => $padding]) }}>
    @isset($header)
        <div class="mb-5 border-b border-line pb-4">{{ $header }}</div>
    @endisset

    {{ $slot }}

    @isset($footer)
        <div class="mt-5 border-t border-line pt-4">{{ $footer }}</div>
    @endisset
</div>
