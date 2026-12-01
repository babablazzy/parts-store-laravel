<x-layouts.account title="Profile" :breadcrumbs="[['label' => 'Profile']]">
    <x-admin.form-section title="Your details" icon="user" description="Changes to your email address take effect after you confirm them from the new inbox.">
        @if ($user->pending_email)
            <x-ui.alert type="info" title="Email change waiting for confirmation">
                We sent a link to <strong>{{ $user->pending_email }}</strong>. Until you open it, we keep using {{ $user->email }}.
                <form method="POST" action="{{ route('account.profile.cancel-email') }}" class="mt-1">
                    @csrf @method('DELETE')
                    <button type="submit" class="font-semibold underline">Cancel this change</button>
                </form>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('account.profile.update') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf @method('PUT')
            <x-ui.input name="first_name" label="First name" :value="$user->first_name" autocomplete="given-name" required />
            <x-ui.input name="last_name" label="Last name" :value="$user->last_name" autocomplete="family-name" required />
            <x-ui.input name="email" type="email" label="Email address" :value="$user->email" autocomplete="email" required
                :hint="$user->hasVerifiedEmail() ? 'Verified' : 'Not verified yet'" />
            <x-ui.input name="phone" type="tel" label="Phone number" :value="$user->phone" autocomplete="tel" inputmode="tel" required />
            <x-ui.select name="country_code" label="Country" :options="config('countries.list')" :selected="$user->country_code ?? config('countries.default')" autocomplete="country" />
            <div class="flex items-center gap-3 sm:col-span-2">
                <x-ui.button type="submit">Save changes</x-ui.button>
                <span class="text-xs text-muted">Last updated {{ $user->updated_at->diffForHumans() }}</span>
            </div>
        </form>
    </x-admin.form-section>
</x-layouts.account>
