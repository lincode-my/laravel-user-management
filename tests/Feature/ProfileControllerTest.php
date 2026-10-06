<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->putJson('/api/profile', [])->assertUnauthorized();
    }

    public function test_user_without_permission_receives_403(): void
    {
        $user = $this->userWithPermissions(['profile.read']);

        $this->actingAs($user)
            ->putJson('/api/profile', [
                'first_name' => 'Ada',
                'last_name' => $user->last_name,
                'email' => $user->email,
            ])->assertForbidden();
    }

    public function test_empty_payload_returns_validation_messages(): void
    {
        $this->actingAs($this->userWithPermissions(['profile.update']))
            ->putJson('/api/profile', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name' => 'First name is required.',
                'last_name' => 'Last name is required.',
                'email' => 'Enter a valid, unique email address.',
            ]);
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->putJson('/api/profile', [
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'email' => 'ada@example.com',
            ])->assertOk()
            ->assertJsonPath('data.first_name', 'Ada')
            ->assertJsonPath('data.email', 'ada@example.com');

        $fresh = $user->fresh();

        $this->assertSame('Ada', $fresh->first_name);
        $this->assertSame('ada@example.com', $fresh->email);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'profile.updated',
            'description' => 'Updated own profile',
        ]);
    }

    public function test_wrong_current_password_returns_422(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'not-the-password',
                'password' => 'Password1!',
                'password_confirmation' => 'Password1!',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'current_password' => 'The current password is incorrect.',
            ]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_user_can_save_a_personal_palette(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->patchJson('/api/profile/theme', ['theme_preset' => 'Emerald'])
            ->assertOk()
            ->assertJsonPath('data.theme_preset', 'Emerald');

        $this->assertSame('Emerald', $user->fresh()->theme_preset);
        $this->assertSame('Default Blue', Setting::current()->group('theme')['preset']);
    }

    public function test_personal_mode_does_not_change_the_company_theme(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->patchJson('/api/profile/theme', ['theme_mode' => 'dark'])
            ->assertOk()
            ->assertJsonPath('data.theme_mode', 'dark');

        $this->assertSame('dark', $user->fresh()->theme_mode);
        $this->assertSame('light', Setting::current()->group('theme')['mode']);
    }

    public function test_invalid_personal_mode_returns_422(): void
    {
        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->patchJson('/api/profile/theme', ['theme_mode' => 'blue'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'theme_mode' => 'Choose light, dark, or system.',
            ]);
    }

    public function test_locked_company_theme_rejects_a_personal_mode(): void
    {
        $setting = Setting::factory()->create();
        $setting->mergeGroup('theme', ['lock' => true]);
        $setting->save();

        $user = $this->userWithPermissions(['profile.update']);

        $this->actingAs($user)
            ->patchJson('/api/profile/theme', ['theme_mode' => 'dark'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'theme_mode' => 'Theme is locked to the company default.',
            ]);

        $this->assertNull($user->fresh()->theme_mode);
    }
}
