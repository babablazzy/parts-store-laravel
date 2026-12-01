<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderAccessLink;
use App\Services\Orders\InvoiceRenderer;
use App\Services\Orders\OrderActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orders placed without an account, opened through the secret link from the
 * confirmation email. A wrong token is a plain 404, so links cannot be guessed.
 */
class GuestOrderController extends Controller
{
    public function __construct(private OrderActions $actions) {}

    public function show(Order $order, string $token): View
    {
        $this->authorizeToken($order, $token);

        return view('orders.show', $this->actions->viewData($order) + ['token' => $token]);
    }

    public function invoice(Order $order, string $token, InvoiceRenderer $invoices): Response
    {
        $this->authorizeToken($order, $token);

        return $invoices->download($order);
    }

    public function pay(Order $order, string $token): RedirectResponse
    {
        $this->authorizeToken($order, $token);

        return $this->actions->retryPayment($order);
    }

    public function reorder(Request $request, Order $order, string $token): RedirectResponse
    {
        $this->authorizeToken($order, $token);
        $report = $this->actions->reorder($order, $request->user(), $request->session());

        return redirect()->route('cart.show')->with('toast', $this->reorderMessage($report));
    }

    public function lookup(): View
    {
        return view('orders.lookup');
    }

    /**
     * Email the order link to the address on the order. The answer is the same
     * whether or not the order exists, so the form cannot be used to probe orders.
     */
    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:40'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $order = Order::query()
            ->where('number', strtoupper(trim($validated['number'])))
            ->where('email', mb_strtolower(trim($validated['email'])))
            ->first();

        if ($order !== null) {
            Notification::route('mail', [$order->email => $order->customer_name])->notify(new OrderAccessLink($order));
        }

        return back()->with('status', 'If those details match an order, we have emailed a link to it. Check your inbox (and spam folder).');
    }

    /**
     * @param  array{added: int, skipped: array<int, string>}  $report
     */
    public static function reorderMessage(array $report): string
    {
        $message = $report['added'] > 0 ? "{$report['added']} ".str('item')->plural($report['added']).' added to your cart.' : 'Nothing could be added to your cart.';

        return $report['skipped'] ? $message.' Unavailable now: '.implode(', ', $report['skipped']).'.' : $message;
    }

    private function authorizeToken(Order $order, string $token): void
    {
        abort_unless($order->isGuest() && $order->matchesAccessToken($token), 404);
    }
}
