<x-layouts.admin title="Coupons" subtitle="Discount codes customers can enter at checkout.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.coupons.create')" icon="plus">New coupon</x-ui.button>
    </x-slot:actions>

    @if ($coupons->isEmpty())
        <x-ui.empty-state icon="bolt" title="No coupons yet" />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($coupons as $coupon)
                    @php($expired = $coupon->expires_at?->isPast())
                    <li>
                        <a href="{{ route('admin.coupons.edit', $coupon) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 hover:bg-brand-50/40">
                            <span class="min-w-0">
                                <span class="block font-mono font-bold text-ink-900">{{ $coupon->code }}</span>
                                <span class="block text-xs text-muted">{{ $coupon->valueLabel() }} · {{ $coupon->applies_to->label() }}{{ $coupon->expires_at ? ' · ends '.$coupon->expires_at->format('j M Y') : '' }}</span>
                            </span>
                            <span class="flex items-center gap-2 text-sm">
                                <span class="text-muted">{{ $coupon->redemptions_count }}{{ $coupon->usage_limit ? ' / '.$coupon->usage_limit : '' }} used</span>
                                @if (! $coupon->is_active)
                                    <x-ui.badge color="slate">Inactive</x-ui.badge>
                                @elseif ($expired)
                                    <x-ui.badge color="red">Expired</x-ui.badge>
                                @else
                                    <x-ui.badge color="green">Active</x-ui.badge>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$coupons" />
    @endif
</x-layouts.admin>
