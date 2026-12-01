<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Address;
use App\Models\Order;
use App\Services\Cart\CartService;
use App\Services\Checkout\CheckoutPricing;
use App\Services\Orders\OrderPlacementService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Multi-step checkout for guests and customers. The page asks the server for
 * every amount; placing the order prices the cart again from scratch.
 */
class CheckoutController extends Controller
{
    /**
     * Session key listing order numbers this visitor placed, so a guest can be
     * sent back to their order after paying without exposing it to others.
     */
    public const string SESSION_ORDERS = 'placed_orders';

    public function __construct(
        private CartService $carts,
        private CheckoutPricing $pricing,
        private OrderPlacementService $placement,
        private PaymentService $payments,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cart = $this->carts->current($user, $request->session());

        if ($cart === null || $cart->items()->doesntExist()) {
            return redirect()->route('cart.show')->with('toast', 'Your cart is empty. Add some parts before checking out.')->with('toast_type', 'warning');
        }

        $pricing = $this->pricing->price($cart, [], $user);

        if ($pricing['has_blocking_issues']) {
            return redirect()->route('cart.show')->with('toast', 'Some items in your cart need your attention before you can check out.')->with('toast_type', 'warning');
        }

        $user?->loadMissing('addresses');

        return view('storefront.checkout.show', [
            'summary' => $this->pricing->toJson($pricing),
            'checkoutKey' => old('checkout_key', (string) Str::uuid()),
            'savedAddresses' => $user?->addresses->map(fn (Address $address): array => $address->only([
                'id', 'label', 'recipient_name', 'phone', 'country_code', 'state', 'city', 'postal_code', 'street_address', 'address_line_2', 'is_default_shipping',
            ]))->values()->all() ?? [],
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'country_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],
            'state' => ['nullable', 'string', 'max:100'],
            'shipping_method_id' => ['nullable', 'integer'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'max:255'],
        ]);

        $cart = $this->carts->current($request->user(), $request->session());

        abort_if($cart === null, 409, 'Your cart is empty.');

        return response()->json(['summary' => $this->pricing->toJson($this->pricing->price($cart, $validated, $request->user()))]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $existing = Order::query()->where('checkout_key', $request->validated('checkout_key'))->first();

        if ($existing !== null) {
            abort_unless(in_array($existing->number, $request->session()->get(self::SESSION_ORDERS, []), true), 409, 'This checkout was already completed.');
            $order = $existing;
        } else {
            $cart = $this->carts->current($request->user(), $request->session());

            if ($cart === null) {
                return redirect()->route('cart.show')->with('toast', 'Your cart is empty.')->with('toast_type', 'warning');
            }

            $order = $this->placement->place($cart, $request->validated(), $request->user());
            $request->session()->push(self::SESSION_ORDERS, $order->number);
        }

        if (! $order->canBePaid()) {
            return redirect()->to($order->customerUrl());
        }

        try {
            return redirect()->away($this->payments->start($order));
        } catch (PaymentGatewayException $exception) {
            return redirect()->to($order->customerUrl())->with('error', "Your order is saved and your items are reserved, but the payment could not start. {$exception->getMessage()}");
        }
    }
}
