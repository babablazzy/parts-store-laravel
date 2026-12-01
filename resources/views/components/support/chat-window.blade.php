{{--
    Chat window shared by the customer support page and the staff inbox.
    $config is passed to the supportChat Alpine component (resources/js/support-chat.js).
--}}
@props(['config', 'placeholder' => 'Type your message…', 'showSubject' => false, 'disabled' => false])

<div x-data="supportChat(@js($config))" {{ $attributes->class('flex min-h-0 flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-card') }}>
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
        <div class="min-w-0">{{ $header ?? '' }}</div>
        <span class="flex shrink-0 items-center gap-1.5 text-xs text-muted" x-show="conversationId">
            <span class="size-2 rounded-full" :class="connected ? 'bg-emerald-500' : 'bg-amber-400'"></span>
            <span x-text="connected ? 'Live' : 'Reconnecting…'"></span>
        </span>
    </div>

    <ol x-ref="list" class="flex-1 space-y-3 overflow-y-auto bg-surface/60 px-3 py-4 sm:px-4" aria-live="polite" aria-label="Messages">
        <template x-if="! messages.length">
            <li class="py-10 text-center text-sm text-muted">{{ $empty ?? 'No messages yet.' }}</li>
        </template>
        <template x-for="message in messages" :key="message.id ?? message.client_id">
            <li class="flex" :class="message.sender_type === 'system' ? 'justify-center' : (isMine(message) ? 'justify-end' : 'justify-start')">
                <template x-if="message.sender_type === 'system'">
                    <p class="max-w-[85%] rounded-full bg-slate-200/70 px-3 py-1 text-center text-xs text-muted" x-text="message.body"></p>
                </template>
                <template x-if="message.sender_type !== 'system'">
                    <div class="max-w-[85%] sm:max-w-[75%]">
                        <p x-show="! isMine(message) && message.sender_name" class="mb-0.5 px-1 text-[11px] font-semibold text-muted" x-text="message.sender_name"></p>
                        <div class="rounded-2xl px-3.5 py-2 text-sm shadow-sm"
                            :class="isMine(message) ? 'rounded-br-md bg-brand-600 text-white' : (message.sender_type === 'staff' ? 'rounded-bl-md bg-white text-ink-900 ring-1 ring-brand-100' : 'rounded-bl-md bg-white text-ink-900 ring-1 ring-line')">
                            <p x-show="message.body" class="break-words whitespace-pre-line" x-text="message.body"></p>
                            <template x-for="file in message.attachments" :key="file.id">
                                <a :href="file.url" target="_blank" rel="noopener" class="mt-1.5 block">
                                    <template x-if="file.is_image">
                                        <img :src="file.url" :alt="file.name" class="max-h-56 rounded-lg bg-white object-contain">
                                    </template>
                                    <template x-if="! file.is_image">
                                        <span class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold" :class="isMine(message) ? 'bg-white/15' : 'bg-surface'">
                                            <x-icon name="cube" class="size-4" /> <span class="truncate" x-text="file.name"></span> <span class="shrink-0 opacity-70" x-text="size(file.size)"></span>
                                        </span>
                                    </template>
                                </a>
                            </template>
                        </div>
                        <p class="mt-0.5 flex items-center gap-1.5 px-1 text-[11px] text-muted" :class="isMine(message) && 'justify-end'">
                            <span x-text="time(message.created_at)"></span>
                            <span x-show="message.pending">· Sending…</span>
                            <span x-show="isSeen(message)" class="font-semibold text-brand-600">· Seen</span>
                            <button type="button" x-show="message.failed" x-on:click="retry(message)" class="font-semibold text-red-600 underline">Not sent · Retry</button>
                        </p>
                    </div>
                </template>
            </li>
        </template>
    </ol>

    @if ($disabled)
        <p class="border-t border-line px-4 py-3 text-sm text-muted">{{ $disabled }}</p>
    @else
        <form x-on:submit.prevent="send()" class="border-t border-line p-3">
            <p x-show="error" x-cloak x-text="error" role="alert" class="mb-2 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700"></p>
            @if ($showSubject)
                <template x-if="! conversationId">
                    <div class="mb-2">
                        <label for="chat-subject" class="sr-only">Subject</label>
                        <input id="chat-subject" x-model="subject" maxlength="150" placeholder="Subject (optional), e.g. LG 43&quot; power board"
                            class="h-10 w-full rounded-xl border border-slate-300 px-3 text-base focus:border-brand-500 focus:outline-none sm:text-sm">
                    </div>
                </template>
            @endif
            <div x-show="file" x-cloak class="mb-2 flex items-center justify-between gap-2 rounded-lg bg-surface px-3 py-1.5 text-xs">
                <span class="truncate" x-text="file?.name"></span>
                <button type="button" x-on:click="clearFile()" class="font-semibold text-red-600">Remove</button>
            </div>
            <div class="flex items-end gap-2">
                <label class="flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-xl text-muted ring-1 ring-line hover:bg-brand-50 hover:text-brand-700" title="Attach an image or PDF">
                    <span class="sr-only">Attach an image or PDF</span>
                    <x-icon name="plus" class="size-5" />
                    <input x-ref="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" x-on:change="pickFile($event)" class="sr-only">
                </label>
                <label for="chat-body-{{ $config['role'] }}" class="sr-only">Message</label>
                <textarea id="chat-body-{{ $config['role'] }}" x-model="body" rows="1" maxlength="4000" placeholder="{{ $placeholder }}"
                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send(); }"
                    class="max-h-32 min-h-11 flex-1 resize-y rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:border-brand-500 focus:ring-2 focus:ring-brand-600/20 focus:outline-none sm:text-sm"></textarea>
                <button type="submit" :disabled="sending || (! body.trim() && ! file)"
                    class="flex h-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:bg-slate-300">
                    Send
                </button>
            </div>
            <p class="mt-1.5 text-[11px] text-muted">Images (JPG, PNG, WebP) or PDF, up to {{ (int) config('store.chat.max_attachment_kb') / 1024 }} MB. Shift + Enter for a new line.</p>
        </form>
    @endif
</div>
