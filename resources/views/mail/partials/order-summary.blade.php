{{-- Order lines and totals for order emails. Expects $order with items loaded. --}}
<table class="order-summary" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($order->items as $item)
<tr>
<td>{{ $item->quantity }} × {{ $item->product_name }}</td>
<td class="amount">{{ $order->money($item->line_total) }}</td>
</tr>
@endforeach
@if ((float) $order->discount_total > 0)
<tr><td>Discount{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}</td><td class="amount">−{{ $order->money($order->discount_total) }}</td></tr>
@endif
<tr><td>Delivery ({{ $order->shipping_method_name }})</td><td class="amount">{{ (float) $order->shipping_total > 0 ? $order->money($order->shipping_total) : 'Free' }}</td></tr>
@if ((float) $order->tax_total > 0)
<tr><td>{{ config('store.checkout.tax_label') }}</td><td class="amount">{{ $order->money($order->tax_total) }}</td></tr>
@endif
<tr class="total"><td>Total</td><td class="amount">{{ $order->money($order->grand_total) }}</td></tr>
</table>
