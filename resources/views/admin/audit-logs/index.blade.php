<x-layouts.admin title="Audit log" subtitle="Important administrative actions, newest first.">
    @if ($logs->isEmpty())
        <x-ui.empty-state icon="shield-check" title="Nothing recorded yet" />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($logs as $log)
                    <li class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:gap-4">
                        <span class="w-40 shrink-0 text-xs text-muted">{{ $log->created_at->format('j M Y, H:i') }}</span>
                        <x-ui.badge :color="str_contains($log->action, 'deleted') ? 'red' : (str_contains($log->action, 'created') ? 'green' : 'brand')" class="w-fit shrink-0 font-mono">{{ $log->action }}</x-ui.badge>
                        <span class="min-w-0 flex-1 text-sm text-ink-800">{{ $log->description }}</span>
                        <span class="shrink-0 text-xs text-muted">{{ $log->user?->name ?? 'System' }} · {{ $log->ip_address }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$logs" />
    @endif
</x-layouts.admin>
