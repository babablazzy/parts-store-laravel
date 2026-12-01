{{--
    Global toast stack. Rendered once per layout. Trigger with:
    $dispatch('toast', { message: '...', type: 'info' | 'success' | 'warning' | 'error' })
    Session flashes named "toast" are shown automatically on page load.
--}}
<div x-data="{
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message: detail.message, type: detail.type ?? 'info' });
            setTimeout(() => this.remove(id), 5000);
        },
        remove(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
    }"
    x-on:toast.window="add($event.detail)"
    @if (session('toast')) x-init="add({ message: @js(session('toast')), type: @js(session('toast_type', 'success')) })" @endif
    class="pointer-events-none fixed inset-x-4 bottom-24 z-[60] flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end lg:bottom-6"
    aria-live="polite" role="status">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition.opacity.duration.200ms
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-md border border-l-4 bg-white p-3.5 text-sm shadow-lift"
            :class="{
                'border-line border-l-brand-600': toast.type === 'info',
                'border-line border-l-emerald-600': toast.type === 'success',
                'border-line border-l-amber-500': toast.type === 'warning',
                'border-line border-l-red-600': toast.type === 'error',
            }">
            <p class="flex-1 text-ink-800" x-text="toast.message"></p>
            <button type="button" x-on:click="remove(toast.id)" class="text-muted hover:text-ink-900">
                <span class="sr-only">Dismiss notification</span>
                <x-icon name="x" class="size-4" />
            </button>
        </div>
    </template>
</div>
