@props(['label' => 'or continue with email'])

@if (App\Http\Controllers\Account\Auth\GoogleAuthController::isEnabled())
    <div {{ $attributes->merge(['class' => 'my-6 flex items-center gap-3 text-xs font-medium tracking-wide text-muted uppercase']) }} role="separator">
        <span class="h-px flex-1 bg-slate-200"></span>{{ $label }}<span class="h-px flex-1 bg-slate-200"></span>
    </div>
@else
    <div class="mb-2"></div>
@endif
