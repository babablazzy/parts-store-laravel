<?php

namespace App\Contracts;

use App\Data\GatewayRefund;
use App\Data\PaymentInitialization;
use App\Data\PaymentVerification;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * A hosted payment provider. Checkout only talks to this interface, so the
 * gateway (Flutterwave today) can be swapped without touching orders.
 */
interface PaymentGateway
{
    public function name(): string;

    /**
     * Create a hosted checkout session for the payment and return where to send the customer.
     *
     * @throws PaymentGatewayException
     */
    public function initialize(Payment $payment, Order $order, string $redirectUrl): PaymentInitialization;

    /**
     * Verify server-to-server by the gateway's transaction id.
     *
     * @throws PaymentGatewayException
     */
    public function verifyTransaction(string $transactionId): PaymentVerification;

    /**
     * Verify server-to-server by our own payment reference (used when no transaction id is known).
     *
     * @throws PaymentGatewayException
     */
    public function verifyReference(string $reference): PaymentVerification;

    public function hasValidWebhookSignature(Request $request): bool;

    /**
     * @throws PaymentGatewayException
     */
    public function refund(Payment $payment, string $amount): GatewayRefund;
}
