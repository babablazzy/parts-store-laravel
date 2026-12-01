<?php

namespace Tests\Feature\Account;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeGoogle(array $overrides = []): void
    {
        Socialite::fake('google', GoogleUser::fake([
            'id' => 'google-123',
            'name' => 'Ada Obi',
            'given_name' => 'Ada',
            'family_name' => 'Obi',
            'email' => 'Ada@Gmail.com',
            'email_verified' => true,
            'avatar' => 'https://lh3.googleusercontent.com/a/photo.jpg',
            ...$overrides,
        ]));
    }

    public function test_google_is_the_first_option_on_sign_in_pages(): void
    {
        $login = $this->get(route('login'))->assertOk()->getContent();

        $this->assertStringContainsString(route('auth.google.redirect'), $login);
        $this->assertLessThan(strpos($login, 'name="email"'), strpos($login, 'Continue with Google'), 'Google comes before the email form.');
        $this->get(route('register'))->assertSee('Sign up with Google');
    }

    public function test_google_button_is_hidden_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);

        $this->get(route('login'))->assertDontSee('Continue with Google');
        $this->get(route('auth.google.redirect'))->assertRedirect(route('login'));
    }

    public function test_redirect_sends_visitors_to_google(): void
    {
        $this->fakeGoogle();

        $this->get(route('auth.google.redirect'))->assertRedirect();
    }

    public function test_a_new_google_user_is_created_and_asked_for_phone_and_country(): void
    {
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.complete-profile'));

        $user = User::firstWhere('email', 'ada@gmail.com');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Ada Obi', $user->name);
        $this->assertNull($user->role);
        $this->assertFalse($user->hasPassword());
        $this->assertTrue($user->hasVerifiedEmail());

        // The account area stays closed until the profile is complete.
        $this->get(route('account.dashboard'))->assertRedirect(route('account.complete-profile'));
        $this->get(route('account.complete-profile'))->assertOk()->assertSee('Finish setting up your account');

        $this->put(route('account.complete-profile.update'), ['phone' => 'not a phone', 'country_code' => 'ZZ'])
            ->assertSessionHasErrors(['phone', 'country_code']);

        $this->put(route('account.complete-profile.update'), ['phone' => '+44 20 7946 0958', 'country_code' => 'gb'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertSame('GB', $user->fresh()->country_code);
        $this->get(route('account.dashboard'))->assertOk();
    }

    public function test_returning_google_users_go_straight_to_their_account(): void
    {
        User::factory()->create(['google_id' => 'google-123', 'email' => 'ada@gmail.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.dashboard'));
    }

    public function test_an_existing_email_account_is_linked_to_google(): void
    {
        $existing = User::factory()->unverified()->create(['email' => 'ada@gmail.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertRedirect(route('account.dashboard'));

        $existing->refresh();
        $this->assertAuthenticatedAs($existing);
        $this->assertSame('google-123', $existing->google_id);
        $this->assertTrue($existing->hasVerifiedEmail());
        $this->assertSame(1, User::query()->count());
    }

    public function test_unverified_google_emails_are_refused(): void
    {
        $this->fakeGoogle(['email_verified' => false]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::query()->count());
    }

    public function test_staff_accounts_cannot_use_google_sign_in(): void
    {
        User::factory()->admin()->create(['email' => 'ada@gmail.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_accounts_cannot_use_google_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'ada@gmail.com']);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cancelling_at_google_returns_to_sign_in(): void
    {
        $this->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Google sign-in was cancelled.']);
    }

    public function test_names_from_google_are_cleaned(): void
    {
        $this->fakeGoogle(['given_name' => '<script>Ada</script>', 'family_name' => 'Obi"><img src=x>']);

        $this->get(route('auth.google.callback'));

        $user = User::firstWhere('email', 'ada@gmail.com');
        $this->assertStringNotContainsString('<', $user->name);
        $this->assertStringNotContainsString('>', $user->name);
    }

    public function test_google_sign_in_keeps_the_guest_cart(): void
    {
        $product = Product::factory()->create();
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->fakeGoogle();

        $this->get(route('auth.google.callback'));

        $user = User::firstWhere('email', 'ada@gmail.com');
        $this->assertSame(2, $user->activeCart->items()->sole()->quantity);
        $this->assertSame(1, Cart::query()->where('status', CartStatus::Merged)->count());
    }

    public function test_google_users_can_set_a_password_without_a_current_one(): void
    {
        $user = User::factory()->create(['google_id' => 'google-123', 'password' => null]);

        $this->actingAs($user)->get(route('account.security'))->assertSee('Set a password');

        $this->actingAs($user)->put(route('account.security.password'), [
            'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasPassword());
    }

    public function test_password_sign_in_fails_cleanly_for_google_only_accounts(): void
    {
        User::factory()->create(['email' => 'ada@gmail.com', 'google_id' => 'google-123', 'password' => null]);

        $this->post(route('login'), ['email' => 'ada@gmail.com', 'password' => 'Anything-123'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
