@php
    $user = auth()->user();
    $initial = [
        'first_name' => old('first_name', $user?->first_name ?? ''),
        'last_name' => old('last_name', $user?->last_name ?? ''),
        'email' => old('email', $user?->email ?? ''),
        'phone' => old('phone', $user?->phone ?? ''),
        'country_code' => old('country_code', $user?->country_code ?? config('countries.default')),
        'state' => old('state', ''),
        'city' => old('city', ''),
        'postal_code' => old('postal_code', ''),
        'street_address' => old('street_address', ''),
        'address_line_2' => old('address_line_2', ''),
        'delivery_instructions' => old('delivery_instructions', ''),
        'billing_same_as_shipping' => (bool) old('billing_same_as_shipping', true),
        'billing' => array_merge(['country_code' => config('countries.default'), 'state' => '', 'city' => '', 'postal_code' => '', 'street_address' => '', 'address_line_2' => ''], (array) old('billing', [])),
        'shipping_method_id' => (string) old('shipping_method_id', ''),
        'coupon_code' => old('coupon_code', ''),
    ];
    $config = [
        'quoteUrl' => route('checkout.quote'),
        'initial' => $initial,
        'summary' => $summary,
        'savedAddresses' => $savedAddresses,
        'errorFields' => $errors->keys(),
    ];
    $countries = config('countries.list');
    $regionLabels = config('countries.region_labels');
    $postalRequired = config('countries.postal_code_required');
    $field = 'h-10 w-full rounded-md border border-ink-700/25 bg-white px-3 text-base text-ink-900 shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none sm:text-sm';
@endphp

