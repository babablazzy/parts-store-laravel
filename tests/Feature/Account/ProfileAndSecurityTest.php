<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Notifications\VerifyPendingEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProfileAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_customers_can_update_their_profile(): void
    {
        $user = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Obi']);

        $this->actingAs($user)->put(route('account.profile.update'), [
            'first_name' => 'Adaeze', 'last_name' => 'Okafor', 'email' => $user->email, 'phone' => '+44 20 7946 0958', 'country_code' => 'GB',
        ])->assertRedirect(route('account.profile'))->assertSessionHas('toast', 'Your profile has been updated.');

        $user->refresh();
        $this->assertSame('Adaeze Okafor', $user->name);
        $this->assertSame('+44 20 7946 0958', $user->phone);
    }

    public function test_changing_email_waits_for_confirmation_from_the_new_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($user)->put(route('account.profile.update'), [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'new@example.com', 'phone' => '+2348012345678', 'country_code' => 'NG',
        ])->assertRedirect();

        $this->assertSame('old@example.com', $user->fresh()->email, 'The email does not change until it is confirmed.');
        $this->assertSame('new@example.com', $user->fresh()->pending_email);
        Notification::assertSentTo(new AnonymousNotifiable, VerifyPendingEmail::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'new@example.com');

        $url = URL::temporarySignedRoute('account.email.confirm', now()->addHour(), ['user' => $user->id, 'hash' => sha1('new@example.com')]);
        $this->get($url)->assertRedirect(route('account.profile'));

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.profile.update'), [
            'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'taken@example.com', 'phone' => '+2348012345678', 'country_code' => 'NG',
        ])->assertSessionHasErrors(['email' => 'Another account already uses this email address.']);
    }

    public function test_a_customer_cannot_confirm_an_email_change_for_another_account(): void
    {
        $victim = User::factory()->create();
        $victim->forceFill(['pending_email' => 'attacker@example.com'])->save();
        $url = URL::temporarySignedRoute('account.email.confirm', now()->addHour(), ['user' => $victim->id, 'hash' => sha1('attacker@example.com')]);

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $this->assertNotSame('attacker@example.com', $victim->fresh()->email);
    }

    public function test_unsigned_email_confirmation_links_are_rejected(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['pending_email' => 'new@example.com'])->save();

        $this->actingAs($user)->get(route('account.email.confirm', ['user' => $user->id, 'hash' => sha1('new@example.com')]))->assertForbidden();
    }

    public function test_customers_can_change_their_password_with_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->actingAs($user)->put(route('account.security.password'), [
            'current_password' => 'wrong', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put(route('account.security.password'), [
            'current_password' => 'Secret-pass-123', 'password' => 'Brand-new-pass-1', 'password_confirmation' => 'Brand-new-pass-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Brand-new-pass-1', $user->fresh()->password));
    }

    public function test_account_pages_render(): void
    {
        $user = User::factory()->create();

        foreach (['account.dashboard', 'account.profile', 'account.security', 'account.addresses.index', 'account.addresses.create', 'account.wishlist'] as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertOk();
        }

        $this->actingAs($user)->get(route('account.dashboard'))->assertSee('No orders yet');
    }
}
