@php
    $chatEnabled = (bool) config('store.chat.enabled');
    $config = [
        'conversationId' => $active['id'] ?? null,
        'messages' => $messages,
        'role' => 'customer',
        'readByOther' => $readByStaff,
        'supportOnline' => $supportOnline,
        'maxKb' => (int) config('store.chat.max_attachment_kb'),
        'endpoints' => $active ? [
            'messages' => route('support.messages.index', $active['id']),
            'send' => route('support.messages.store', $active['id']),
            'read' => route('support.messages.read', $active['id']),
        ] : ['start' => route('account.support.store')],
    ];
@endphp

<x-layouts.account title="Support chat" :breadcrumbs="[['label' => 'Support chat']]">
    <div class="grid gap-5 xl:grid-cols-[16rem_1fr]">
        <aside class="space-y-3">
            <div class="rounded-2xl border border-line bg-white p-4 shadow-card">
                <p class="flex items-center gap-2 text-sm font-semibold text-ink-900">
                    <span @class(['size-2.5 rounded-full', 'bg-emerald-500' => $supportOnline, 'bg-slate-300' => ! $supportOnline])></span>
                    {{ $supportOnline ? 'Support is online' : 'Support is away' }}
                </p>
                <p class="mt-1 text-xs text-muted">{{ $supportOnline ? 'We usually reply within minutes.' : 'Leave a message and we will reply here and by email.' }}</p>
                @if (config('store.contact.business_hours'))
                    <p class="mt-2 text-xs text-muted">Hours: {{ config('store.contact.business_hours') }}</p>
                @endif
            </div>

            @if ($conversations)
                <nav aria-label="Your conversations" class="rounded-2xl border border-line bg-white p-2 shadow-card">
                    <a href="{{ route('account.support', ['new' => 1]) }}" class="mb-1 flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-brand-700 hover:bg-surface"><x-icon name="plus" class="size-4" /> New conversation</a>
                    @foreach ($conversations as $conversation)
                        @php
                            $isActive = ($active['id'] ?? null) === $conversation['id'] && ! request('new');
                        @endphp
                        <a href="{{ route('account.support', ['conversation' => $conversation['id']]) }}" @if ($isActive) aria-current="page" @endif
                            @class(['flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-sm', 'bg-brand-50 text-brand-800' => $isActive, 'text-ink-800 hover:bg-surface' => ! $isActive])>
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $conversation['subject'] ?: 'Conversation #'.$conversation['id'] }}</span>
                                <span class="block text-xs text-muted">{{ $conversation['status_label'] }}</span>
                            </span>
                            @if ($conversation['unread'] > 0)
                                <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-accent-500 text-[10px] font-semibold text-ink-950">{{ $conversation['unread'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @endif
        </aside>

        @php
            $startingNew = request('new') || $active === null;
            if ($startingNew) {
                $config = array_merge($config, ['conversationId' => null, 'messages' => [], 'readByOther' => null, 'endpoints' => ['start' => route('account.support.store')]]);
            }
        @endphp

        <x-support.chat-window :config="$config" class="h-[calc(100dvh-16rem)] min-h-[28rem] lg:h-[36rem]" :show-subject="$startingNew"
            :disabled="! $chatEnabled ? 'Live chat is switched off right now. Please use the contact options on the contact page.' : false"
            placeholder="Describe the part you need, or paste a part number…">
            <x-slot:header>
                <h2 class="truncate font-semibold text-ink-900">{{ $startingNew ? 'Start a conversation' : ($active['subject'] ?: 'Conversation #'.$active['id']) }}</h2>
                <p class="text-xs text-muted">{{ $startingNew ? config('store.chat.welcome') : 'Messages are saved to your account.' }}</p>
            </x-slot:header>
            <x-slot:empty>{{ config('store.chat.welcome') }}</x-slot:empty>
        </x-support.chat-window>
    </div>
</x-layouts.account>
