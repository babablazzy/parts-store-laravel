<?php

namespace Tests\Feature\Security;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthPageSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_responses_carry_security_headers_and_a_nonce_based_csp(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $response->assertHeaderMissing('X-Powered-By');
    }

    public function test_profile_changes_that_can_send_email_are_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->put(route('account.profile.update'), [])->assertStatus(302);
        }

        $this->actingAs($user)->put(route('account.profile.update'), [])->assertTooManyRequests();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function noStorePages(): array
    {
        return ['login' => ['/login'], 'register' => ['/register'], 'forgot password' => ['/forgot-password']];
    }

    #[DataProvider('noStorePages')]
    public function test_auth_pages_are_never_cached(string $path): void
    {
        $this->get($path)->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_account_pages_are_never_cached(): void
    {
        $this->actingAs(User::factory()->create())->get(route('account.dashboard'))
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    }

    public function test_bot_filled_honeypot_is_rejected(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123', 'website' => 'http://spam.example'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('register'), [
            'first_name' => 'Bot', 'last_name' => 'Bot', 'email' => 'bot@example.com', 'phone' => '+2348012345678', 'country_code' => 'NG',
            'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'website' => 'spam',
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_markup_in_names_is_rejected(): void
    {
        $this->post(route('register'), [
            'first_name' => '<script>alert(1)</script>', 'last_name' => 'Obi"><img src=x onerror=alert(1)>', 'email' => 'x@example.com',
            'phone' => '+2348012345678', 'country_code' => 'NG', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
        ])->assertSessionHasErrors(['first_name', 'last_name']);
    }

    public function test_international_names_are_allowed(): void
    {
        $this->post(route('register'), [
            'first_name' => 'Chukwuemeka', 'last_name' => "O'Brien-Adébáyọ̀", 'email' => 'ade@example.com',
            'phone' => '+2348012345678', 'country_code' => 'NG', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123',
        ])->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function injectionPayloads(): array
    {
        return [
            'classic or' => ["' OR '1'='1"],
            'comment' => ["admin@example.com'--"],
            'union' => ["x' UNION SELECT password FROM users--"],
            'stacked' => ["x'; DROP TABLE users;--"],
        ];
    }

    #[DataProvider('injectionPayloads')]
    public function test_sql_injection_attempts_on_sign_in_are_harmless(string $payload): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->post(route('login'), ['email' => $payload, 'password' => $payload])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $user->email, 'password' => $payload])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertModelExists($user);
    }

    #[DataProvider('injectionPayloads')]
    public function test_sql_injection_attempts_on_search_are_harmless(string $payload): void
    {
        Product::factory()->create(['name' => 'Visible Board']);

        $this->get(route('shop', ['q' => $payload]))->assertOk()->assertDontSee('Visible Board');
        $this->getJson(route('search.suggestions', ['q' => $payload]))->assertOk()->assertJsonCount(0, 'products');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_reflected_input_is_escaped(): void
    {
        $this->get(route('shop', ['q' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_sign_in_return_paths_cannot_point_to_other_sites(): void
    {
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->get(route('login', ['return' => '//evil.example/x']));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123'])
            ->assertRedirect(route('account.dashboard'));
    }

    public function test_weak_passwords_are_refused(): void
    {
        foreach (['short1A', 'alllowercase123', 'NoNumbersHere'] as $password) {
            $this->post(route('register'), [
                'first_name' => 'Ada', 'last_name' => 'Obi', 'email' => 'ada@example.com', 'phone' => '+2348012345678',
                'country_code' => 'NG', 'password' => $password, 'password_confirmation' => $password,
            ])->assertSessionHasErrors('password');
        }
    }
}
