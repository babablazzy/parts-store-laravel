<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>Security check | {{ config('store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css'])
    @if ($configured)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer nonce="{{ Vite::cspNonce() }}"></script>
    @endif
</head>
<body class="min-h-full bg-surface font-sans">
    <main class="mx-auto flex min-h-dvh w-full max-w-lg flex-col justify-center px-5 py-[max(2rem,env(safe-area-inset-top))]">
        <div class="mb-6 flex justify-center"><x-store.logo /></div>

        <section class="overflow-hidden rounded-md border border-line bg-white shadow-card" aria-labelledby="check-title">
            <div class="flex items-center gap-3 border-b border-line px-6 py-5">
                    <x-icon name="shield-check" class="size-6 shrink-0 text-brand-600" />
                    <div>
                        <h1 id="check-title" class="text-lg font-semibold text-ink-900">Quick security check</h1>
                        <p class="text-sm text-muted">Confirming you’re a person before you sign in to {{ config('store.name') }}.</p>
                    </div>
            </div>

            <div class="space-y-5 p-6">
                @error('turnstile')
                    <x-ui.alert type="error">{{ $message }}</x-ui.alert>
                @enderror
                @error('cf-turnstile-response')
                    <x-ui.alert type="error">{{ $message }}</x-ui.alert>
                @enderror

                @unless ($enforced)
                    <x-ui.alert type="info" title="Not enforced in this environment">
                        This check is only required when the site runs in production. You can <a href="{{ $next }}" class="font-semibold underline">continue without it</a>.
                    </x-ui.alert>
                @endunless

                @if ($configured)
                    <form method="POST" action="{{ route('human.verify') }}" id="human-check-form" class="flex flex-col items-center gap-4">
                        @csrf
                        <input type="hidden" name="next" value="{{ $next }}">
                        <div class="cf-turnstile min-h-[65px]" data-sitekey="{{ $siteKey }}" data-action="{{ App\Services\Security\TurnstileVerifier::ACTION }}"
                            data-callback="onHumanVerified" data-error-callback="onHumanCheckError" data-expired-callback="onHumanCheckError"
                            data-theme="light" data-size="flexible" data-appearance="always"></div>
                        <p id="check-status" class="text-center text-sm text-muted" role="status" aria-live="polite">Complete the check above. This usually takes a second.</p>
                        <button type="submit" id="continue-check" hidden class="inline-flex h-11 w-full items-center justify-center rounded-md bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Continue</button>
                        <noscript><p class="text-center text-sm font-semibold text-red-700">Please turn on JavaScript to complete the security check.</p></noscript>
                    </form>
                @else
                    <x-ui.alert type="warning" title="Security check unavailable">
                        The security check isn’t configured, so sign-in is paused. Please try again later.
                        @env('local') <br><span class="text-xs">Set <code>TURNSTILE_SITE_KEY</code> and <code>TURNSTILE_SECRET_KEY</code>.</span> @endenv
                    </x-ui.alert>
                @endif

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="button" id="refresh-check" class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-md bg-ink-900 px-4 text-sm font-semibold text-white transition hover:bg-brand-700">
                        <x-icon name="arrow-path" class="size-4" /> Refresh
                    </button>
                    <a href="{{ route('home') }}" class="inline-flex h-11 flex-1 items-center justify-center rounded-xl px-4 text-sm font-semibold text-ink-800 ring-1 ring-line hover:bg-surface">Back to the store</a>
                </div>

                <dl class="grid grid-cols-1 gap-px overflow-hidden rounded-2xl bg-slate-200 text-sm ring-1 ring-line sm:grid-cols-2">
                    <div class="bg-surface p-3">
                        <dt class="text-xs font-semibold tracking-wide text-muted uppercase">Ray ID</dt>
                        <dd class="mt-0.5 flex items-center gap-2 font-mono font-semibold break-all text-ink-900">
                            <span id="ray-id">{{ $rayId }}</span>
                            <button type="button" id="copy-ray" class="rounded-md px-1.5 py-0.5 text-[11px] font-sans font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-surface">Copy</button>
                        </dd>
                    </div>
                    <div class="bg-surface p-3">
                        <dt class="text-xs font-semibold tracking-wide text-muted uppercase">Your IP address</dt>
                        <dd class="mt-0.5 font-mono font-semibold break-all text-ink-900">{{ $ipAddress }}</dd>
                    </div>
                    <div class="bg-surface p-3">
                        <dt class="text-xs font-semibold tracking-wide text-muted uppercase">Time (UTC)</dt>
                        <dd class="mt-0.5 font-semibold text-ink-900"><time datetime="{{ $checkedAt->toIso8601String() }}">{{ $checkedAt->format('j M Y, H:i:s') }}</time></dd>
                    </div>
                    <div class="bg-surface p-3">
                        <dt class="text-xs font-semibold tracking-wide text-muted uppercase">Browser</dt>
                        <dd class="mt-0.5 font-semibold text-ink-900">{{ $browser }}</dd>
                    </div>
                </dl>

                <p class="text-center text-xs text-muted">
                    Quote the Ray ID if you contact us about this page.
                    Protected by Cloudflare Turnstile · Passed checks last {{ config('services.turnstile.lifetime') }} minutes.
                </p>
            </div>
        </section>
    </main>

    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var status = document.getElementById('check-status');
            // After a failed attempt, wait for the visitor instead of resubmitting automatically (prevents loops).
            var autoSubmit = @json(! $errors->has('turnstile') && ! $errors->has('cf-turnstile-response'));

            window.onHumanVerified = function () {
                if (autoSubmit) {
                    if (status) { status.textContent = 'Verified. Taking you to sign in…'; }
                    document.getElementById('human-check-form').submit();
                    return;
                }
                if (status) { status.textContent = 'Check complete. Press Continue.'; }
                document.getElementById('continue-check').hidden = false;
            };

            window.onHumanCheckError = function () {
                if (status) { status.textContent = 'The check could not be completed. Press Refresh to try again.'; }
            };

            document.getElementById('refresh-check').addEventListener('click', function () {
                window.location.reload();
            });

            document.getElementById('copy-ray').addEventListener('click', function (event) {
                var rayId = document.getElementById('ray-id').textContent;
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(rayId).then(function () { event.target.textContent = 'Copied'; });
                }
            });
        })();
    </script>
</body>
</html>
