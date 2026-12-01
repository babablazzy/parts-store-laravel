<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HumanVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);
    }

    /**
     * Switching to production re-enables CSRF checks, which only skip in the
     * "testing" environment; these tests are about the gate, not CSRF.
     */
    private function inProduction(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedPages(): array
    {
        return [
            'login' => ['/login'],
            'register' => ['/register'],
            'forgot password' => ['/forgot-password'],
            'reset password' => ['/reset-password/some-token'],
            'google redirect' => ['/auth/google/redirect'],
        ];
    }

    #[DataProvider('protectedPages')]
    public function test_every_sign_in_page_requires_the_check_in_production(string $path): void
    {
        $this->inProduction();

        $this->get($path)->assertRedirect(route('human.show', ['next' => $path]));
    }

    public function test_sign_in_pages_are_open_outside_production(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/admin/login')->assertRedirect(route('login', ['return' => '/admin']));
    }

    public function test_form_submissions_are_also_blocked_without_the_check(): void
    {
        $this->inProduction();
        $user = User::factory()->create(['password' => 'Secret-pass-123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret-pass-123'])->assertRedirect();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Secret-pass-123'])->assertForbidden();

        $this->assertGuest();
    }

    public function test_the_check_page_shows_the_widget_ray_id_and_connection_details(): void
    {
        $this->inProduction();

        $this->withHeader('CF-Ray', '8f2a1b3c4d5e6f70-LOS')
            ->get(route('human.show', ['next' => '/login']))
            ->assertOk()
            ->assertSee('Quick security check')
            ->assertSee('data-sitekey="site-key"', false)
            ->assertSee('data-action="auth-gate"', false)
            ->assertSee('8f2a1b3c4d5e6f70-LOS')
            ->assertSee('127.0.0.1')
            ->assertSee('Time (UTC)')
            ->assertSee('Refresh')
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private');
    }

    public function test_a_generated_ray_id_is_used_when_not_behind_cloudflare(): void
    {
        $this->inProduction();

        $html = $this->get(route('human.show'))->getContent();

        $this->assertMatchesRegularExpression('#<span id="ray-id">[a-f0-9]{16}</span>#', $html);
    }

    public function test_passing_the_check_unlocks_sign_in_pages(): void
    {
        $this->inProduction();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'auth-gate', 'hostname' => 'localhost'])]);

        $this->post(route('human.verify'), ['cf-turnstile-response' => 'token-abc', 'next' => '/register'])
            ->assertRedirect('/register');

        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();

        Http::assertSent(fn (Request $request): bool => $request['secret'] === 'secret-key'
            && $request['response'] === 'token-abc'
            && $request['remoteip'] === '127.0.0.1');
    }

    public function test_a_failed_check_keeps_pages_locked(): void
    {
        $this->inProduction();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->post(route('human.verify'), ['cf-turnstile-response' => 'bad-token', 'next' => '/login'])
            ->assertRedirect(route('human.show', ['next' => '/login']))
            ->assertSessionHasErrors('turnstile');

        $this->get('/login')->assertRedirect();
    }

    public function test_tokens_for_another_action_or_site_are_refused(): void
    {
        $this->inProduction();

        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'other', 'hostname' => 'localhost'])]);
        $this->post(route('human.verify'), ['cf-turnstile-response' => 'token'])->assertSessionHasErrors('turnstile');

        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'auth-gate', 'hostname' => 'evil.example'])]);
        $this->post(route('human.verify'), ['cf-turnstile-response' => 'token'])->assertSessionHasErrors('turnstile');

        $this->get('/login')->assertRedirect();
    }

    public function test_the_return_path_cannot_send_visitors_to_another_site(): void
    {
        $this->inProduction();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true, 'action' => 'auth-gate', 'hostname' => 'localhost'])]);

        foreach (['https://evil.example/phish', '//evil.example', '/\\evil.example'] as $next) {
            $this->post(route('human.verify'), ['cf-turnstile-response' => 'token', 'next' => $next])
                ->assertRedirect('/login');
        }
    }

    public function test_the_gate_fails_closed_when_keys_are_missing_in_production(): void
    {
        $this->inProduction();
        config(['services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);

        $this->get(route('human.show'))->assertOk()->assertSee('Security check unavailable');
        $this->post(route('human.verify'), ['cf-turnstile-response' => 'token'])->assertSessionHasErrors('turnstile');
        $this->get('/login')->assertRedirect();
    }
}
