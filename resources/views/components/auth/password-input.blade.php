{{-- Password field with show/hide toggle and, optionally, a strength hint (guidance only; the server enforces the rules). --}}
@props(['name' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password', 'meter' => false, 'hint' => null, 'errorBag' => 'default'])

@php
    $errorKey = $name;
    $bag = $errors->getBag($errorBag);
    $hasError = $bag->has($errorKey);
@endphp

<div class="flex flex-col gap-1.5" x-data="{ visible: false, value: '', get score() {
        let score = 0;
        if (this.value.length >= 8) score++;
        if (this.value.length >= 12) score++;
        if (/[a-z]/.test(this.value) && /[A-Z]/.test(this.value)) score++;
        if (/\d/.test(this.value)) score++;
        if (/[^A-Za-z0-9]/.test(this.value)) score++;
        return Math.min(score, 4);
    } }">
    <label for="{{ $name }}" class="text-sm font-medium text-ink-800">{{ $label }}</label>
    <div class="relative">
        <input :type="visible ? 'text' : 'password'" type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}"
            required maxlength="255" autocapitalize="off" autocorrect="off" spellcheck="false" x-model="value"
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            {{ $attributes->class([
                'h-12 w-full rounded-xl border bg-white pr-12 pl-3.5 text-base text-ink-900 transition focus:ring-4 focus:outline-none sm:text-sm',
                'border-red-400 focus:ring-red-500/10' => $hasError,
                'border-ink-700/25 focus:border-brand-600 focus:ring-brand-500/10' => ! $hasError,
            ]) }}>
        <button type="button" x-on:click="visible = ! visible" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-muted hover:text-brand-700"
            :aria-label="visible ? 'Hide password' : 'Show password'" aria-controls="{{ $name }}">
            <svg x-show="! visible" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            <svg x-show="visible" x-cloak class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
        </button>
    </div>

    @if ($meter)
        <div x-show="value.length" x-cloak class="flex items-center gap-2" aria-live="polite">
            <div class="flex flex-1 gap-1" aria-hidden="true">
                <template x-for="bar in 4" :key="bar">
                    <span class="h-1.5 flex-1 rounded-full transition" :class="bar <= score ? ['bg-red-500', 'bg-amber-500', 'bg-electric-500', 'bg-emerald-500'][score - 1] : 'bg-slate-200'"></span>
                </template>
            </div>
            <span class="w-16 text-right text-xs font-semibold" :class="['text-red-600', 'text-amber-600', 'text-electric-700', 'text-emerald-600'][Math.max(score, 1) - 1]"
                x-text="['Weak', 'Fair', 'Good', 'Strong'][Math.max(score, 1) - 1]"></span>
        </div>
    @endif

    @if ($hasError)
        <p id="{{ $name }}-error" class="text-sm text-red-600">{{ $bag->first($errorKey) }}</p>
    @elseif ($hint)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
