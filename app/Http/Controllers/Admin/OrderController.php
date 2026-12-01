<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Exceptions\ShippingProviderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShippingRateQuote;
use App\Services\AuditLogger;
use App\Services\Orders\InvoiceRenderer;
use App\Services\Orders\OrderStatusService;
use App\Services\Payments\PaymentService;
use App\Services\Shipping\CarrierRegistry;
use App\Services\Shipping\Gig\GigLogisticsCarrier;
use App\Services\Shipping\ShipmentRequestBuilder;
use App\Services\Shipping\ShipmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private OrderStatusService $statuses, private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $search = trim($filters['q'] ?? '');

        $orders = Order::query()
            ->withCount('items')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('number', 'like', $like)->orWhere('email', 'like', $like)->orWhere('customer_name', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn (Builder $query, string $status) => $query->where('payment_status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('placed_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('placed_at', '<=', $to))
            ->latest('placed_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters + ['q' => $search],
            'counts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order, ShipmentService $shipments, ShipmentRequestBuilder $builder, CarrierRegistry $carriers, GigLogisticsCarrier $gig): View
    {
        $order->load([
            'shipments.trackingEvents',
            'shipments.creator:id,name',
            'items.product:id,slug,weight,length,width,height,is_fragile,handling_notes,package_quantity,ships_internationally',
            'shippingAddress',
            'billingAddress',
            'user:id,name,email',
            'payments.refunds.user:id,name',
            'statusHistory.user:id,name',
            'notes.user:id,name',
        ]);

        $paid = $order->payments->first(fn ($payment) => in_array($payment->status, [PaymentStatus::Successful, PaymentStatus::PartiallyRefunded], true));

        $gigStations = [];
        $gigError = null;

        if ($gig->isConfigured()) {
            try {
                $gigStations = $gig->localStations();
            } catch (ShippingProviderException $exception) {
                $gigError = $exception->getMessage();
            }
        }

        return view('admin.orders.show', [
            'order' => $order,
            'refundable' => $paid ? bcsub((string) $paid->amount, $paid->refundedAmount(), 2) : '0.00',
            'shipBlocker' => $shipments->ineligibilityReason($order),
            'suggestedPackage' => $builder->suggestedPackage($order),
            'carriers' => collect($carriers->all())->map(fn ($carrier) => ['name' => $carrier->name(), 'configured' => $carrier->isConfigured(), 'live' => $carrier->supportsLiveQuotes()])->all(),
            'quotes' => ShippingRateQuote::query()->where('order_id', $order->id)->where('expires_at', '>', now())->latest('id')->limit(10)->get(),
            'gigStations' => $gigStations,
            'gigError' => $gigError,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'customer_message' => ['nullable', 'string', 'max:500'],
            'notify_customer' => ['boolean'],
        ]);
        $to = OrderStatus::from($validated['status']);

        if ($to === OrderStatus::Confirmed && ! $order->payment_status->isPaid()) {
            return back()->withErrors(['status' => 'An order is confirmed automatically when its payment is verified. Unpaid orders cannot be confirmed by hand.']);
        }

        if ($to === OrderStatus::Cancelled) {
            Gate::authorize('manage-orders');
        }

        $this->statuses->transition($order, $to, $request->user(), $validated['note'] ?? null, $request->boolean('notify_customer', true), $validated['customer_message'] ?? null);

        return back()->with('toast', "Order {$order->number} is now {$to->label()}.");
    }

    public function storeNote(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'is_customer_visible' => ['boolean'],
        ]);

        $order->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_customer_visible' => $request->boolean('is_customer_visible'),
        ]);
        $this->audit->log('order.note_added', $order, "Note added to order {$order->number}".($request->boolean('is_customer_visible') ? ' (visible to customer)' : ' (internal)'));

        return back()->with('toast', 'Note added.');
    }

    public function refund(Request $request, Order $order, PaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'min:0.01'],
            'method' => ['required', Rule::in(['gateway', 'manual'])],
            'reason' => ['required', 'string', 'max:500'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm the refund.']);

        try {
            $payments->refund($order, bcadd((string) $validated['amount'], '0', 2), $validated['method'], $validated['reason'], $request->user());
        } catch (PaymentGatewayException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return back()->with('toast', 'Refund recorded.');
    }

    public function invoice(Order $order, InvoiceRenderer $invoices): Response
    {
        return $invoices->download($order);
    }
}
