<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\PermissionStatus;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_user_without_permission_receives_403(): void
    {
        $this->actingAs($this->userWithPermissions(['profile.read']))
            ->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_inactive_permission_receives_403(): void
    {
        $user = $this->userWithPermissions(['user.read']);
        $user->role->permissions()->update(['status' => PermissionStatus::Inactive]);

        $this->actingAs($user)
            ->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_empty_payload_returns_validation_messages(): void
    {
        $this->actingAs($this->userWithPermissions(['user.create']))
            ->postJson('/api/users', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'username' => 'Username is required and must be 3-50 valid characters.',
                'first_name' => 'First name is required.',
                'last_name' => 'Last name is required.',
                'email' => 'Enter a valid, unique email address.',
                'phone_number' => 'Enter 7-15 digits.',
                'password' => 'Passwords do not match the policy, or do not match each other.',
            ]);
    }

    public function test_valid_payload_creates_user_and_returns_201(): void
    {
        $role = Role::factory()->create();
        $actor = $this->userWithPermissions(['user.create']);

        $this->actingAs($actor)
            ->postJson('/api/users', $this->payload($role))
            ->assertCreated()
            ->assertJsonPath('data.username', 'jane.doe')
            ->assertJsonPath('data.role_code', $role->code)
            ->assertJsonPath('data.status', 'Active');

        $this->assertDatabaseHas('users', [
            'username' => 'jane.doe',
            'email' => 'jane.doe@example.com',
            'role_id' => $role->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $actor->id,
            'action' => 'user.created',
            'description' => 'Created user jane.doe',
        ]);
    }

    public function test_duplicate_email_returns_422(): void
    {
        $role = Role::factory()->create();
        User::factory()->create([
            'email' => 'jane.doe@example.com',
        ]);

        $this->actingAs($this->userWithPermissions(['user.create']))
            ->postJson('/api/users', $this->payload($role))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'Enter a valid, unique email address.',
            ]);
    }

    public function test_delete_soft_deletes_user_and_restore_brings_them_back(): void
    {
        $actor = $this->userWithPermissions(['user.delete', 'user.restore']);
        $user = User::factory()->create();

        $this->actingAs($actor)
            ->deleteJson('/api/users/'.$user->id)
            ->assertNoContent();

        $this->assertSoftDeleted($user);

        $this->actingAs($actor)
            ->postJson('/api/users/'.$user->id.'/restore')
            ->assertOk()
            ->assertJsonPath('data.deleted_at', null);

        $this->assertNotSoftDeleted($user);
    }

    public function test_user_cannot_delete_own_account(): void
    {
        $actor = $this->userWithPermissions(['user.delete']);

        $this->actingAs($actor)
            ->deleteJson('/api/users/'.$actor->id)
            ->assertForbidden()
            ->assertJsonPath('message', 'You cannot delete your own account.');

        $this->assertNotSoftDeleted($actor);
    }

    public function test_password_reset_sends_a_link(): void
    {
        Notification::fake();

        $actor = $this->userWithPermissions(['user.reset_password']);
        $user = User::factory()->create();

        $this->actingAs($actor)
            ->postJson('/api/users/'.$user->id.'/password-reset')
            ->assertOk()
            ->assertJsonPath('message', 'Reset link sent to '.$user->email);

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user.password_reset',
            'description' => 'Reset password for '.$user->username,
        ]);
    }

    public function test_export_downloads_a_csv_of_current_users(): void
    {
        $actor = $this->userWithPermissions(['user.export']);
        $user = User::factory()->create([
            'username' => 'exported.user',
        ]);

        $response = $this->actingAs($actor)
            ->get('/api/users/export');

        $response->assertOk();
        $response->assertDownload('users.csv');
        $this->assertStringContainsString('exported.user', $response->streamedContent());
        $this->assertStringContainsString($user->email, $response->streamedContent());
    }

    /**
     * @return array<string, string>
     */
    private function payload(Role $role): array
    {
        return [
            'username' => 'jane.doe',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'email' => 'jane.doe@example.com',
            'country_code' => '+60',
            'country_iso' => 'MY',
            'phone_number' => '123456789',
            'role_code' => $role->code,
            'status' => 'Active',
            'password' => 'Password1!',
            'password_confirmation' => 'Password1!',
        ];
    }
}
