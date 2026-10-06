<?php

namespace Tests\Feature;

use App\Models\User;
use App\RoleStatus;
use App\UserStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_active_user_can_sign_in_and_session_lists_permissions(): void
    {
        $user = $this->userWithPermissions(['profile.read', 'user.read']);

        $this->postJson('/api/login', [
            'login' => $user->username,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.username', $user->username)
            ->assertJsonPath('permissions', ['profile.read', 'user.read']);

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->getJson('/api/session')
            ->assertOk()
            ->assertJsonPath('data.username', $user->username)
            ->assertJsonPath('permissions', ['profile.read', 'user.read']);
    }

    public function test_unknown_credentials_return_422(): void
    {
        $this->postJson('/api/login', [
            'login' => 'missing.user',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'login' => 'No account matches that username or email.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_sign_in(): void
    {
        $user = User::factory()->create([
            'status' => UserStatus::Suspended,
        ]);

        $this->postJson('/api/login', [
            'login' => $user->email,
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'login' => 'Your account is suspended.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_role_receives_no_permissions(): void
    {
        $user = $this->userWithPermissions(['user.read']);
        $user->role->update([
            'status' => RoleStatus::Inactive,
        ]);

        $this->actingAs($user)
            ->getJson('/api/session')
            ->assertOk()
            ->assertJsonPath('permissions', []);

        $this->actingAs($user)
            ->getJson('/api/users')
            ->assertForbidden();
    }
}
