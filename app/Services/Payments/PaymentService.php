<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Data\PaymentVerification;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Inventory\InventoryReservationService;
use App\Services\Orders\OrderNotifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Starts payments and applies verified results. Results only ever come from
 * the gateway's server-to-server verification, never from the browser, and
 * applying the same successful result twice (callback + webhook) is a no-op.
 */
class PaymentService
{
    public function __construct(
        private PaymentGateway $gateway,
        private InventoryReservationService $inventory,
        private OrderNotifier $notifier,
        private AuditLogger $audit,
    ) {}

    /**
     * Create a payment attempt and return the hosted checkout URL.
     *
     * @throws PaymentGatewayException|ValidationException
     */
    public function start(Order $order): string
    {
        if (! $order->canBePaid()) {
            throw ValidationException::withMessages(['payment' => 'This order can no longer be paid for.']);
        }

        $payment = $order->payments()->create([
            'gateway' => $this->gateway->name(),
            'reference' => $order->number.'-'.Str::upper(Str::random(8)),
            'amount' => $order->grand_total,
            'currency' => $order->currency,
            'status' => PaymentStatus::Pending,
        ]);

        try {
            $checkout = $this->gateway->initialize($payment, $order, route('payments.flutterwave.callback'));
        } catch (PaymentGatewayException $exception) {
            $payment->forceFill(['status' => PaymentStatus::Failed, 'failure_reason' => $exception->getMessage()])->save();

            throw $exception;
        }

        $payment->forceFill(['checkout_url' => $checkout->checkoutUrl, 'status' => PaymentStatus::Processing])->save();
        $order->forceFill(['payment_status' => PaymentStatus::Processing])->save();

        return $checkout->checkoutUrl;
    }

    /**
     * The customer came back from the hosted page. The query string only tells
     * us which payment to check; the outcome comes from verification.
     */
    public function handleReturn(Payment $payment, ?string $transactionId, ?string $status): Payment
    {
        if ($payment->status->isPaid()) {
            return $payment;
        }

        if ($status === 'cancelled' && blank($transactionId)) {
            return $this->apply($payment, new PaymentVerification(PaymentStatus::Cancelled, $payment->reference, failureReason: 'You cancelled the payment.'));
        }

        try {
            $verification = filled($transactionId) && ctype_digit((string) $transactionId)
                ? $this->gateway->verifyTransaction((string) $transactionId)
                : $this->gateway->verifyReference($payment->reference);
        } catch (PaymentGatewayException $exception) {
            Log::warning('Payment verification failed on return.', ['reference' => $payment->reference, 'message' => $exception->getMessage()]);

            return $payment;
        }

        return $this->apply($payment, $verification);
    }

    /**
     * Record a webhook once, then re-verify the transaction with the gateway before acting on it.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): void
    {
        $reference = (string) data_get($payload, 'data.tx_ref', data_get($payload, 'txRef', ''));
        $transactionId = (string) data_get($payload, 'data.id', data_get($payload, 'id', ''));
        $eventType = (string) data_get($payload, 'event', data_get($payload, 'event.type', 'unknown'));
        $eventKey = hash('sha256', $eventType.'|'.$transactionId.'|'.$reference.'|'.data_get($payload, 'data.status', data_get($payload, 'status', '')));

        try {
            $event = PaymentWebhookEvent::create([
                'gateway' => $this->gateway->name(),
                'event_key' => $eventKey,
                'event_type' => mb_substr($eventType, 0, 100),
                'reference' => mb_substr($reference, 0, 100) ?: null,
                'payload' => ['data' => array_intersect_key((array) data_get($payload, 'data', []), array_flip(['id', 'tx_ref', 'flw_ref', 'amount', 'currency', 'status', 'payment_type']))],
            ]);
        } catch (UniqueConstraintViolationException) {
            return;
        }

        $payment = $reference !== '' ? Payment::query()->where('reference', $reference)->first() : null;

        if ($payment !== null) {
            try {
                $verification = $transactionId !== '' && ctype_digit($transactionId)
                    ? $this->gateway->verifyTransaction($transactionId)
                    : $this->gateway->verifyReference($reference);

                $this->apply($payment, $verification);
            } catch (PaymentGatewayException $exception) {
                $event->delete();

                throw $exception;
            }
        }

        $event->forceFill(['processed_at' => now()])->save();
    }

    /**
     * Ask the gateway about a payment we have not heard back on (used before releasing stock).
     */
    public function reconcile(Payment $payment): Payment
    {
        try {
            return $this->apply($payment, $this->gateway->verifyReference($payment->reference));
        } catch (PaymentGatewayException) {
            return $payment;
        }
    }

