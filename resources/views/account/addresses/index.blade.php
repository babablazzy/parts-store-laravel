<x-layouts.account title="Address book" :breadcrumbs="[['label' => 'Addresses']]">
    @error('address')<x-ui.alert type="error">{{ $message }}</x-ui.alert>@enderror

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Saved addresses are offered at checkout. You can deliver anywhere in Nigeria or abroad.</p>
        <x-ui.button :href="route('account.addresses.create')" icon="plus">Add address</x-ui.button>
    </div>

    @if ($addresses->isEmpty())
        <x-ui.empty-state icon="map-pin" title="No saved addresses" description="Add a delivery address to check out faster.">
            <x-ui.button :href="route('account.addresses.create')" icon="plus">Add your first address</x-ui.button>
        </x-ui.empty-state>
    @else
        <ul class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($addresses as $address)
                <li @class(['flex flex-col rounded-2xl border bg-white p-5 shadow-card', 'border-brand-300 ring-2 ring-brand-100' => $address->is_default_shipping, 'border-line' => ! $address->is_default_shipping])>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold">{{ $address->label }}</h2>
                        <x-ui.badge>{{ $address->type->label() }}</x-ui.badge>
                        @if ($address->is_default_shipping)<x-ui.badge color="brand" dot>Default shipping</x-ui.badge>@endif
                        @if ($address->is_default_billing)<x-ui.badge color="green" dot>Default billing</x-ui.badge>@endif
                    </div>
                    <address class="mt-3 flex-1 text-sm leading-6 text-muted not-italic">
                        <span class="font-semibold text-ink-900">{{ $address->recipient_name }}</span><br>
                        @foreach ($address->lines() as $line){{ $line }}<br>@endforeach
                        <span class="text-muted">{{ $address->phone }}</span>
                    </address>
                    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line pt-3 text-sm">
                        <a href="{{ route('account.addresses.edit', $address) }}" class="font-semibold text-brand-700 hover:text-brand-800">Edit</a>
                        @foreach (['shipping', 'billing'] as $kind)
                            @unless ($address->{"is_default_{$kind}"})
                                <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="kind" value="{{ $kind }}">
                                    <button type="submit" class="font-medium text-muted hover:text-ink-900">Use for {{ $kind }}</button>
                                </form>
                            @endunless
                        @endforeach
                        <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" class="ml-auto"
                            x-data x-on:submit="if (! confirm('Delete this address?')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="font-medium text-red-600 hover:text-red-700">Delete</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.account>
