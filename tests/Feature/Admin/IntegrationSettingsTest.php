<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use App\Services\Settings\SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegrationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{settings: array<string, mixed>}
     */
    private function form(array $settings): array
    {
        return ['settings' => collect($settings)->mapWithKeys(fn ($value, $key) => [str_replace('.', '__', $key) => $value])->all()];
    }

    public function test_secrets_are_encrypted_applied_and_never_shown_again(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form([
            'gig.enabled' => '1',
            'gig.email' => 'merchant@example.test',
            'gig.password' => 'Sup3r-Secret-Pass',
            'origin.city' => 'Uyo',
            'contact.phone' => '+234 800 000 0000',
        ]))->assertRedirect(route('admin.settings.edit'))->assertSessionHasNoErrors();

        $stored = Setting::query()->where('key', 'gig.password')->sole();
        $this->assertTrue($stored->is_encrypted);
        $this->assertStringNotContainsString('Sup3r-Secret-Pass', (string) $stored->getRawOriginal('value'));

        $this->assertSame('Sup3r-Secret-Pass', app(SettingsStore::class)->get('gig.password'));
        $this->assertTrue(config('services.gig.enabled'));
        $this->assertSame('Uyo', config('shipping.origin.city'));

        $this->actingAs($this->admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertDontSee('Sup3r-Secret-Pass')
            ->assertSee('Saved (…Pass)', false)
            ->assertSee('+234 800 000 0000');

        // Saving again with the password left blank keeps it.
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form(['gig.email' => 'merchant@example.test', 'gig.password' => '']));
        $this->assertSame('Sup3r-Secret-Pass', app(SettingsStore::class)->get('gig.password'));
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), $this->form([
            'gig.tracking_url' => 'https://track.example.test/no-placeholder',
            'mail.resend_key' => 'not-a-resend-key',
            'shipping.blocked_countries' => 'NG, ZZ',
        ]))->assertSessionHasErrors(['gig.tracking_url', 'mail.resend_key', 'shipping.blocked_countries']);
    }

    public function test_only_the_admin_can_manage_settings(): void
    {
        $support = User::factory()->create();

        $this->actingAs($support)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($support)->put(route('admin.settings.update'), $this->form(['contact.phone' => '1']))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.settings.edit'))->assertForbidden();
    }
}
