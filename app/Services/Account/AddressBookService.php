<?php

namespace App\Services\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each customer's address book consistent: at most one default
 * shipping and one default billing address, reassigned when a default is deleted.
 */
class AddressBookService
{
    public const int MAX_ADDRESSES = 20;

    /**
     * @param  array<string, mixed>  $data  Validated address fields.
     */
    public function create(User $user, array $data, bool $defaultShipping, bool $defaultBilling): Address
    {
        return DB::transaction(function () use ($user, $data, $defaultShipping, $defaultBilling): Address {
            $isFirst = ! $user->addresses()->exists();
            $address = $user->addresses()->create($data);

            $this->applyDefaults($address, $defaultShipping || $isFirst, $defaultBilling || $isFirst);

            return $address->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated address fields.
     */
    public function update(Address $address, array $data, bool $defaultShipping, bool $defaultBilling): Address
    {
        return DB::transaction(function () use ($address, $data, $defaultShipping, $defaultBilling): Address {
            $address->update($data);
            $this->applyDefaults($address, $defaultShipping, $defaultBilling);

            return $address->refresh();
        });
    }

    public function makeDefault(Address $address, string $kind): void
    {
        DB::transaction(fn () => $this->applyDefaults($address, $kind === 'shipping', $kind === 'billing'));
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $wasShipping = $address->is_default_shipping;
            $wasBilling = $address->is_default_billing;
            $user = $address->user;

            $address->delete();

            $replacement = $user->addresses()->reorder()->latest('updated_at')->latest('id')->first();

            if ($replacement) {
                $this->applyDefaults($replacement, $wasShipping, $wasBilling);
            }
        });
    }

    /**
     * Turn on the requested defaults for this address and off for the customer's others.
     * A default is never switched off here; choosing another address moves it.
     */
    private function applyDefaults(Address $address, bool $shipping, bool $billing): void
    {
        foreach (['is_default_shipping' => $shipping, 'is_default_billing' => $billing] as $column => $enabled) {
            if (! $enabled) {
                continue;
            }

            Address::query()->where('user_id', $address->user_id)->whereKeyNot($address->id)->update([$column => false]);
            $address->forceFill([$column => true])->save();
        }
    }
}
