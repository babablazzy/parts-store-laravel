<?php

namespace Tests\Feature\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function address(array $overrides = []): array
    {
        return [
            'label' => 'Home', 'recipient_name' => 'Ada Obi', 'phone' => '+234 801 234 5678', 'country_code' => 'NG',
            'state' => 'Lagos', 'city' => 'Ikeja', 'postal_code' => '100001', 'street_address' => '12 Allen Avenue',
            'type' => 'residential', ...$overrides,
        ];
    }

    public function test_the_first_address_becomes_both_defaults(): void
    {
        $this->actingAs($this->user)->post(route('account.addresses.store'), $this->address())->assertRedirect(route('account.addresses.index'));

        $address = $this->user->addresses()->sole();
        $this->assertTrue($address->is_default_shipping);
        $this->assertTrue($address->is_default_billing);
    }

    public function test_only_one_default_of_each_kind(): void
    {
        $first = Address::factory()->for($this->user)->create();
        $first->forceFill(['is_default_shipping' => true, 'is_default_billing' => true])->save();

        $this->actingAs($this->user)->post(route('account.addresses.store'), $this->address(['label' => 'Office', 'is_default_shipping' => 1]));

        $second = $this->user->addresses()->where('label', 'Office')->sole();
        $this->assertTrue($second->is_default_shipping);
        $this->assertFalse($second->is_default_billing);
        $this->assertFalse($first->fresh()->is_default_shipping);
        $this->assertTrue($first->fresh()->is_default_billing);

        $this->actingAs($this->user)->patch(route('account.addresses.default', $second), ['kind' => 'billing']);
        $this->assertSame(1, $this->user->addresses()->where('is_default_billing', true)->count());
        $this->assertTrue($second->fresh()->is_default_billing);
    }

    public function test_addresses_can_be_updated(): void
    {
        $address = Address::factory()->for($this->user)->create();

        $this->actingAs($this->user)->put(route('account.addresses.update', $address), $this->address(['city' => 'Lekki']))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame('Lekki', $address->fresh()->city);
    }

    public function test_deleting_a_default_address_reassigns_the_default(): void
    {
        $remaining = Address::factory()->for($this->user)->create(['label' => 'Office']);
        $default = Address::factory()->for($this->user)->create();
        $default->forceFill(['is_default_shipping' => true, 'is_default_billing' => true])->save();

        $this->actingAs($this->user)->delete(route('account.addresses.destroy', $default))->assertRedirect();

        $this->assertModelMissing($default);
        $this->assertTrue($remaining->fresh()->is_default_shipping);
        $this->assertTrue($remaining->fresh()->is_default_billing);
    }

    public function test_international_addresses_use_country_aware_validation(): void
    {
        $this->actingAs($this->user)
            ->post(route('account.addresses.store'), $this->address(['country_code' => 'US', 'state' => 'California', 'city' => 'San Jose', 'postal_code' => '']))
            ->assertSessionHasErrors(['postal_code' => 'A postal code is required for addresses in this country.']);

        $this->actingAs($this->user)
            ->post(route('account.addresses.store'), $this->address(['country_code' => 'US', 'state' => 'California', 'postal_code' => 'ABCDE']))
            ->assertSessionHasErrors(['postal_code' => 'Enter a valid postal code for United States.']);

        $this->actingAs($this->user)
            ->post(route('account.addresses.store'), $this->address(['country_code' => 'GB', 'state' => 'Greater London', 'city' => 'London', 'postal_code' => 'sw1a 1aa']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->post(route('account.addresses.store'), $this->address(['country_code' => 'GH', 'state' => 'Greater Accra', 'city' => 'Accra', 'postal_code' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['GB', 'GH'], $this->user->addresses()->pluck('country_code')->sort()->values()->all());
        $this->assertSame('SW1A 1AA', $this->user->addresses()->where('country_code', 'GB')->value('postal_code'));
    }

    public function test_unknown_countries_are_rejected(): void
    {
        $this->actingAs($this->user)->post(route('account.addresses.store'), $this->address(['country_code' => 'XX']))
            ->assertSessionHasErrors(['country_code' => 'Choose a country from the list.']);
    }

    public function test_customers_cannot_manage_another_customers_addresses(): void
    {
        $other = Address::factory()->create(['city' => 'Abuja']);

        $this->actingAs($this->user)->get(route('account.addresses.edit', $other))->assertForbidden();
        $this->actingAs($this->user)->put(route('account.addresses.update', $other), $this->address())->assertForbidden();
        $this->actingAs($this->user)->patch(route('account.addresses.default', $other), ['kind' => 'shipping'])->assertForbidden();
        $this->actingAs($this->user)->delete(route('account.addresses.destroy', $other))->assertForbidden();

        $this->assertSame('Abuja', $other->fresh()->city);
        $this->actingAs($this->user)->get(route('account.addresses.index'))->assertDontSee('Abuja');
    }
}
