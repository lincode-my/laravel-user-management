<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_receives_branding_without_the_security_policy(): void
    {
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.app.name', 'Acme Admin')
            ->assertJsonPath('data.theme.preset', 'Default Blue')
            ->assertJsonMissingPath('data.security')
            ->assertJsonMissingPath('data.notification')
            ->assertJsonMissingPath('data.system');
    }

    public function test_authenticated_user_receives_the_shared_password_policy(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.security.pwd_min', 8)
            ->assertJsonPath('data.security.pwd_symbol', true)
            ->assertJsonPath('data.data.page_size', 25)
            ->assertJsonMissingPath('data.notification');
    }

    public function test_setting_read_includes_notification_configuration(): void
    {
        $user = $this->userWithPermissions(['setting.read']);

        $this->actingAs($user)
            ->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.notification.smtp_host', 'smtp.acme.example');
    }

    public function test_unauthenticated_update_returns_401(): void
    {
        $this->putJson('/api/settings/security', [])->assertUnauthorized();
    }

    public function test_unknown_section_returns_404(): void
    {
        $user = $this->userWithPermissions(['setting.update_security']);

        $this->actingAs($user)
            ->putJson('/api/settings/billing', [])
            ->assertNotFound();
    }

    public function test_user_without_permission_receives_403(): void
    {
        $user = $this->userWithPermissions(['setting.read']);

        $this->actingAs($user)
            ->putJson('/api/settings/appearance', $this->payload('appearance'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, string>  $fields
     */
    #[DataProvider('emptyPayloads')]
    public function test_empty_payload_returns_422(string $section, array $fields): void
    {
        $this->actingAs($this->userWithPermissions([$this->permissionFor($section)]))
            ->putJson('/api/settings/'.$section, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($fields);
    }

    /**
     * @param  array<string, mixed>  $value
     */
    #[DataProvider('invalidFields')]
    public function test_invalid_value_returns_422(string $section, string $field, mixed $value, string $message): void
    {
        $this->actingAs($this->userWithPermissions([$this->permissionFor($section)]))
            ->putJson('/api/settings/'.$section, $this->payload($section, [$field => $value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    public function test_appearance_save_is_visible_to_other_users(): void
    {
        $admin = $this->userWithPermissions(['setting.update_appearance']);
        $member = User::factory()->create();

        $this->actingAs($admin)
            ->putJson('/api/settings/appearance', $this->payload('appearance', [
                'preset' => 'Emerald',
                'mode' => 'dark',
                'primary' => '#059669',
            ]))
            ->assertOk()
            ->assertJsonPath('data.theme.preset', 'Emerald')
            ->assertJsonPath('data.app.name', 'Acme Admin');

        $this->assertSame('Emerald', Setting::query()->firstOrFail()->theme['preset']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'setting.changed',
            'description' => 'Changed the appearance theme to Emerald',
        ]);

        $this->actingAs($member)
            ->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.theme.preset', 'Emerald')
            ->assertJsonPath('data.theme.mode', 'dark');
    }

    public function test_localisation_save_keeps_branding_and_version(): void
    {
        $user = $this->userWithPermissions(['setting.update_localisation']);

        $this->actingAs($user)
            ->putJson('/api/settings/localisation', $this->payload('localisation', [
                'timezone' => 'Asia/Singapore',
                'date_format' => 'YYYY-MM-DD',
                'currency' => 'SGD',
            ]))
            ->assertOk()
            ->assertJsonPath('data.app.timezone', 'Asia/Singapore')
            ->assertJsonPath('data.app.name', 'Acme Admin')
            ->assertJsonPath('data.app.version', '1.0.0');

        $app = Setting::query()->firstOrFail()->app;

        $this->assertSame('Asia/Singapore', $app['timezone']);
        $this->assertSame('YYYY-MM-DD', $app['date_format']);
        $this->assertSame('SGD', $app['currency']);
        $this->assertSame('Acme Admin', $app['name']);
        $this->assertSame('1.0.0', $app['version']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'setting.changed',
            'description' => 'Updated the localisation settings',
        ]);
    }

    public function test_branding_save_keeps_version(): void
    {
        $user = $this->userWithPermissions(['setting.update_branding']);

        $this->actingAs($user)
            ->putJson('/api/settings/branding', $this->payload('branding', [
                'name' => 'Northwind',
                'short_name' => 'NW',
                'version' => '9.9.9',
            ]))
            ->assertOk()
            ->assertJsonPath('data.app.name', 'Northwind')
            ->assertJsonPath('data.app.version', '1.0.0');

        $app = Setting::query()->firstOrFail()->app;

        $this->assertSame('Northwind', $app['name']);
        $this->assertSame('NW', $app['short_name']);
        $this->assertSame('1.0.0', $app['version']);
        $this->assertSame('Asia/Kuala_Lumpur', $app['timezone']);
    }

    public function test_system_save_does_not_change_version(): void
    {
        $user = $this->userWithPermissions(['setting.update_security']);

        $this->actingAs($user)
            ->putJson('/api/settings/system', $this->payload('system', [
                'maintenance' => true,
                'maintenance_message' => 'Down for maintenance.',
                'environment' => 'Staging',
                'version' => '9.9.9',
            ]))
            ->assertOk()
            ->assertJsonPath('data.system.maintenance', true)
            ->assertJsonPath('data.app.environment', 'Staging')
            ->assertJsonPath('data.app.version', '1.0.0');

        $setting = Setting::query()->firstOrFail();

        $this->assertTrue($setting->system['maintenance']);
        $this->assertSame('Down for maintenance.', $setting->system['maintenance_message']);
        $this->assertSame('Staging', $setting->app['environment']);
        $this->assertSame('1.0.0', $setting->app['version']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'setting.changed',
            'description' => 'Updated the system settings',
        ]);
    }

    public function test_password_policy_saved_by_an_admin_applies_to_every_user(): void
    {
        $admin = $this->userWithPermissions(['setting.update_security']);
        $member = $this->userWithPermissions(['profile.update']);

        $this->actingAs($admin)
            ->putJson('/api/settings/security', $this->payload('security', [
                'pwd_min' => 12,
                'pwd_symbol' => false,
                'ip_allowlist' => '203.0.113.0/24, 198.51.100.10',
            ]))
            ->assertOk()
            ->assertJsonPath('data.security.pwd_min', 12)
            ->assertJsonPath('data.security.pwd_symbol', false);

        $this->assertSame(12, Setting::query()->firstOrFail()->security['pwd_min']);
        $this->assertFalse(Setting::query()->firstOrFail()->security['pwd_symbol']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'setting.changed',
            'description' => 'Updated the security settings',
        ]);

        $this->actingAs($member)
            ->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.security.pwd_min', 12)
            ->assertJsonPath('data.security.pwd_symbol', false);

        $this->actingAs($member)
            ->putJson('/api/profile/password', [
                'current_password' => 'password',
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'password' => 'The password field must be at least 12 characters.',
            ]);

        $this->actingAs($member)
            ->putJson('/api/profile/password', [
                'current_password' => 'password',
                'password' => 'Longpassword1',
                'password_confirmation' => 'Longpassword1',
            ])
            ->assertOk();
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function emptyPayloads(): array
    {
        return [
            'appearance' => ['appearance', [
                'preset' => 'Choose a palette from the list.',
                'mode' => 'Choose light, dark, or system.',
                'radius' => 'Choose square, rounded, or pill.',
                'density' => 'Choose comfortable or compact.',
                'font' => 'Choose a font from the list.',
                'lock' => 'Lock must be true or false.',
                'primary' => 'Enter a 6-digit hex colour, e.g. #2563EB.',
            ]],
            'localisation' => ['localisation', [
                'timezone' => 'Choose a timezone from the list.',
                'date_format' => 'Choose a date format from the list.',
                'time_format' => 'Choose a 12-hour or 24-hour clock.',
                'week_start' => 'Choose Monday or Sunday.',
                'locale' => 'Choose a language from the list.',
                'number_format' => 'Choose a number format from the list.',
                'currency' => 'Choose a currency from the list.',
            ]],
            'branding' => ['branding', [
                'name' => 'Application name is required.',
                'short_name' => 'Short name is required.',
                'login_tagline' => 'Login tagline is required.',
                'footer' => 'Footer text is required.',
                'support_email' => 'Enter a valid support email.',
                'url' => 'Enter a valid application URL.',
            ]],
            'security' => ['security', [
                'pwd_min' => 'Minimum length must be between 6 and 64.',
                'pwd_upper' => 'Choose yes or no.',
                'pwd_history' => 'Reuse history must be between 0 and 24.',
                'pwd_expiry_days' => 'Expiry days must be 0 or more.',
                'lockout_attempts' => 'Lockout attempts must be at least 1.',
                'lockout_minutes' => 'Lockout duration must be at least 1 minute.',
                'session_timeout' => 'Session timeout must be at least 5 minutes.',
                'two_factor' => 'Choose off, optional, or required.',
            ]],
            'system' => ['system', [
                'maintenance' => 'Maintenance mode must be true or false.',
                'maintenance_message' => 'Maintenance message is required.',
                'environment' => 'Choose Production, Staging, or UAT.',
            ]],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: mixed, 3: string}>
     */
    public static function invalidFields(): array
    {
        return [
            'preset' => ['appearance', 'preset', 'Nope', 'Choose a palette from the list.'],
            'mode' => ['appearance', 'mode', 'blue', 'Choose light, dark, or system.'],
            'radius' => ['appearance', 'radius', 'round', 'Choose square, rounded, or pill.'],
            'density' => ['appearance', 'density', 'tight', 'Choose comfortable or compact.'],
            'font' => ['appearance', 'font', 'Comic Sans', 'Choose a font from the list.'],
            'lock' => ['appearance', 'lock', 'maybe', 'Lock must be true or false.'],
            'primary' => ['appearance', 'primary', 'blue', 'Enter a 6-digit hex colour, e.g. #2563EB.'],
            'timezone' => ['localisation', 'timezone', 'Mars/Base', 'Choose a timezone from the list.'],
            'date format' => ['localisation', 'date_format', 'YY', 'Choose a date format from the list.'],
            'time format' => ['localisation', 'time_format', '13', 'Choose a 12-hour or 24-hour clock.'],
            'week start' => ['localisation', 'week_start', 'Friday', 'Choose Monday or Sunday.'],
            'locale' => ['localisation', 'locale', 'fr', 'Choose a language from the list.'],
            'number format' => ['localisation', 'number_format', '1', 'Choose a number format from the list.'],
            'currency' => ['localisation', 'currency', 'JPY', 'Choose a currency from the list.'],
            'name length' => ['branding', 'name', str_repeat('A', 256), 'Application name must be 255 characters or fewer.'],
            'short name length' => ['branding', 'short_name', str_repeat('A', 33), 'Short name must be 32 characters or fewer.'],
            'support email' => ['branding', 'support_email', 'not-an-email', 'Enter a valid support email.'],
            'url' => ['branding', 'url', 'not a url', 'Enter a valid application URL.'],
            'logo' => ['branding', 'logo', 'http://example.com/logo.png', 'Logo must be a PNG, SVG, JPEG, or WebP image under 1MB.'],
            'minimum length' => ['security', 'pwd_min', 5, 'Minimum length must be between 6 and 64.'],
            'minimum length above cap' => ['security', 'pwd_min', 65, 'Minimum length must be between 6 and 64.'],
            'history' => ['security', 'pwd_history', 25, 'Reuse history must be between 0 and 24.'],
            'expiry' => ['security', 'pwd_expiry_days', -1, 'Expiry days must be 0 or more.'],
            'uppercase flag' => ['security', 'pwd_upper', 'maybe', 'Choose yes or no.'],
            'lockout attempts' => ['security', 'lockout_attempts', 0, 'Lockout attempts must be at least 1.'],
            'lockout minutes' => ['security', 'lockout_minutes', 0, 'Lockout duration must be at least 1 minute.'],
            'session timeout' => ['security', 'session_timeout', 4, 'Session timeout must be at least 5 minutes.'],
            'two factor' => ['security', 'two_factor', 'always', 'Choose off, optional, or required.'],
            'ip allowlist' => ['security', 'ip_allowlist', 'not-an-ip', 'Enter IP addresses or CIDR ranges, separated by commas or new lines.'],
            'maintenance flag' => ['system', 'maintenance', 'maybe', 'Maintenance mode must be true or false.'],
            'maintenance message length' => ['system', 'maintenance_message', str_repeat('A', 256), 'Maintenance message must be 255 characters or fewer.'],
            'environment' => ['system', 'environment', 'Dev', 'Choose Production, Staging, or UAT.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(string $section, array $overrides = []): array
    {
        $defaults = Setting::defaults();

        $payload = match ($section) {
            'appearance' => $defaults['theme'],
            'localisation' => Arr::only($defaults['app'], [
                'timezone',
                'date_format',
                'time_format',
                'week_start',
                'locale',
                'number_format',
                'currency',
            ]),
            'branding' => Arr::only($defaults['app'], [
                'name',
                'short_name',
                'login_tagline',
                'footer',
                'support_email',
                'url',
                'logo',
            ]),
            'security' => $defaults['security'],
            'system' => [
                'maintenance' => $defaults['system']['maintenance'],
                'maintenance_message' => $defaults['system']['maintenance_message'],
                'environment' => $defaults['app']['environment'],
            ],
            default => [],
        };

        return array_replace($payload, $overrides);
    }

    private function permissionFor(string $section): string
    {
        return match ($section) {
            'appearance' => 'setting.update_appearance',
            'localisation' => 'setting.update_localisation',
            'branding' => 'setting.update_branding',
            'security', 'system' => 'setting.update_security',
            default => 'setting.read',
        };
    }
}
