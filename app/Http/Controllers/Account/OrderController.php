<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\GuestOrderController;
use App\Models\Order;
use App\Services\Orders\InvoiceRenderer;
use App\Services\Orders\OrderActions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private OrderActions $actions) {}

    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user()->orders()->withCount('items')->latest('placed_at')->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOwner($request, $order);

        return view('orders.show', $this->actions->viewData($order) + ['token' => null]);
    }

    public function invoice(Request $request, Order $order, InvoiceRenderer $invoices): Response
    {
        $this->authorizeOwner($request, $order);

        return $invoices->download($order);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        return $this->actions->retryPayment($order);
    }

    public function reorder(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);
        $report = $this->actions->reorder($order, $request->user(), $request->session());

        return redirect()->route('cart.show')->with('toast', GuestOrderController::reorderMessage($report));
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
