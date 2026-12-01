<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Flutterwave webhook. Rejected unless the secret hash header matches; each
 * event is stored once and the transaction is re-verified before use.
 */
class FlutterwaveWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, PaymentService $payments): Response
    {
        if (! $gateway->hasValidWebhookSignature($request)) {
            Log::notice('Rejected a payment webhook with an invalid signature.', ['ip' => $request->ip()]);

            return response('Invalid signature', 401);
        }

        try {
            $payments->handleWebhook((array) $request->json()->all());
        } catch (PaymentGatewayException) {
            // Flutterwave retries failed deliveries, so ask it to try again later.
            return response('Verification unavailable', 503);
        }

        return response('OK', 200);
    }
}
