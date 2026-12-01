<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $order->number }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1e293b; margin: 0; }
        h1 { font-size: 22px; margin: 0; color: #0f172a; }
        .muted { color: #64748b; }
        .brand { color: #1d4ed8; font-size: 16px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        .items th { text-align: left; background: #f1f5f9; padding: 7px; font-size: 10px; text-transform: uppercase; }
        .items td { padding: 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .right { text-align: right; }
        .totals td { padding: 4px 7px; }
        .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #0f172a; padding-top: 8px; }
        .box { vertical-align: top; width: 33%; padding-right: 12px; }
        .stamp { display: inline-block; padding: 4px 10px; border: 2px solid #059669; color: #059669; font-weight: bold; }
        .unpaid { border-color: #d97706; color: #d97706; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td>
                <div class="brand">{{ config('store.name') }}</div>
                <div class="muted">{{ config('store.tagline') }}</div>
                @if (config('store.contact.address'))<div class="muted">{{ config('store.contact.address') }}</div>@endif
                @if (config('store.contact.email'))<div class="muted">{{ config('store.contact.email') }}</div>@endif
                @if (config('store.contact.phone'))<div class="muted">{{ config('store.contact.phone') }}</div>@endif
            </td>
            <td class="right">
                <h1>{{ $isReceipt ? 'RECEIPT' : 'INVOICE' }}</h1>
                <div>{{ $isReceipt ? 'Receipt' : 'Invoice' }} no: <strong>{{ $order->invoice_number ?? 'PRO-'.$order->number }}</strong></div>
                <div>Order: <strong>{{ $order->number }}</strong></div>
                <div>Date: {{ ($isReceipt ? $order->paid_at : $order->placed_at)?->format('j M Y') }}</div>
                <div style="margin-top: 6px;"><span class="stamp {{ $isReceipt ? '' : 'unpaid' }}">{{ strtoupper($order->payment_status->label()) }}</span></div>
            </td>
        </tr>
    </table>

    <table style="margin-top: 22px;">
        <tr>
            <td class="box">
                <strong>Customer</strong><br>
                {{ $order->customer_name }}<br>{{ $order->email }}<br>{{ $order->phone }}
            </td>
            @if ($order->billingAddress)
                <td class="box">
                    <strong>Billing address</strong><br>
                    @foreach ($order->billingAddress->lines() as $line){{ $line }}<br>@endforeach
                </td>
            @endif
            @if ($order->shippingAddress)
                <td class="box">
                    <strong>Delivery address</strong><br>
                    {{ $order->shippingAddress->recipient_name }}<br>
                    @foreach ($order->shippingAddress->lines() as $line){{ $line }}<br>@endforeach
                </td>
            @endif
        </tr>
    </table>

    <table class="items" style="margin-top: 22px;">
        <thead>
            <tr><th>Item</th><th>SKU</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->mpn)<br><span class="muted">MPN {{ $item->mpn }}</span>@endif</td>
                    <td>{{ $item->sku }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ $order->money($item->unit_price) }}</td>
                    <td class="right">{{ $order->money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top: 12px; width: 45%; margin-left: 55%;">
        <tr><td>Subtotal</td><td class="right">{{ $order->money($order->subtotal) }}</td></tr>
        @if ((float) $order->discount_total > 0)
            <tr><td>Discount{{ $order->coupon_code ? " ({$order->coupon_code})" : '' }}</td><td class="right">-{{ $order->money($order->discount_total) }}</td></tr>
        @endif
        <tr><td>Delivery: {{ $order->shipping_method_name }}</td><td class="right">{{ $order->money($order->shipping_total) }}</td></tr>
        @if ((float) $order->tax_total > 0)
            <tr><td>{{ config('store.checkout.tax_label') }}</td><td class="right">{{ $order->money($order->tax_total) }}</td></tr>
        @endif
        <tr class="grand"><td>Total ({{ $order->currency }})</td><td class="right">{{ $order->money($order->grand_total) }}</td></tr>
        @if ((float) $order->refunded_total > 0)
            <tr><td>Refunded</td><td class="right">-{{ $order->money($order->refunded_total) }}</td></tr>
        @endif
    </table>

    @if ($isReceipt && $order->successfulPayment)
        <p style="margin-top: 22px;" class="muted">
            Paid {{ $order->money($order->successfulPayment->amount) }} via {{ ucfirst($order->successfulPayment->gateway) }}{{ $order->successfulPayment->payment_type ? ' ('.$order->successfulPayment->payment_type.')' : '' }}
            on {{ $order->successfulPayment->paid_at?->format('j M Y, g:i a') }}. Reference {{ $order->successfulPayment->reference }}.
        </p>
    @else
        <p style="margin-top: 22px;" class="muted">This invoice is unpaid. Pay online from your order page; items are reserved for a limited time.</p>
    @endif

    <p class="muted" style="margin-top: 30px;">Thank you for shopping with {{ config('store.name') }}.</p>
</body>
</html>
