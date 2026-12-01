{{-- Section title with an optional "view all" link. The eyebrow prop is accepted for older markup but no longer shown. --}}
@props(['title', 'subtitle' => null, 'eyebrow' => null, 'href' => null, 'linkLabel' => 'View all', 'id' => null, 'inverted' => false])

<div {{ $attributes->merge(['class' => 'mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-line pb-3']) }}>
    <div class="min-w-0">
        <h2 @if ($id) id="{{ $id }}" @endif @class(['text-xl font-semibold tracking-tight', 'text-ink-900' => ! $inverted, '!text-white' => $inverted])>{{ $title }}</h2>
        @if ($subtitle)
            <p @class(['mt-1 text-sm', 'text-muted' => ! $inverted, 'text-slate-300' => $inverted])>{{ $subtitle }}</p>
        @endif
    </div>
    @if ($href)
        <a href="{{ $href }}" @class(['inline-flex shrink-0 items-center gap-1 text-sm font-semibold hover:underline', 'text-brand-700' => ! $inverted, 'text-white' => $inverted])>
            {{ $linkLabel }} <x-icon name="chevron-right" class="size-4" />
        </a>
    @endif
</div>
