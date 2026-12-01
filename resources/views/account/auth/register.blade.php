<x-layouts.auth title="Create your account" description="Save parts to wishlists, keep your cart on every device and check out faster.">
    <x-auth.google-button label="Sign up with Google" />
    <x-auth.divider label="or sign up with email" />

    <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate x-data="{ submitting: false }" x-on:submit="submitting = true">
        @csrf
        <x-auth.honeypot />
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.input name="first_name" label="First name" autocomplete="given-name" required autofocus maxlength="100" />
            <x-ui.input name="last_name" label="Last name" autocomplete="family-name" required maxlength="100" />
        </div>
        <x-ui.input name="email" type="email" label="Email address" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" required />
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
            <x-ui.select name="country_code" label="Country" :options="config('countries.list')" :selected="old('country_code', config('countries.default'))" autocomplete="country" />
            <x-ui.input name="phone" type="tel" label="Phone number" autocomplete="tel" inputmode="tel" placeholder="+234 801 234 5678" required />
        </div>
        <x-auth.password-input autocomplete="new-password" meter hint="At least 8 characters with upper and lower case letters and a number." />
        <x-auth.password-input name="password_confirmation" label="Confirm password" autocomplete="new-password" />
        <x-ui.button type="submit" class="w-full" size="lg" ::disabled="submitting">
            <span x-show="! submitting">Create account</span><span x-show="submitting" x-cloak>Creating account…</span>
        </x-ui.button>
        <p class="text-center text-xs text-muted">
            By creating an account you agree to our <a href="{{ route('pages.terms') }}" class="underline">terms</a> and <a href="{{ route('pages.privacy') }}" class="underline">privacy policy</a>.
        </p>
    </form>

    <x-slot:below>
        Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800">Sign in</a>
    </x-slot:below>
</x-layouts.auth>
