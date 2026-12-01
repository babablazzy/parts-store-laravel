{{--
    Small floating "Contact us" button. Sits above the mobile tab bar, opens a
    panel with the store's configured channels (empty ones are hidden), and
    steps aside while the product page's mobile purchase bar is showing.
--}}
@php
    $contact = config('store.contact');
    $channels = array_values(array_filter([
        config('store.chat.enabled') ? ['icon' => 'chat', 'label' => 'Live chat', 'hint' => auth()->check() ? 'Chat with our team' : 'Sign in to chat with our team', 'href' => auth()->check() ? route('account.support') : route('login', ['return' => '/account/support']), 'external' => false] : null,
        $contact['whatsapp'] ? ['icon' => 'chat', 'label' => 'WhatsApp', 'hint' => 'Fastest reply', 'href' => 'https://wa.me/'.preg_replace('/\D+/', '', $contact['whatsapp']), 'external' => true] : null,
        $contact['phone'] ? ['icon' => 'phone', 'label' => 'Call us', 'hint' => $contact['phone'], 'href' => 'tel:'.preg_replace('/\s+/', '', $contact['phone']), 'external' => false] : null,
        $contact['email'] ? ['icon' => 'mail', 'label' => 'Email', 'hint' => $contact['email'], 'href' => 'mailto:'.$contact['email'], 'external' => false] : null,
        ['icon' => 'info', 'label' => 'Contact page', 'hint' => 'Hours, address and FAQ', 'href' => route('pages.contact'), 'external' => false],
    ]));
@endphp

<div x-data="{ open: false, hidden: false }"
    x-on:purchase-bar.window="hidden = $event.detail.visible; if (hidden) open = false"
    x-on:keydown.escape.window="open = false"
    x-on:click.outside="open = false"
    x-show="! hidden"
    class="fixed right-4 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] z-30 flex flex-col items-end gap-2 sm:right-6 lg:bottom-6">

    <div x-show="open" x-cloak
        id="floating-contact-panel" role="dialog" aria-label="Contact us"
        class="w-64 overflow-hidden rounded-md border border-line bg-white shadow-lift">
        <div class="border-b border-line px-4 py-3">
            <p class="text-sm font-semibold text-ink-900">Need help with a part?</p>
            <p class="text-xs text-muted">Send us the part number and we will check it.</p>
        </div>
        <ul class="py-1">
            @foreach ($channels as $channel)
                <li>
                    <a href="{{ $channel['href'] }}" @if ($channel['external']) target="_blank" rel="noopener" @endif
                        class="flex items-center gap-3 px-4 py-2 hover:bg-surface">
                        <x-icon :name="$channel['icon']" class="size-4.5 shrink-0 text-muted" />
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-ink-900">{{ $channel['label'] }}</span>
                            <span class="block truncate text-xs text-muted">{{ $channel['hint'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <button type="button" x-on:click="open = ! open" :aria-expanded="open" aria-controls="floating-contact-panel"
        aria-label="Contact us"
        class="flex size-11 items-center justify-center gap-2 rounded-md border border-line bg-white text-sm font-medium text-ink-900 shadow-lift transition-colors hover:bg-surface sm:w-auto sm:px-3.5">
        <x-icon x-show="! open" name="chat" class="size-5 text-brand-600" />
        <x-icon x-show="open" x-cloak name="x" class="size-5" />
        <span class="hidden sm:inline">Contact us</span>
    </button>
</div>
