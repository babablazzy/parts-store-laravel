<?php

namespace App\Enums;

/**
 * The store has exactly one administrator, the Super Admin, who can do
 * everything in the admin area. A user with no role is a customer.
 */
enum AdminRole: string
{
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return 'Super Admin';
    }

    /**
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        return Permission::cases();
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
