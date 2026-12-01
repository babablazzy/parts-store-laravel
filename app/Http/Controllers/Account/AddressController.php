<?php

namespace App\Http\Controllers\Account;

use App\Enums\AddressType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Models\Address;
use App\Services\Account\AddressBookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(private AddressBookService $addresses) {}

    public function index(Request $request): View
    {
        return view('account.addresses.index', ['addresses' => $request->user()->addresses()->get()]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->addresses()->count() >= AddressBookService::MAX_ADDRESSES) {
            return redirect()->route('account.addresses.index')->withErrors(['address' => 'You can save up to '.AddressBookService::MAX_ADDRESSES.' addresses.']);
        }

        return view('account.addresses.form', [
            'address' => new Address([
                'country_code' => config('countries.default'),
                'type' => AddressType::Residential,
                'recipient_name' => $request->user()->name,
                'phone' => $request->user()->phone,
            ]),
            'isFirst' => ! $request->user()->addresses()->exists(),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        if ($request->user()->addresses()->count() >= AddressBookService::MAX_ADDRESSES) {
            return redirect()->route('account.addresses.index')->withErrors(['address' => 'You can save up to '.AddressBookService::MAX_ADDRESSES.' addresses.']);
        }

        $this->addresses->create($request->user(), $request->addressData(), $request->boolean('is_default_shipping'), $request->boolean('is_default_billing'));

        return redirect()->route('account.addresses.index')->with('toast', 'Address saved.');
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('account.addresses.form', ['address' => $address, 'isFirst' => false]);
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        $this->addresses->update($address, $request->addressData(), $request->boolean('is_default_shipping'), $request->boolean('is_default_billing'));

        return redirect()->route('account.addresses.index')->with('toast', 'Address updated.');
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        $kind = $request->validate(['kind' => ['required', Rule::in(['shipping', 'billing'])]])['kind'];
        $this->addresses->makeDefault($address, $kind);

        return back()->with('toast', "Default {$kind} address updated.");
    }

    public function destroy(Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        $this->addresses->delete($address);

        return redirect()->route('account.addresses.index')->with('toast', 'Address deleted.');
    }
}
