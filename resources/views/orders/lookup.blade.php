<x-layouts.store title="Find your order" description="Get a link to your order by email." robots="noindex, nofollow">
    <x-store.page-hero title="Find your order" :breadcrumbs="[['label' => 'Order lookup']]" eyebrow="Order status" />

    <div class="bg-surface">
        <div class="mx-auto max-w-lg px-4 py-8 sm:py-12">
            @if (session('status'))
                <x-ui.alert type="success" class="mb-5">{{ session('status') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert type="error" class="mb-5">{{ session('error') }}</x-ui.alert>
            @endif

            <div class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                <p class="text-sm text-muted">Enter your order number and the email address you used at checkout. We will email you a secure link to the order.</p>
                <form method="POST" action="{{ route('orders.lookup.send') }}" class="mt-5 space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                    <x-ui.input name="number" label="Order number" placeholder="FS-261129-ABCDE" required maxlength="40" class="uppercase" />
                    <x-ui.input name="email" type="email" label="Email address" autocomplete="email" required />
                    <x-ui.button type="submit" class="w-full" icon="mail">Email me the link</x-ui.button>
                </form>
                @auth
                    <p class="mt-5 border-t border-line pt-4 text-sm text-muted">Signed in? Your orders are in <a href="{{ route('account.orders.index') }}" class="font-semibold text-brand-700 hover:underline">My orders</a>.</p>
                @endauth
            </div>
        </div>
    </div>
</x-layouts.store>
