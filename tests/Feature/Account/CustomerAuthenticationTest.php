<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registration(array $overrides = []): array
    {
        return [
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'email' => 'Ada@Example.com',
            'phone' => '+234 801 234 5678',
            'country_code' => 'NG',
            'password' => 'Secret-pass-123',
            'password_confirmation' => 'Secret-pass-123',
            ...$overrides,
        ];
    }

    public function test_register_and_login_pages_render(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
        $this->get(route('password.request'))->assertOk()->assertSee('Reset your password');
    }

    public function test_customers_can_register_and_are_signed_in(): void
    {
        Notification::fake();

        $this->post(route('register'), $this->registration(['role' => 'super_admin']))
            ->assertRedirect(route('account.dashboard'));

        $user = User::firstWhere('email', 'ada@example.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Ada Obi', $user->name);
        $this->assertSame('+234 801 234 5678', $user->phone);
        $this->assertTrue(Hash::check('Secret-pass-123', $user->password));
        $this->assertNull($user->role, 'Registration can never create staff accounts.');
        $this->assertFalse($user->isAdmin());
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
    }

    public function test_registration_validates_fields(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post(route('register'), $this->registration(['password_confirmation' => 'different', 'phone' => 'abc']))
            ->assertSessionHasErrors([
                'email' => 'An account with this email already exists. Sign in instead, or reset your password.',
                'password',
                'phone',
            ]);

        $this->post(route('register'), $this->registration(['email' => 'new@example.com', 'password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_customers_can_sign_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->post(route('login'), ['email' => strtoupper($user->email), 'password' => 'Secret-pass-123'])
            ->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_wrong_credentials_and_inactive_accounts_are_refused(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);
        $inactive = User::factory()->inactive()->create(['password' => 'Secret-pass-123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $inactive->email, 'password' => 'Secret-pass-123'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_sign_in_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_account_pages_require_sign_in(): void
    {
        foreach (['account.dashboard', 'account.profile', 'account.addresses.index', 'account.wishlist', 'account.security'] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_deactivated_customers_are_signed_out(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get(route('account.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_customers_cannot_open_the_admin(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, QueuedResetPassword::class, function (QueuedResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Brand-new-pass-1', $user->fresh()->password));
    }

    public function test_reset_link_requests_do_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_expired_or_invalid_reset_tokens_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->post(route('password.update'), [
            'token' => 'invalid-token', 'email' => $user->email, 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Secret-pass-123', $user->fresh()->password));
    }

    public function test_email_verification_link_verifies_the_account(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('account.dashboard'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
