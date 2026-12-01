<x-mail::message>
# Your order link

Someone asked for a link to order **{{ $order->number }}**. If it was you, open it below.

<x-mail::button :url="$url">
View your order
</x-mail::button>

If you did not ask for this, you can ignore this email. The link only shows this one order.
</x-mail::message>
