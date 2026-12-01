{{--
    Markdown editor with a live preview rendered by the server (the same safe
    renderer the public site uses), so what staff see is what visitors get.
--}}
@props(['name' => 'body', 'value' => null, 'label' => 'Content', 'rows' => 18, 'required' => false])

@php($current = old($name, $value))

<div x-data="{
        tab: 'write',
        body: @js($current ?? ''),
        html: '',
        loading: false,
        async preview() {
            this.tab = 'preview';
            this.loading = true;
            try {
                const response = await fetch(@js(route('admin.content.preview')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ body: this.body }),
                });
                this.html = (await response.json()).html ?? '';
            } catch { this.html = '<p>Preview unavailable.</p>'; }
            this.loading = false;
        },
        wrap(before, after = before) {
            const area = this.$refs.area;
            const [start, end] = [area.selectionStart, area.selectionEnd];
            const selected = this.body.slice(start, end) || 'text';
            this.body = this.body.slice(0, start) + before + selected + after + this.body.slice(end);
            this.$nextTick(() => { area.focus(); area.setSelectionRange(start + before.length, start + before.length + selected.length); });
        },
    }" class="flex flex-col gap-1.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label for="{{ $name }}" class="text-sm font-medium text-ink-800">{{ $label }}</label>
        <div class="flex rounded-lg bg-surface p-0.5 text-xs font-semibold ring-1 ring-line">
            <button type="button" x-on:click="tab = 'write'" :class="tab === 'write' ? 'bg-white shadow-sm text-ink-900' : 'text-muted'" class="rounded-md px-3 py-1">Write</button>
            <button type="button" x-on:click="preview()" :class="tab === 'preview' ? 'bg-white shadow-sm text-ink-900' : 'text-muted'" class="rounded-md px-3 py-1">Preview</button>
        </div>
    </div>
    <div x-show="tab === 'write'" class="flex flex-wrap gap-1 text-xs">
        <button type="button" x-on:click="wrap('## ', '')" class="rounded-md px-2 py-1 font-semibold text-muted ring-1 ring-line hover:bg-surface">Heading</button>
        <button type="button" x-on:click="wrap('**')" class="rounded-md px-2 py-1 font-bold text-muted ring-1 ring-line hover:bg-surface">Bold</button>
        <button type="button" x-on:click="wrap('*')" class="rounded-md px-2 py-1 italic text-muted ring-1 ring-line hover:bg-surface">Italic</button>
        <button type="button" x-on:click="wrap('[', '](https://)')" class="rounded-md px-2 py-1 text-muted ring-1 ring-line hover:bg-surface">Link</button>
        <button type="button" x-on:click="wrap('- ', '')" class="rounded-md px-2 py-1 text-muted ring-1 ring-line hover:bg-surface">List</button>
        <button type="button" x-on:click="wrap('![Describe the image](', ')')" class="rounded-md px-2 py-1 text-muted ring-1 ring-line hover:bg-surface">Image</button>
    </div>
    <textarea x-show="tab === 'write'" x-ref="area" id="{{ $name }}" name="{{ $name }}" x-model="body" rows="{{ $rows }}" @if ($required) required @endif
        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 font-mono text-sm leading-6 focus:border-brand-500 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"></textarea>
    <div x-show="tab === 'preview'" x-cloak class="min-h-64 rounded-xl border border-line bg-white p-5">
        <p x-show="loading" class="text-sm text-muted">Rendering…</p>
        <div x-show="! loading" class="prose-store max-w-none" x-html="html"></div>
    </div>
    <p class="text-xs text-muted">Markdown: <code>## Heading</code>, <code>**bold**</code>, <code>[link](https://…)</code>, <code>- list</code>. HTML is not allowed and is shown as plain text.</p>
    @error($name)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
</div>
