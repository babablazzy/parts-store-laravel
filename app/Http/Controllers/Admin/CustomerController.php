<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Customers: find customers, see their orders and addresses, and
 * deactivate or reactivate accounts. The admin account is not listed here.
 */
class CustomerController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $search = trim($filters['q'] ?? '');

        return view('admin.customers.index', [
            'customers' => User::query()
                ->whereNull('role')
                ->withCount('orders')
                ->withSum(['orders as paid_total' => fn (Builder $query) => $query->whereIn('payment_status', [PaymentStatus::Successful, PaymentStatus::PartiallyRefunded])], DB::raw('grand_total * exchange_rate'))
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
                })
                ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
                ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $query) => $query->where('is_active', false))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'filters' => $filters + ['q' => $search],
            'total' => User::query()->whereNull('role')->count(),
        ]);
    }

    public function show(User $customer): View
    {
        abort_if($customer->isAdmin(), 404);

        $customer->load(['addresses'])->loadCount(['orders', 'wishlists']);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest('placed_at')->limit(20)->get(),
            'conversations' => $customer->conversations()->latest('last_message_at')->limit(5)->get(),
        ]);
    }

    public function updateStatus(Request $request, User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin(), 404);
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        $customer->forceFill(['is_active' => (bool) $active])->save();

        // Sign a deactivated customer out everywhere (the "active" middleware also blocks them on their next request).
        if (! $active && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $customer->id)->delete();
        }

        $this->audit->log($active ? 'customer.reactivated' : 'customer.deactivated', $customer, ($active ? 'Reactivated' : 'Deactivated')." customer {$customer->email}.");

        return back()->with('toast', $active ? 'Account reactivated.' : 'Account deactivated and signed out.');
    }

    public function sendPasswordReset(User $customer): RedirectResponse
    {
        abort_if($customer->isAdmin() || ! $customer->is_active, 404);

        $status = Password::sendResetLink(['email' => $customer->email]);
        $this->audit->log('customer.password_reset_sent', $customer, "Sent a password reset link to {$customer->email}.");

        return back()->with('toast', $status === Password::RESET_LINK_SENT ? 'Password reset link sent.' : 'A reset link was sent recently. Try again in a minute.');
    }
}
