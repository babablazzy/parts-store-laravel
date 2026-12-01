<x-layouts.admin title="Support inbox" subtitle="Customer conversations from the live chat.">
    <div x-data="{ beat() { fetch(@js(route('admin.support.heartbeat')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } }).catch(() => {}) } }"
        x-init="beat(); setInterval(() => beat(), 60000)"></div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (App\Enums\ConversationStatus::cases() as $status)
            <a href="{{ route('admin.support.index', ['status' => $status->value]) }}"
                @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => $filters['status'] === $status->value, 'bg-white text-muted ring-1 ring-line' => $filters['status'] !== $status->value])>
                {{ $status->label() }}@if ($status->value === 'open') <span class="opacity-60">{{ $openCount }}</span>@endif
            </a>
        @endforeach
        <form method="GET" class="ml-auto flex gap-2">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <label for="support-search" class="sr-only">Search conversations</label>
            <input id="support-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Customer, email or subject" class="h-9 rounded-xl border border-line bg-white px-3 text-sm focus:border-brand-400 focus:outline-none">
        </form>
    </div>

    @if ($conversations->isEmpty())
        <x-ui.empty-state icon="chat" title="No conversations here" />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($conversations as $conversation)
                    @php($unreadCount = $unread[$conversation->id] ?? 0)
                    <li>
                        <a href="{{ route('admin.support.show', $conversation) }}" class="flex items-center gap-4 px-5 py-3.5 hover:bg-brand-50/40">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-md border border-line bg-surface text-sm font-semibold text-ink-700">{{ str($conversation->customer->name)->substr(0, 1)->upper() }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span @class(['truncate text-sm text-ink-900', 'font-bold' => $unreadCount > 0, 'font-semibold' => $unreadCount === 0])>{{ $conversation->customer->name }}</span>
                                    <span class="shrink-0 text-xs text-muted">{{ $conversation->last_message_at?->diffForHumans() }}</span>
                                </span>
                                <span class="block truncate text-xs text-muted">{{ $conversation->subject ? $conversation->subject.' · ' : '' }}{{ str($conversation->latestMessage?->body ?? 'Attachment')->limit(80) }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-2">
                                @if ($unreadCount > 0)
                                    <span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-accent-500 px-1.5 text-xs font-bold text-ink-950">{{ $unreadCount }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$conversations" />
    @endif
</x-layouts.admin>
