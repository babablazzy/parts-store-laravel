<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderStatusService;
use App\Services\Payments\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('orders:release-expired')]
#[Description('Cancel unpaid orders whose stock reservation has expired and return the stock')]
class ReleaseExpiredReservations extends Command
{
    public function handle(PaymentService $payments, OrderStatusService $statuses): int
    {
        $released = 0;

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use ($payments, $statuses, &$released): void {
                foreach ($orders as $order) {
                    // A customer may have paid without us hearing back: ask the gateway before cancelling.
                    $order->payments()
                        ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Processing])
                        ->get()
                        ->each(fn (Payment $payment) => $payments->reconcile($payment));

                    $order->refresh();

                    if ($order->status !== OrderStatus::PendingPayment || $order->payment_status->isPaid()) {
                        continue;
                    }

                    try {
                        $statuses->transition($order, OrderStatus::Cancelled, null, 'Reservation expired before payment was completed.', customerMessage: 'Payment was not completed in time, so the reserved items were released.');
                        $released++;
                    } catch (ValidationException) {
                        continue;
                    }
                }
            });

        $this->components->info("Released {$released} expired ".str('reservation')->plural($released).'.');

        return self::SUCCESS;
    }
}
