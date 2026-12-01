@php
    $contact = config('store.contact');
    $channels = array_filter([
        ['icon' => 'phone', 'label' => 'Phone', 'value' => $contact['phone'], 'href' => $contact['phone'] ? 'tel:'.preg_replace('/\s+/', '', $contact['phone']) : null],
        ['icon' => 'chat', 'label' => 'WhatsApp', 'value' => $contact['whatsapp'], 'href' => $contact['whatsapp'] ? 'https://wa.me/'.preg_replace('/\D+/', '', $contact['whatsapp']) : null],
        ['icon' => 'mail', 'label' => 'Email', 'value' => $contact['email'], 'href' => $contact['email'] ? 'mailto:'.$contact['email'] : null],
        ['icon' => 'map-pin', 'label' => 'Address', 'value' => $contact['address'], 'href' => null],
        ['icon' => 'clock', 'label' => 'Business hours', 'value' => $contact['business_hours'], 'href' => null],
    ], fn (array $channel): bool => filled($channel['value']));
@endphp

<x-layouts.page
    title="Contact us"
    description="Contact {{ config('store.name') }} to order electronics spare parts, check compatibility or request a part we do not list."
    intro="Questions about a part, compatibility or an order? Get in touch.">
    <div class="grid gap-10 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <h2 class="text-lg font-semibold text-ink-900">Ways to reach us</h2>

            @if ($channels !== [])
                <ul class="mt-5 space-y-4">
                    @foreach ($channels as $channel)
                        <li class="flex gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <x-icon :name="$channel['icon']" class="size-5" />
                            </span>
                            <div class="text-sm">
                                <p class="text-muted">{{ $channel['label'] }}</p>
                                @if ($channel['href'])
                                    <a href="{{ $channel['href'] }}" class="font-medium text-ink-900 hover:text-brand-700">{{ $channel['value'] }}</a>
                                @else
                                    <p class="font-medium text-ink-900">{{ $channel['value'] }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.alert type="info" class="mt-5">
                    Our phone, email and address details will be published here shortly.
                </x-ui.alert>
            @endif

            <div class="mt-8 rounded-xl bg-surface p-5 text-sm text-ink-800">
                <p class="font-semibold text-ink-900">Help us find your part faster</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Your device brand and model number</li>
                    <li>The board number or panel model printed on the part</li>
                    <li>A clear photo of the part label</li>
                </ul>
            </div>
        </div>

        <div class="lg:col-span-3">
            <x-ui.card>
                <x-slot:header>
                    <h2 class="text-lg font-semibold text-ink-900">Send a message</h2>
                    <p class="mt-1 text-sm text-muted">The online contact form opens soon. Until then, please use the contact details on this page.</p>
                </x-slot:header>

                <form class="grid gap-5 sm:grid-cols-2" aria-describedby="contact-form-status" x-data x-on:submit.prevent>
                    <x-ui.input name="name" label="Full name" autocomplete="name" disabled />
                    <x-ui.input name="email" type="email" label="Email address" autocomplete="email" disabled />
                    <x-ui.input name="part_number" label="Part or model number" class="sm:col-span-1" disabled />
                    <x-ui.select name="topic" label="Topic" :options="['part' => 'Find a part', 'order' => 'Place an order', 'warranty' => 'Warranty or return', 'other' => 'Something else']" disabled />
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="message" label="Message" rows="5" disabled />
                    </div>
                    <div class="flex items-center gap-4 sm:col-span-2">
                        <x-ui.button type="submit" disabled>Send message</x-ui.button>
                        <p id="contact-form-status" class="text-sm text-muted">Form not yet available.</p>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.page>