    /**
     * Apply a verified result. Idempotent: rows are locked and a payment that is already paid is never processed again.
     */
    public function apply(Payment $payment, PaymentVerification $verification): Payment
    {
        $event = null;

        DB::transaction(function () use ($payment, $verification, &$event): void {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($locked->order_id);

            if ($locked->status->isPaid() || $locked->status === PaymentStatus::Failed && $verification->status !== PaymentStatus::Successful) {
                $payment->setRawAttributes($locked->getAttributes(), true);

                return;
            }

            $status = $verification->status;
            $failure = $verification->failureReason;

            if ($status === PaymentStatus::Successful && ($problem = $this->mismatch($locked, $verification)) !== null) {
                $status = PaymentStatus::Failed;
                $failure = $problem;
                Log::warning('Payment verification mismatch.', ['reference' => $locked->reference, 'problem' => $problem]);
            }

            $locked->forceFill([
                'status' => $status,
                'gateway_transaction_id' => $verification->transactionId ?? $locked->gateway_transaction_id,
                'payment_type' => $verification->paymentType ?? $locked->payment_type,
                'failure_reason' => $status === PaymentStatus::Successful ? null : ($failure ? mb_substr($failure, 0, 255) : null),
                'gateway_response' => $verification->raw ?: $locked->gateway_response,
                'verified_at' => now(),
                'paid_at' => $status === PaymentStatus::Successful ? now() : null,
            ])->save();

            $event = match ($status) {
                PaymentStatus::Successful => $this->markOrderPaid($order, $locked),
                PaymentStatus::Failed, PaymentStatus::Cancelled => $this->markOrderUnpaid($order, $status, $failure),
                default => null,
            };

            $payment->setRawAttributes($locked->getAttributes(), true);
        });

        if ($event !== null) {
            $order = $payment->order()->first();
            $this->notifier->send($order, $event, $event === 'payment_failed' ? $payment->failure_reason : null);
        }

        return $payment;
    }

    /**
     * Refund some or all of a paid order, through the gateway or recorded as paid back manually.
     *
     * @throws ValidationException|PaymentGatewayException
     */
    public function refund(Order $order, string $amount, string $method, ?string $reason, User $user): PaymentRefund
    {
        $refund = DB::transaction(function () use ($order, $amount, $method, $reason, $user): PaymentRefund {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $order->payments()->whereIn('status', [PaymentStatus::Successful, PaymentStatus::PartiallyRefunded])->lockForUpdate()->first();

            if ($payment === null) {
                throw ValidationException::withMessages(['amount' => 'This order has no successful payment to refund.']);
            }

            $refundable = bcsub((string) $payment->amount, $payment->refundedAmount(), 2);

            if (bccomp($amount, '0', 2) <= 0 || bccomp($amount, $refundable, 2) > 0) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount between 0.01 and '.$order->money($refundable).'.']);
            }

            $result = $method === 'gateway' ? $this->gateway->refund($payment, $amount) : null;

            $refund = $payment->refunds()->create([
                'amount' => $amount,
                'method' => $method,
                'status' => $result ? mb_substr($result->status, 0, 30) : 'completed',
                'gateway_refund_id' => $result?->refundId,
                'reason' => $reason,
                'user_id' => $user->id,
            ]);

            $refunded = bcadd($payment->refundedAmount(), '0', 2);
            $fully = bccomp($refunded, (string) $payment->amount, 2) >= 0;
            $paymentStatus = $fully ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;

            $payment->forceFill(['status' => $paymentStatus])->save();
            $order->forceFill(['payment_status' => $paymentStatus, 'refunded_total' => $refunded])->save();

            $this->audit->log('order.refunded', $order, "Refunded {$order->money($amount)} on order {$order->number} ({$method}).", array_filter(['reason' => $reason]));

            return $refund;
        });

        $this->notifier->send($order->refresh(), 'refunded', $order->money($amount));

        return $refund;
    }

    private function mismatch(Payment $payment, PaymentVerification $verification): ?string
    {
        return match (true) {
            $verification->reference !== $payment->reference => 'The payment reference did not match.',
            $verification->currency !== strtoupper($payment->currency) => 'The payment currency did not match.',
            $verification->amount === null || bccomp($verification->amount, (string) $payment->amount, 2) < 0 => 'The amount paid was less than the order total.',
            default => null,
        };
    }

    private function markOrderPaid(Order $order, Payment $payment): ?string
    {
        if ($order->payment_status->isPaid()) {
            Log::warning('A second successful payment arrived for an order that was already paid.', ['order' => $order->number, 'reference' => $payment->reference]);
            $order->notes()->create(['body' => "A second payment ({$payment->reference}) succeeded for this already-paid order. Refund it.", 'is_customer_visible' => false]);

            return null;
        }

        $order->forceFill([
            'payment_status' => PaymentStatus::Successful,
            'paid_at' => now(),
            'invoice_number' => $order->invoice_number ?? 'INV-'.$order->number,
            'reservation_expires_at' => null,
        ])->save();

        if ($order->status === OrderStatus::PendingPayment) {
            $this->inventory->deduct($order);
            $this->recordStatus($order, OrderStatus::Confirmed, 'Payment confirmed by '.ucfirst($payment->gateway).'.');

            return 'paid';
        }

        // Paid after the reservation expired and the order was cancelled: revive it if stock allows.
        try {
            $this->inventory->deduct($order, wasReserved: false);
            $this->recordStatus($order, OrderStatus::Confirmed, 'Payment arrived after the reservation expired; stock was still available, so the order was reinstated.');

            return 'paid';
        } catch (ValidationException) {
            $order->notes()->create(['body' => 'Payment arrived after the order was cancelled and the stock is no longer available. Refund the customer or arrange a backorder.', 'is_customer_visible' => false]);
            $this->audit->log('order.late_payment', $order, "Late payment on cancelled order {$order->number} needs a refund.");

            return null;
        }
    }

    private function markOrderUnpaid(Order $order, PaymentStatus $status, ?string $reason): ?string
    {
        if ($order->payment_status->isPaid()) {
            return null;
        }

        $order->forceFill(['payment_status' => $status])->save();

        return $status === PaymentStatus::Failed ? 'payment_failed' : null;
    }

    private function recordStatus(Order $order, OrderStatus $to, string $note): void
    {
        $from = $order->status;
        $order->forceFill(['status' => $to, 'cancelled_at' => null])->save();
        $order->statusHistory()->create(['from_status' => $from, 'to_status' => $to, 'note' => $note]);
    }
}
