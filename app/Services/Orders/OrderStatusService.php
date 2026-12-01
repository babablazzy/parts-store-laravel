<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Checkout\CouponService;
use App\Services\Inventory\InventoryReservationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place an order's fulfilment status changes. Enforces the allowed
 * transitions, writes the status history and applies stock side effects.
 */
class OrderStatusService
{
    public function __construct(
        private InventoryReservationService $inventory,
        private CouponService $coupons,
        private OrderNotifier $notifier,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  ?string  $note  Internal note kept in the status history (staff only).
     * @param  ?string  $customerMessage  Extra line for the customer's email, if any.
     *
     * @throws ValidationException when the transition is not allowed from the current status.
     */
    public function transition(Order $order, OrderStatus $to, ?User $user = null, ?string $note = null, bool $notifyCustomer = true, ?string $customerMessage = null): Order
    {
        DB::transaction(function () use ($order, $to, $user, $note): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "An order that is {$from->label()} cannot be changed to {$to->label()}.",
                ]);
            }

            if ($to === OrderStatus::Cancelled || $to === OrderStatus::Returned) {
                $this->putStockBack($locked, $user);
            }

            if ($to === OrderStatus::Cancelled) {
                $this->coupons->release($locked);
                $locked->cancelled_at = now();
                $locked->reservation_expires_at = null;
            }

            $locked->status = $to;
            $locked->save();

            $locked->statusHistory()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $user?->id,
                'note' => $note,
            ]);

            if ($user !== null) {
                $this->audit->log('order.status_changed', $locked, "Order {$locked->number}: {$from->label()} → {$to->label()}", array_filter(['note' => $note]));
            }

            $order->setRawAttributes($locked->getAttributes(), true);
        });

        if ($notifyCustomer) {
            $this->notifier->send($order, $to === OrderStatus::Cancelled ? 'cancelled' : 'status', $customerMessage);
        }

        return $order;
    }

    /**
     * Unpaid: release the reservation. Paid and deducted: return units to stock.
     */
    private function putStockBack(Order $order, ?User $user): void
    {
        if ($order->stock_deducted) {
            $this->inventory->restock($order, $user);
        } elseif ($order->status === OrderStatus::PendingPayment) {
            $this->inventory->release($order, $user);
        }
    }
}
