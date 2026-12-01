<x-layouts.page
    title="About us"
    description="Learn about {{ config('store.name') }}, a specialist supplier of TV and electronics spare parts for technicians and households in Nigeria and abroad."
    intro="A specialist supplier of electronics spare parts for repair technicians and households.">
    <div class="grid gap-12 lg:grid-cols-3">
        <div class="prose-store lg:col-span-2">
            <h2>What we do</h2>
            <p>
                {{ config('store.name') }} sells replacement parts for televisions and other consumer electronics — LCD and LED
                screens, backlight strips, power supply boards, mainboards, LED drivers and discrete components such as
                capacitors and integrated circuits.
            </p>
            <p>
                We are a single seller: every product on this website is stocked and shipped by us. That means one point of
                contact for questions, orders and warranty support.
            </p>

            <h2>How we help you find the right part</h2>
            <ul>
                <li>Every listing shows the SKU, manufacturer part number (MPN) and condition.</li>
                <li>Technical specifications are listed in full, so you can compare them with your original part.</li>
                <li>Compatible equipment models are listed wherever they are known.</li>
                <li>If you cannot find a part, <a href="{{ route('pages.contact') }}">contact us</a> with the board number or panel model.</li>
            </ul>

            <h2>Who we serve</h2>
            <p>
                We supply repair technicians, electronics workshops and individual customers across Nigeria, and ship
                internationally.
            </p>
        </div>

        <aside class="space-y-4">
            @foreach ([
                ['icon' => 'cpu', 'title' => 'Part-number matching', 'body' => 'Search by SKU, MPN, board number or brand.'],
                ['icon' => 'shield-check', 'title' => 'Warranty on every part', 'body' => 'Warranty terms are shown on each product page.'],
                ['icon' => 'truck', 'title' => 'Careful packaging', 'body' => 'Fragile panels are double-boxed for transit.'],
            ] as $point)
                <x-ui.card class="flex gap-4">
                    <x-icon :name="$point['icon']" class="size-6 text-brand-600" />
                    <div>
                        <h3 class="font-semibold text-ink-900">{{ $point['title'] }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ $point['body'] }}</p>
                    </div>
                </x-ui.card>
            @endforeach
        </aside>
    </div>
</x-layouts.page>
