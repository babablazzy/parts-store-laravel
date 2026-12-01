<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Data\GatewayRefund;
use App\Data\PaymentInitialization;
use App\Data\PaymentVerification;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Flutterwave Standard (v3) over the HTTP client. Customers pay on
 * Flutterwave's hosted page, so card details never reach this server.
 * Use FLWSECK_TEST-... keys for sandbox.
 */
class FlutterwaveGateway implements PaymentGateway
{
    /**
     * @param  array{public_key: ?string, secret_key: ?string, secret_hash: ?string, base_url: string, timeout: int, payment_options: string}  $config
     */
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'flutterwave';
    }

    public function initialize(Payment $payment, Order $order, string $redirectUrl): PaymentInitialization
    {
        $response = $this->send(fn (PendingRequest $http) => $http->post('/payments', [
            'tx_ref' => $payment->reference,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'redirect_url' => $redirectUrl,
            'payment_options' => $this->config['payment_options'],
            'customer' => [
                'email' => $order->email,
                'name' => $order->customer_name,
                'phonenumber' => $order->phone,
            ],
            'customizations' => [
                'title' => config('store.name'),
                'description' => "Payment for order {$order->number}",
            ],
            'meta' => ['order_number' => $order->number],
        ]));

        $link = $response->json('data.link');

        if ($response->json('status') !== 'success' || ! is_string($link) || ! str_starts_with($link, 'https://')) {
            Log::warning('Flutterwave payment initialisation failed.', ['reference' => $payment->reference, 'message' => $response->json('message')]);

            throw new PaymentGatewayException('We could not start the payment. Please try again in a moment.');
        }

        return new PaymentInitialization($link);
    }

    public function verifyTransaction(string $transactionId): PaymentVerification
    {
        if (! ctype_digit($transactionId)) {
            throw new PaymentGatewayException('Invalid transaction reference.');
        }

        return $this->toVerification($this->send(fn (PendingRequest $http) => $http->get("/transactions/{$transactionId}/verify")));
    }

    public function verifyReference(string $reference): PaymentVerification
    {
        return $this->toVerification($this->send(fn (PendingRequest $http) => $http->get('/transactions/verify_by_reference', ['tx_ref' => $reference])), $reference);
    }

    /**
     * Flutterwave sends the secret hash configured on the dashboard in the "verif-hash" header.
     */
    public function hasValidWebhookSignature(Request $request): bool
    {
        $expected = (string) $this->config['secret_hash'];
        $given = (string) $request->header('verif-hash');

        return $expected !== '' && $given !== '' && hash_equals($expected, $given);
    }

    public function refund(Payment $payment, string $amount): GatewayRefund
    {
        if ($payment->gateway_transaction_id === null) {
            throw new PaymentGatewayException('This payment has no Flutterwave transaction to refund.');
        }

        $response = $this->send(fn (PendingRequest $http) => $http->post("/transactions/{$payment->gateway_transaction_id}/refund", ['amount' => $amount]));

        if ($response->json('status') !== 'success') {
            throw new PaymentGatewayException('Flutterwave declined the refund: '.($response->json('message') ?: 'unknown reason').'.');
        }

        return new GatewayRefund(
            status: (string) ($response->json('data.status') ?: 'pending'),
            refundId: $response->json('data.id') !== null ? (string) $response->json('data.id') : null,
            message: $response->json('message'),
        );
    }

    private function toVerification(Response $response, ?string $expectedReference = null): PaymentVerification
    {
        $data = $response->json('data');

        if ($response->json('status') !== 'success' || ! is_array($data)) {
            return new PaymentVerification(
                status: $response->status() === 404 || $response->status() === 400 ? PaymentStatus::Pending : PaymentStatus::Processing,
                reference: $expectedReference,
                failureReason: $response->json('message'),
            );
        }

        $status = match (strtolower((string) ($data['status'] ?? ''))) {
            'successful' => PaymentStatus::Successful,
            'failed' => PaymentStatus::Failed,
            'cancelled' => PaymentStatus::Cancelled,
            default => PaymentStatus::Processing,
        };

        return new PaymentVerification(
            status: $status,
            reference: isset($data['tx_ref']) ? (string) $data['tx_ref'] : null,
            transactionId: isset($data['id']) ? (string) $data['id'] : null,
            amount: isset($data['amount']) ? number_format((float) $data['amount'], 2, '.', '') : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            paymentType: isset($data['payment_type']) ? (string) $data['payment_type'] : null,
            failureReason: $status === PaymentStatus::Successful ? null : (string) ($data['processor_response'] ?? $response->json('message') ?? 'Payment was not completed.'),
            raw: Arr::only($data, ['id', 'tx_ref', 'flw_ref', 'amount', 'charged_amount', 'app_fee', 'currency', 'status', 'payment_type', 'processor_response', 'created_at']),
        );
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws PaymentGatewayException
     */
    private function send(callable $call): Response
    {
        if (blank($this->config['secret_key'])) {
            throw new PaymentGatewayException('Online payment is not set up yet. Please contact us to complete your order.');
        }

        try {
            return $call(
                Http::baseUrl(rtrim($this->config['base_url'], '/'))
                    ->withToken((string) $this->config['secret_key'])
                    ->acceptJson()
                    ->asJson()
                    ->timeout($this->config['timeout'])
                    ->retry(2, 300, fn (\Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
            );
        } catch (ConnectionException $exception) {
            Log::warning('Flutterwave could not be reached.', ['message' => $exception->getMessage()]);

            throw new PaymentGatewayException('The payment service could not be reached. Please try again in a moment.');
        }
    }
}
