@props(['icon' => 'search', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-lg border border-line bg-white px-6 py-14 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-md bg-surface text-muted">
        <x-icon :name="$icon" class="size-6" />
    </span>
    <h3 class="mt-4 text-base font-semibold text-ink-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
