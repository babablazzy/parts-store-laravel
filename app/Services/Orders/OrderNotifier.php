<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Notifications\OrderUpdate;
use Illuminate\Support\Facades\Notification;

/**
 * Sends order emails to the address on the order (guests and customers alike).
 */
class OrderNotifier
{
    public function send(Order $order, string $event, ?string $detail = null): void
    {
        Notification::route('mail', [$order->email => $order->customer_name])
            ->notify(new OrderUpdate($order, $event, $detail));
    }
}
