{{-- $navigationCategories is provided by App\View\Composers\StorefrontNavigationComposer. --}}
@php
    $contact = config('store.contact');
    $hasContactDetails = collect($contact)->filter()->isNotEmpty();
    $linkClasses = 'text-muted transition-colors hover:text-brand-700';
    $headingClasses = 'text-sm font-semibold text-ink-900';
@endphp

<footer class="mt-auto border-t border-line bg-surface text-sm" aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Footer</h2>

    <div class="border-b border-line bg-white">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 py-8 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8">
            <div>
                <h3 class="text-base font-semibold text-ink-900">Restock alerts and repair tips</h3>
                <p class="mt-1 text-muted">Hear when hard-to-find boards and panels come back in stock.</p>
            </div>
            <x-store.newsletter compact />
        </div>
    </div>

    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-12 lg:px-8">
        <div class="lg:col-span-4">
            <x-store.logo />
            <p class="mt-4 max-w-sm leading-6 text-muted">
                {{ config('store.name') }} supplies electronics spare parts — TV screens, backlight strips, power boards,
                mainboards and components — to repair technicians and households in Nigeria and abroad.
            </p>

            <h3 class="mt-6 {{ $headingClasses }}">Contact</h3>
            @if ($hasContactDetails)
                <ul class="mt-3 space-y-2 text-muted">
                    @if ($contact['phone'])
                        <li class="flex items-center gap-2"><x-icon name="phone" class="size-4 shrink-0" /><a href="tel:{{ preg_replace('/\s+/', '', $contact['phone']) }}" class="text-ink-800 hover:text-brand-700">{{ $contact['phone'] }}</a></li>
                    @endif
                    @if ($contact['email'])
                        <li class="flex items-center gap-2"><x-icon name="mail" class="size-4 shrink-0" /><a href="mailto:{{ $contact['email'] }}" class="text-ink-800 hover:text-brand-700">{{ $contact['email'] }}</a></li>
                    @endif
                    @if ($contact['address'])
                        <li class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 size-4 shrink-0" /><span>{{ $contact['address'] }}</span></li>
                    @endif
                    @if ($contact['business_hours'])
                        <li class="flex items-center gap-2"><x-icon name="clock" class="size-4 shrink-0" /><span>{{ $contact['business_hours'] }}</span></li>
                    @endif
                </ul>
            @else
                <p class="mt-2 text-muted">Contact details will be published here soon. <a href="{{ route('pages.contact') }}" class="font-medium text-brand-700 hover:underline">Contact page</a></p>
            @endif
        </div>

        <div class="lg:col-span-3">
            <h3 class="{{ $headingClasses }}">Shop</h3>
            <ul class="mt-3 space-y-2">
                <li><a href="{{ route('shop') }}" class="{{ $linkClasses }}">All products</a></li>
                @foreach ($navigationCategories as $category)
                    @foreach ($category->children->take(3) as $child)
                        <li><a href="{{ route('categories.show', $child) }}" class="{{ $linkClasses }}">{{ $child->name }}</a></li>
                    @endforeach
                @endforeach
            </ul>
        </div>

        <div class="lg:col-span-3">
            <h3 class="{{ $headingClasses }}">Customer support</h3>
            <ul class="mt-3 space-y-2">
                <li><a href="{{ route('pages.contact') }}" class="{{ $linkClasses }}">Contact us</a></li>
                <li><a href="{{ route('orders.lookup') }}" class="{{ $linkClasses }}">Track an order</a></li>
                <li><a href="{{ route('pages.faq') }}" class="{{ $linkClasses }}">FAQ</a></li>
                <li><a href="{{ route('pages.shipping') }}" class="{{ $linkClasses }}">Shipping information</a></li>
                <li><a href="{{ route('pages.returns') }}" class="{{ $linkClasses }}">Return policy</a></li>
                @if ($warrantyPagePublished ?? false)
                    <li><a href="{{ route('pages.warranty') }}" class="{{ $linkClasses }}">Warranty information</a></li>
                @endif
            </ul>
        </div>

        <div class="lg:col-span-2">
            <h3 class="{{ $headingClasses }}">Company</h3>
            <ul class="mt-3 space-y-2">
                <li><a href="{{ route('pages.about') }}" class="{{ $linkClasses }}">About us</a></li>
                <li><a href="{{ route('blog.index') }}" class="{{ $linkClasses }}">Repair guides &amp; blog</a></li>
                <li><a href="{{ route('pages.privacy') }}" class="{{ $linkClasses }}">Privacy policy</a></li>
                <li><a href="{{ route('pages.terms') }}" class="{{ $linkClasses }}">Terms &amp; conditions</a></li>
            </ul>
        </div>
    </div>

    <div class="border-t border-line">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 text-xs text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>&copy; {{ now()->year }} {{ config('store.name') }}. All rights reserved.</p>
            <x-store.currency-switcher location="footer" />
            <p>Brand names are used only to identify compatible equipment.</p>
        </div>
    </div>
</footer>
