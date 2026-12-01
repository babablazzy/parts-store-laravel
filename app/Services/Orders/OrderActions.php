<?php

namespace App\Services\Orders;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Customer-side order actions shared by the account pages and the guest order link.
 */
class OrderActions
{
    public function __construct(private PaymentService $payments, private CartService $carts) {}

    /**
     * Data for the customer order page (no internal notes or gateway details).
     *
     * @return array<string, mixed>
     */
    public function viewData(Order $order): array
    {
        $order->load([
            'items',
            'shippingAddress',
            'billingAddress',
            'statusHistory',
            'shipments' => fn ($query) => $query->where('status', '!=', 'cancelled')->where('status', '!=', 'pending'),
            'shipments.trackingEvents',
            'notes' => fn ($query) => $query->where('is_customer_visible', true),
        ]);

        return ['order' => $order, 'trackPurchase' => $this->claimPurchaseEvent($order)];
    }

    /**
     * The analytics "purchase" event is emitted only on the first view of a
     * paid order, so refreshes and later visits never count it twice.
     */
    private function claimPurchaseEvent(Order $order): bool
    {
        if (! $order->payment_status->isPaid() || $order->analytics_purchase_sent_at !== null) {
            return false;
        }

        if (blank(config('services.analytics.ga4_id')) && blank(config('services.analytics.gtm_id'))) {
            return false;
        }

        return Order::query()->whereKey($order->id)->whereNull('analytics_purchase_sent_at')->update(['analytics_purchase_sent_at' => now()]) === 1;
    }

    public function retryPayment(Order $order): RedirectResponse
    {
        try {
            return redirect()->away($this->payments->start($order));
        } catch (PaymentGatewayException|ValidationException $exception) {
            $message = $exception instanceof ValidationException ? collect($exception->errors())->flatten()->first() : $exception->getMessage();

            return back()->with('error', $message);
        }
    }

    /**
     * Put the order's products back in the cart at today's prices.
     *
     * @return array{added: int, skipped: array<int, string>}
     */
    public function reorder(Order $order, ?User $user, Session $session): array
    {
        $order->loadMissing('items.product');
        $cart = $this->carts->current($user, $session, create: true);
        $report = ['added' => 0, 'skipped' => []];

        foreach ($order->items as $item) {
            if ($item->product === null) {
                $report['skipped'][] = $item->product_name;

                continue;
            }

            try {
                $this->carts->add($cart, $item->product, $item->quantity);
                $report['added']++;
            } catch (ValidationException) {
                $report['skipped'][] = $item->product_name;
            }
        }

        return $report;
    }
}
