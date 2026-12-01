<x-mail::message>
# {{ $headline }}

Hello {{ $order->customer_name }},

@switch($status->value)
@case('created')
Good news: your order {{ $order->number }} has been handed to {{ $shipment->carrierName() }}.
@break
@case('out_for_delivery')
Your parcel for order {{ $order->number }} is out for delivery today. Please keep your phone close so the rider can reach you.
@break
@case('delivered')
Your parcel for order {{ $order->number }} has been delivered. We hope the part works perfectly.
@break
@case('delivery_failed')
The courier could not deliver your parcel for order {{ $order->number }}. They will usually try again; reply to this email if you need to change the delivery details.
@break
@case('returned')
Your parcel for order {{ $order->number }} is being returned to us. Our team will contact you about the next steps.
@break
@default
There is an update on the delivery of order {{ $order->number }}.
@endswitch

<x-mail::panel>
**Carrier:** {{ $shipment->carrierName() }}<br>
**Waybill:** {{ $shipment->waybill_number }}<br>
**Status:** {{ $status->label() }}
@if ($shipment->estimated_delivery_date)
<br>**Estimated delivery:** {{ $shipment->estimated_delivery_date->format('j M Y') }}
@endif
</x-mail::panel>

<x-mail::button :url="$url">
Track your order
</x-mail::button>

@if ($shipment->tracking_url)
You can also follow the parcel on the [carrier's tracking page]({{ $shipment->tracking_url }}).
@endif
</x-mail::message>
