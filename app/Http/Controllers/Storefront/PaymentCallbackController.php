<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where Flutterwave sends the customer after the hosted payment page. The
 * query string is only used to find the payment: the result is verified
 * server-to-server before anything changes.
 */
class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'tx_ref' => ['required', 'string', 'max:100'],
            'transaction_id' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $payment = Payment::query()->where('reference', $validated['tx_ref'])->firstOrFail();
        $payment = $payments->handleReturn($payment, $validated['transaction_id'] ?? null, $validated['status'] ?? null);
        $order = $payment->order()->firstOrFail();

        [$level, $message] = match ($payment->status) {
            PaymentStatus::Successful => ['status', 'Payment received. Thank you, your order is confirmed.'],
            PaymentStatus::Cancelled => ['error', 'You cancelled the payment. Your items are still reserved for a little while, so you can try again.'],
            PaymentStatus::Failed => ['error', 'The payment did not go through'.($payment->failure_reason ? ": {$payment->failure_reason}" : '.').' You can try again.'],
            default => ['status', 'We are waiting for confirmation from the payment provider. Refresh this page in a minute to see the result.'],
        };

        $ownsOrder = $order->user_id !== null
            ? $request->user()?->id === $order->user_id
            : in_array($order->number, $request->session()->get(CheckoutController::SESSION_ORDERS, []), true);

        if (! $ownsOrder) {
            return redirect()->route('orders.lookup')->with($level, $message.' Use the link in your email or look up your order below.');
        }

        return redirect()->to($order->customerUrl())->with($level, $message);
    }
}
