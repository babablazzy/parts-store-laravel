<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * The single admin can do everything; customers can do nothing in the admin.
 */
class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_holds_every_permission(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue(Gate::forUser($admin)->allows($permission->value), $permission->value);
        }
    }

    public function test_customers_have_no_admin_permissions(): void
    {
        $customer = User::factory()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertFalse(Gate::forUser($customer)->allows($permission->value), $permission->value);
        }
    }

    public function test_a_deactivated_admin_loses_access(): void
    {
        $admin = User::factory()->admin()->inactive()->create();

        $this->assertFalse(Gate::forUser($admin)->allows(Permission::AccessAdmin->value));
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_admin_can_delete_products_and_customers_cannot(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('admin.products.destroy', $product))->assertForbidden();
        $this->assertModelExists($product);

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertModelMissing($product);
    }
}
