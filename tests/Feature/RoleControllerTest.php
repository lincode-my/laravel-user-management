<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/roles')->assertUnauthorized();
    }

    public function test_valid_payload_creates_role_with_permissions_and_returns_201(): void
    {
        Permission::factory()->create([
            'code' => 'user.read',
            'resource' => 'user',
            'action' => 'read',
        ]);
        $actor = $this->userWithPermissions(['role.create', 'role.assign_permission']);

        $this->actingAs($actor)
            ->postJson('/api/roles', [
                'code' => 'MANAGER',
                'name' => 'Manager',
                'description' => 'Manages people',
                'status' => 'Active',
                'permissions' => ['user.read'],
            ])->assertCreated()
            ->assertJsonPath('data.code', 'MANAGER')
            ->assertJsonPath('data.permissions', ['user.read']);

        $role = Role::query()->where('code', 'MANAGER')->firstOrFail();

        $this->assertFalse($role->is_system);
        $this->assertTrue($role->permissions()->where('code', 'user.read')->exists());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'role.created',
            'description' => 'Created role MANAGER (1 permissions)',
        ]);
    }

    public function test_empty_payload_returns_validation_messages(): void
    {
        $this->actingAs($this->userWithPermissions(['role.create']))
            ->postJson('/api/roles', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'code' => 'Use UPPER_SNAKE, 3-50 characters.',
                'name' => 'Name is required.',
            ]);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $role = Role::factory()->create([
            'is_system' => true,
        ]);

        $this->actingAs($this->userWithPermissions(['role.delete']))
            ->deleteJson('/api/roles/'.$role->id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'System roles cannot be deleted.');

        $this->assertModelExists($role);
    }

    public function test_role_with_users_cannot_be_deleted(): void
    {
        $role = Role::factory()->create([
            'is_system' => false,
        ]);
        User::factory()->create([
            'role_id' => $role->id,
        ]);

        $this->actingAs($this->userWithPermissions(['role.delete']))
            ->deleteJson('/api/roles/'.$role->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'role' => '1 user holds this role.',
            ]);

        $this->assertModelExists($role);
    }
}