<x-layouts.store title="Checkout" description="Complete your order securely." robots="noindex, nofollow">
    <x-analytics.event name="begin_checkout" :params="[
        'currency' => $summary['currency'],
        'items' => collect($summary['lines'])->map(fn ($line) => ['item_id' => $line['sku'], 'item_name' => $line['name'], 'price' => (float) $line['unit_price'], 'quantity' => $line['quantity']])->all(),
    ]" />

    <div class="bg-surface" x-data="checkoutForm(@js($config))">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold text-ink-900 sm:text-3xl">Checkout</h1>
                <p class="flex items-center gap-1.5 text-sm text-muted"><x-icon name="shield-check" class="size-4.5 text-emerald-600" /> Secure payment by Flutterwave</p>
            </div>

            @guest
                <p class="mt-2 text-sm text-muted">
                    Checking out as a guest. <a href="{{ route('login', ['return' => '/checkout']) }}" class="font-semibold text-brand-700 hover:underline">Sign in</a> to use saved addresses and track orders in your account.
                </p>
            @endguest

            {{-- Step indicator --}}
            <ol class="mt-6 grid scroll-mt-36 grid-cols-4 gap-2 lg:scroll-mt-44" aria-label="Checkout steps" x-ref="stepTop">
                <template x-for="(label, index) in steps" :key="label">
                    <li>
                        <button type="button" x-on:click="index + 1 < step && go(index + 1)" :disabled="index + 1 > step"
                            class="flex w-full flex-col items-start gap-1.5 text-left disabled:cursor-default" :aria-current="index + 1 === step ? 'step' : null">
                            <span class="h-1 w-full rounded-sm transition-colors" :class="index + 1 <= step ? 'bg-brand-600' : 'bg-line'"></span>
                            <span class="text-[11px] font-semibold leading-tight sm:text-xs" :class="index + 1 === step ? 'text-brand-700' : 'text-muted'">
                                <span class="hidden sm:inline" x-text="`${index + 1}. `"></span><span x-text="label"></span>
                            </span>
                        </button>
                    </li>
                </template>
            </ol>

            @if ($errors->any())
                <x-ui.alert type="error" class="mt-5" title="Please check your details">
                    {{ $errors->first() }}
                </x-ui.alert>
            @endif

            <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_22rem] lg:gap-8">
                <form method="POST" action="{{ route('checkout.store') }}" x-on:submit="submit($event)" novalidate class="min-w-0 space-y-5">
                    @csrf
                    <input type="hidden" name="checkout_key" value="{{ $checkoutKey }}">
                    <input type="hidden" name="shipping_method_id" :value="form.shipping_method_id">
                    <input type="hidden" name="coupon_code" :value="form.coupon_code">
                    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                    <p x-show="stepError" x-cloak x-text="stepError" role="alert" class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-700"></p>

                    {{-- 1. Contact --}}
                    <section x-show="step === 1" class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                        <h2 class="text-lg font-semibold text-ink-900">Contact details</h2>
                        <p class="mt-1 text-sm text-muted">We send your order confirmation and delivery updates here.</p>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            @foreach (['first_name' => ['First name', 'given-name', 'text'], 'last_name' => ['Last name', 'family-name', 'text'], 'email' => ['Email address', 'email', 'email'], 'phone' => ['Phone number', 'tel', 'tel']] as $name => [$label, $autocomplete, $type])
                                <div class="flex flex-col gap-1.5">
                                    <label for="{{ $name }}" class="text-sm font-medium text-ink-800">{{ $label }}</label>
                                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" x-model="form.{{ $name }}" autocomplete="{{ $autocomplete }}" required maxlength="255"
                                        @if ($name === 'email') x-on:change="form.coupon_code && quote()" @endif
                                        @class([$field, '!border-red-400' => $errors->has($name)])>
                                    @error($name)<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-6 flex justify-end">
                            <x-ui.button x-on:click="go(2)" icon="chevron-right">Continue to address</x-ui.button>
                        </div>
                    </section>

                    {{-- 2. Address --}}
                    <section x-show="step === 2" x-cloak class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                        <h2 class="text-lg font-semibold text-ink-900">Delivery address</h2>

                        <template x-if="savedAddresses.length">
                            <div class="mt-4 flex flex-col gap-1.5">
                                <label for="saved_address" class="text-sm font-medium text-ink-800">Use a saved address</label>
                                <select id="saved_address" x-model="selectedAddressId" x-on:change="useAddress($event.target.value)" class="{{ $field }}">
                                    <option value="">Enter a new address</option>
                                    <template x-for="address in savedAddresses" :key="address.id">
                                        <option :value="String(address.id)" x-text="`${address.label}: ${address.street_address}, ${address.city}`"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <label for="country_code" class="text-sm font-medium text-ink-800">Country</label>
                                <select id="country_code" name="country_code" x-model="form.country_code" autocomplete="country" class="{{ $field }}">
                                    @foreach ($countries as $code => $name)
                                        <option value="{{ $code }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('country_code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <label for="street_address" class="text-sm font-medium text-ink-800">Street address</label>
                                <input id="street_address" name="street_address" x-model="form.street_address" autocomplete="address-line1" required maxlength="255" @class([$field, '!border-red-400' => $errors->has('street_address')])>
                                @error('street_address')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <label for="address_line_2" class="text-sm font-medium text-ink-800">Apartment, suite, landmark <span class="font-normal text-muted">(optional)</span></label>
                                <input id="address_line_2" name="address_line_2" x-model="form.address_line_2" autocomplete="address-line2" maxlength="255" class="{{ $field }}">
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="city" class="text-sm font-medium text-ink-800">City / town</label>
                                <input id="city" name="city" x-model="form.city" autocomplete="address-level2" required maxlength="100" @class([$field, '!border-red-400' => $errors->has('city')])>
                                @error('city')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="state" class="text-sm font-medium text-ink-800" x-text="@js($regionLabels)[form.country_code] ?? 'State / region'">State / region</label>
                                <input id="state" name="state" x-model="form.state" autocomplete="address-level1" required maxlength="100" @class([$field, '!border-red-400' => $errors->has('state')])>
                                @error('state')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label for="postal_code" class="text-sm font-medium text-ink-800">Postal code <span x-show="! @js($postalRequired).includes(form.country_code)" class="font-normal text-muted">(optional)</span></label>
                                <input id="postal_code" name="postal_code" x-model="form.postal_code" autocomplete="postal-code" maxlength="20" @class([$field, 'uppercase', '!border-red-400' => $errors->has('postal_code')])>
                                @error('postal_code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <label for="delivery_instructions" class="text-sm font-medium text-ink-800">Delivery instructions <span class="font-normal text-muted">(optional)</span></label>
                                <textarea id="delivery_instructions" name="delivery_instructions" x-model="form.delivery_instructions" rows="2" maxlength="500" placeholder="Gate code, landmark, best time to call…"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base shadow-xs focus:border-brand-500 focus:ring-2 focus:ring-brand-600/20 focus:outline-none sm:text-sm"></textarea>
                                @error('delivery_instructions')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="mt-5 border-t border-line pt-5">
                            <input type="hidden" name="billing_same_as_shipping" :value="form.billing_same_as_shipping ? 1 : 0">
                            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-800">
                                <input type="checkbox" x-model="form.billing_same_as_shipping" class="size-4 rounded border-slate-300 accent-brand-600">
                                Billing address is the same as delivery address
                            </label>

                            <div x-show="! form.billing_same_as_shipping" x-cloak class="mt-4 grid gap-4 sm:grid-cols-2">
                                <div class="flex flex-col gap-1.5 sm:col-span-2">
                                    <label for="billing_country" class="text-sm font-medium text-ink-800">Billing country</label>
                                    <select id="billing_country" name="billing[country_code]" x-model="form.billing.country_code" class="{{ $field }}">
                                        @foreach ($countries as $code => $name)
                                            <option value="{{ $code }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @foreach (['street_address' => 'Street address', 'address_line_2' => 'Apartment, suite (optional)', 'city' => 'City / town', 'state' => 'State / region', 'postal_code' => 'Postal code'] as $name => $label)
                                    <div @class(['flex flex-col gap-1.5', 'sm:col-span-2' => in_array($name, ['street_address', 'address_line_2'])])>
                                        <label for="billing_{{ $name }}" class="text-sm font-medium text-ink-800">{{ $label }}</label>
                                        <input id="billing_{{ $name }}" name="billing[{{ $name }}]" x-model="form.billing.{{ $name }}" maxlength="255" @class([$field, '!border-red-400' => $errors->has("billing.{$name}")])>
                                        @error("billing.{$name}")<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <x-ui.button variant="ghost" x-on:click="go(1)">Back</x-ui.button>
                            <x-ui.button x-on:click="go(3)" icon="chevron-right">Continue to delivery</x-ui.button>
                        </div>
                    </section>

                    {{-- 3. Delivery --}}
                    <section x-show="step === 3" x-cloak class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                        <h2 class="text-lg font-semibold text-ink-900">Delivery method</h2>
                        <p class="mt-1 text-sm text-muted">Delivery prices are estimates based on your address and the parcel weight.</p>

                        <div x-show="quoting && ! summary.shipping_options.length" class="mt-5 space-y-3">
                            <div class="h-16 animate-pulse rounded-xl bg-slate-100"></div>
                            <div class="h-16 animate-pulse rounded-xl bg-slate-100"></div>
                        </div>

                        <div x-show="! quoting && ! summary.shipping_options.length" class="mt-5">
                            <x-ui.alert type="warning" title="No delivery options for this address yet">
                                Contact us and we will arrange delivery for you.
                                <a href="{{ route('pages.contact') }}" class="font-semibold underline">Contact the store</a>
                            </x-ui.alert>
                        </div>

                        <fieldset class="mt-5 space-y-3" x-show="summary.shipping_options.length">
                            <legend class="sr-only">Choose a delivery method</legend>
                            <template x-for="option in summary.shipping_options" :key="option.id">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                                    :class="String(form.shipping_method_id) === String(option.id) ? 'border-brand-500 bg-brand-50/60 ring-2 ring-brand-500/20' : 'border-line hover:border-brand-300'">
                                    <input type="radio" name="shipping_choice" :value="option.id" :checked="String(form.shipping_method_id) === String(option.id)"
                                        x-on:change="chooseShipping(option.id)" class="mt-1 size-4 accent-brand-600">
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                            <span class="font-semibold text-ink-900" x-text="option.name"></span>
                                            <span class="font-semibold" :class="option.is_free ? 'text-emerald-600' : 'text-ink-900'" x-text="option.formatted_amount"></span>
                                        </span>
                                        <span x-show="option.delivery_estimate" class="mt-0.5 flex items-center gap-1 text-sm text-muted"><x-icon name="clock" class="size-3.5" /> <span x-text="option.delivery_estimate"></span></span>
                                        <span x-show="option.description" class="mt-0.5 block text-sm text-muted" x-text="option.description"></span>
                                    </span>
                                </label>
                            </template>
                        </fieldset>
                        @error('shipping_method_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

                        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                            <x-ui.button variant="ghost" x-on:click="go(2)">Back</x-ui.button>
                            <x-ui.button x-on:click="go(4)" icon="chevron-right">Review order</x-ui.button>
                        </div>
                    </section>

                    {{-- 4. Review & pay --}}
                    <section x-show="step === 4" x-cloak class="space-y-5">
                        <div class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                            <h2 class="text-lg font-semibold text-ink-900">Review your order</h2>
                            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                                <div class="rounded-xl bg-surface p-4">
                                    <dt class="flex items-center justify-between font-semibold text-ink-900">Contact <button type="button" x-on:click="go(1)" class="text-xs font-semibold text-brand-700">Edit</button></dt>
                                    <dd class="mt-1 break-words text-muted"><span x-text="`${form.first_name} ${form.last_name}`"></span><br><span x-text="form.email"></span><br><span x-text="form.phone"></span></dd>
                                </div>
                                <div class="rounded-xl bg-surface p-4">
                                    <dt class="flex items-center justify-between font-semibold text-ink-900">Deliver to <button type="button" x-on:click="go(2)" class="text-xs font-semibold text-brand-700">Edit</button></dt>
                                    <dd class="mt-1 break-words text-muted">
                                        <span x-text="form.street_address"></span><span x-show="form.address_line_2" x-text="`, ${form.address_line_2}`"></span><br>
                                        <span x-text="`${form.city}, ${form.state} ${form.postal_code ?? ''}`"></span><br>
                                        <span x-text="@js($countries)[form.country_code]"></span>
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-surface p-4 sm:col-span-2">
                                    <dt class="flex items-center justify-between font-semibold text-ink-900">Delivery <button type="button" x-on:click="go(3)" class="text-xs font-semibold text-brand-700">Edit</button></dt>
                                    <dd class="mt-1 text-muted" x-text="(summary.shipping_options.find((option) => String(option.id) === String(form.shipping_method_id)) ?? {}).name ?? 'Not chosen'"></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                            <label class="flex cursor-pointer items-start gap-2.5 text-sm text-ink-800">
                                <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms')) required class="mt-0.5 size-4 shrink-0 rounded border-slate-300 accent-brand-600">
                                <span>I agree to the <a href="{{ route('pages.terms') }}" target="_blank" class="font-semibold text-brand-700 underline">terms</a> and <a href="{{ route('pages.returns') }}" target="_blank" class="font-semibold text-brand-700 underline">returns policy</a>.</span>
                            </label>
                            @error('accept_terms')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

                            <button type="submit" :disabled="submitting || quoting || summary.has_blocking_issues"
                                class="mt-5 inline-flex h-13 w-full items-center justify-center gap-2 rounded-md bg-brand-600 px-6 text-base font-semibold text-white shadow-sm transition-colors hover:bg-brand-700 active:bg-brand-800 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none disabled:shadow-none">
                                <x-icon name="shield-check" class="size-5" />
                                <span x-text="submitting ? 'Taking you to payment…' : `Pay ${summary.grand_total}`">Place order and pay</span>
                            </button>
                            <p class="mt-3 text-center text-xs text-muted">You will pay on Flutterwave's secure page (card, bank transfer or USSD). We never see or store your card details.</p>
                            <div class="mt-4 text-center">
                                <x-ui.button variant="ghost" size="sm" x-on:click="go(3)">Back</x-ui.button>
                            </div>
                        </div>
                    </section>
                </form>

                {{-- Order summary (server-calculated) --}}
                <aside aria-label="Order summary" class="order-first lg:order-none lg:sticky lg:top-40 lg:self-start" x-data="{ open: false }">
                    <div class="rounded-2xl border border-line bg-white shadow-card">
                        <button type="button" x-on:click="open = ! open" class="flex w-full items-center justify-between gap-3 p-4 text-left lg:hidden" :aria-expanded="open">
                            <span class="flex items-center gap-2 text-sm font-semibold text-brand-700"><x-icon name="cart" class="size-4.5" /> <span x-text="open ? 'Hide order summary' : 'Show order summary'"></span></span>
                            <span class="font-semibold text-ink-900" x-text="summary.grand_total"></span>
                        </button>
                        <div class="border-t border-line p-5 lg:block lg:border-0" :class="open ? 'block' : 'hidden'">
                            <h2 class="hidden font-semibold lg:block">Order summary</h2>
                            <ul class="space-y-3 lg:mt-4">
                                <template x-for="line in summary.lines" :key="line.product_id">
                                    <li class="flex gap-3">
                                        <span class="relative flex size-14 shrink-0 items-center justify-center rounded-lg bg-surface ring-1 ring-line">
                                            <img x-show="line.image" :src="line.image" :alt="line.name" class="size-full object-contain p-1">
                                            <span class="absolute -top-1.5 -right-1.5 flex size-5 items-center justify-center rounded-full bg-ink-800 text-[10px] font-semibold text-white" x-text="line.quantity"></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="line-clamp-2 text-sm font-medium text-ink-900" x-text="line.name"></span>
                                            <span x-show="line.issue" class="text-xs font-semibold text-red-600" x-text="line.issue"></span>
                                        </span>
                                        <span class="shrink-0 text-sm font-semibold" x-text="line.formatted_line_total"></span>
                                    </li>
                                </template>
                            </ul>

                            <div class="mt-5 border-t border-line pt-4">
                                <template x-if="! form.coupon_code">
                                    <div class="flex gap-2">
                                        <label for="coupon" class="sr-only">Coupon code</label>
                                        <input id="coupon" x-model="couponInput" x-on:keydown.enter.prevent="applyCoupon()" placeholder="Coupon code" maxlength="50"
                                            class="h-10 min-w-0 flex-1 rounded-md border border-ink-700/25 px-3 text-base uppercase shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none sm:text-sm">
                                        <button type="button" x-on:click="applyCoupon()" :disabled="! couponInput.trim() || quoting" class="h-10 shrink-0 rounded-md border border-line bg-white px-4 text-sm font-semibold text-ink-900 shadow-sm hover:bg-surface disabled:text-muted">Apply</button>
                                    </div>
                                </template>
                                <template x-if="form.coupon_code">
                                    <div class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-sm">
                                        <span class="font-semibold text-emerald-800"><span x-text="form.coupon_code"></span> applied</span>
                                        <button type="button" x-on:click="removeCoupon()" class="text-xs font-semibold text-red-600">Remove</button>
                                    </div>
                                </template>
                                @error('coupon_code')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <dl class="mt-4 space-y-2 text-sm" :class="quoting && 'opacity-60'">
                                <div class="flex justify-between gap-3"><dt class="text-muted">Subtotal</dt><dd class="font-semibold" x-text="summary.subtotal"></dd></div>
                                <div x-show="summary.discount" class="flex justify-between gap-3"><dt class="text-muted">Discount</dt><dd class="font-semibold text-emerald-600" x-text="`−${summary.discount}`"></dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-muted">Delivery <span class="text-xs text-muted">(estimate)</span></dt><dd class="text-right font-semibold" x-text="summary.shipping ?? 'Choose a method'"></dd></div>
                                <div x-show="summary.tax" class="flex justify-between gap-3"><dt class="text-muted" x-text="summary.tax_label"></dt><dd class="font-semibold" x-text="summary.tax"></dd></div>
                            </dl>
                            <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                                <span class="font-semibold">Total <span class="text-xs font-normal text-muted" x-text="summary.currency"></span></span>
                                <span class="text-2xl font-semibold text-brand-800" x-text="summary.grand_total"></span>
                            </div>
                            <p x-show="summary.currency_note" x-cloak class="mt-3 rounded-lg bg-brand-50 p-2.5 text-xs text-brand-900" x-text="summary.currency_note"></p>
                            <a href="{{ route('cart.show') }}" class="mt-3 inline-block text-xs font-semibold text-brand-700 hover:underline">Edit cart</a>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.store>
