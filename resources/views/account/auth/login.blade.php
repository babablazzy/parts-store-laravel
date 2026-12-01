<x-layouts.auth title="Welcome back" description="Sign in to see your cart, wishlist and saved addresses.">
    <x-auth.google-button />
    <x-auth.divider />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate x-data="{ submitting: false }" x-on:submit="submitting = true">
        @csrf
        <x-auth.honeypot />
        <x-ui.input name="email" type="email" label="Email address" autocomplete="username" inputmode="email" autocapitalize="off" spellcheck="false" required autofocus />
        <div>
            <x-auth.password-input autocomplete="current-password" />
            <div class="mt-2 flex items-center justify-between">
                <x-ui.checkbox name="remember" label="Keep me signed in" />
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Forgot password?</a>
            </div>
        </div>
        <x-ui.button type="submit" class="w-full" size="lg" ::disabled="submitting">
            <span x-show="! submitting">Sign in</span><span x-show="submitting" x-cloak>Signing in…</span>
        </x-ui.button>
        @if (App\Http\Controllers\Account\Auth\GoogleAuthController::isEnabled())
            <p class="text-center text-xs text-muted">Signed up with Google? Use “Continue with Google” above.</p>
        @endif
    </form>

    <x-slot:below>
        New to {{ config('store.name') }}? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800">Create an account</a>
    </x-slot:below>
</x-layouts.auth>
