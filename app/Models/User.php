<?php

namespace App\Models;

use App\Enums\AdminRole;
use App\Enums\CartStatus;
use App\Enums\Permission;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use DomainException;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Customers and staff share this table. The role column is deliberately not
 * mass assignable: staff roles are only granted through the admin:create
 * command or an explicit forceFill(), so registration can never create staff.
 */
#[Fillable(['name', 'first_name', 'last_name', 'email', 'phone', 'country_code', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Queued so sign-up never waits on the mail provider.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedResetPassword($token));
    }

    protected static function booted(): void
    {
        // Keep the display name in sync with first/last name.
        static::saving(function (User $user): void {
            if ($user->isDirty(['first_name', 'last_name']) && filled($user->first_name)) {
                $user->name = trim("{$user->first_name} {$user->last_name}");
            }

            // The store has exactly one admin. Use `php artisan admin:create --transfer` to hand it over.
            if ($user->role !== null && $user->isDirty('role')
                && static::query()->whereNotNull('role')->whereKeyNot($user->getKey())->exists()) {
                throw new DomainException('There can only be one admin account. Transfer the role instead of adding a second admin.');
            }
        });
    }

    /**
     * The store's single administrator, if one exists.
     */
    public static function storeAdmin(): ?self
    {
        return static::query()->whereNotNull('role')->first();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => AdminRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Address, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class)->orderByDesc('is_default_shipping')->latest('id');
    }

    /**
     * @return HasMany<Wishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class)->orderByDesc('is_default')->orderBy('name');
    }

    /**
     * @return HasOne<Cart, $this>
     */
    public function activeCart(): HasOne
    {
        return $this->hasOne(Cart::class)->where('status', CartStatus::Active);
    }

    public function isAdmin(): bool
    {
        return $this->role !== null && $this->is_active !== false;
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isAdmin() && $this->role->can($permission);
    }

    /**
     * Phone and country are required for delivery; Google sign-ups add them after signing in.
     */
    public function hasCompletedProfile(): bool
    {
        return filled($this->phone) && filled($this->country_code);
    }

    /**
     * Accounts created with Google have no password until the customer sets one.
     */
    public function hasPassword(): bool
    {
        return filled($this->getAuthPassword());
    }

    public function firstNameOrName(): string
    {
        return $this->first_name ?: (string) str($this->name)->before(' ');
    }
}
