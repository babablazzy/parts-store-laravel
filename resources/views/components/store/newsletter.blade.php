{{-- Newsletter sign-up UI. Subscriptions are not collected yet, so submitting shows a notice. --}}
@props(['compact' => false])

<div {{ $attributes }}>
    @unless ($compact)
        <h2 class="text-xl font-semibold text-ink-900">Get new parts and restock alerts</h2>
        <p class="mt-1 text-sm text-muted">Be the first to know when hard-to-find boards and panels arrive.</p>
    @endunless

    <form x-data x-on:submit.prevent="$dispatch('toast', { message: 'Newsletter sign-up opens soon. Thanks for your interest!', type: 'info' })"
        @class(['flex gap-2', 'mt-4' => ! $compact])>
        <label for="newsletter-email-{{ $compact ? 'footer' : 'main' }}" class="sr-only">Email address</label>
        <input type="email" id="newsletter-email-{{ $compact ? 'footer' : 'main' }}" placeholder="you@example.com" autocomplete="email"
            class="h-10 w-full min-w-0 rounded-md border border-ink-700/25 bg-white px-3 text-sm text-ink-900 shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] placeholder:text-muted focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none">
        <x-ui.button type="submit" class="shrink-0">Subscribe</x-ui.button>
    </form>
    <p class="mt-2 text-xs text-muted">Sign-up is coming soon. We will never share your email.</p>
</div>
