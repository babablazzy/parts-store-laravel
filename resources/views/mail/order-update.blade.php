<x-mail::message>
# {{ $headline }}

Hello {{ $order->customer_name }},

@foreach ($lines as $line)
{{ $line }}

@endforeach
<x-mail::panel>
**Order {{ $order->number }}** · <span class="status-pill">{{ $order->status->label() }}</span><br>
Placed {{ $order->placed_at?->format('j M Y') }}
</x-mail::panel>

@if ($showSummary)
@include('mail.partials.order-summary')
@endif

<x-mail::button :url="$url" :color="$buttonColor">
{{ $buttonLabel }}
</x-mail::button>

Thank you for shopping with {{ config('store.name') }}.
</x-mail::message>
