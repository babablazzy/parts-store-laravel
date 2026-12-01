@props(['title', 'description' => null, 'icon' => 'info', 'id' => null])

<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'scroll-mt-24 rounded-2xl border border-line bg-white shadow-card']) }}>
    <header class="flex items-start gap-3 border-b border-line px-5 py-4 sm:px-6">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="size-5" /></span>
        <div>
            <h2 class="text-base font-bold">{{ $title }}</h2>
            @if ($description)
                <p class="mt-0.5 text-sm text-muted">{{ $description }}</p>
            @endif
        </div>
    </header>
    <div class="space-y-5 p-5 sm:p-6">
        {{ $slot }}
    </div>
</section>
