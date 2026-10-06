<?php

namespace Tests\Feature;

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
}
