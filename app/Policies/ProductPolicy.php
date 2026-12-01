<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Storefront visitors, signed in or not, may only view published products.
     */
    public function view(?User $user, Product $product): bool
    {
        return $product->isPublished();
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::AccessAdmin);
    }

    public function viewInAdmin(User $user, Product $product): bool
    {
        return $user->hasPermission(Permission::AccessAdmin);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageProducts);
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasPermission(Permission::ManageProducts);
    }

    public function publish(User $user, Product $product): bool
    {
        return $user->hasPermission(Permission::PublishProducts);
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasPermission(Permission::DeleteProducts);
    }

    public function adjustInventory(User $user, Product $product): bool
    {
        return $user->hasPermission(Permission::ManageInventory);
    }
}
