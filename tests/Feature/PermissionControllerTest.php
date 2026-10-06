<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/permissions')->assertUnauthorized();
    }

    public function test_valid_payload_creates_permission_and_grants_it_to_admin(): void
    {
        $admin = Role::factory()->create([
            'code' => 'ADMIN',
        ]);

        $this->actingAs($this->userWithPermissions(['permission.create']))
            ->postJson('/api/permissions', [
                'code' => 'report.export',
                'name' => 'Export reports',
                'description' => 'Download reports',
                'status' => 'Active',
            ])->assertCreated()
            ->assertJsonPath('data.code', 'report.export')
            ->assertJsonPath('data.resource', 'report')
            ->assertJsonPath('data.action', 'export');

        $this->assertTrue($admin->permissions()->where('code', 'report.export')->exists());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'permission.created',
            'description' => 'Created permission report.export',
        ]);
    }

    public function test_empty_payload_returns_validation_messages(): void
    {
        $this->actingAs($this->userWithPermissions(['permission.create']))
            ->postJson('/api/permissions', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'code' => 'Use the form resource.action, lowercase.',
                'name' => 'Name is required.',
            ]);
    }

    public function test_system_permission_cannot_be_deleted(): void
    {
        $permission = Permission::factory()->create([
            'is_system' => true,
        ]);

        $this->actingAs($this->userWithPermissions(['permission.delete']))
            ->deleteJson('/api/permissions/'.$permission->id)
            ->assertStatus(422)
            ->assertJsonPath('message', 'System permissions cannot be deleted.');

        $this->assertModelExists($permission);
    }

    public function test_permission_held_by_a_role_cannot_be_deleted(): void
    {
        $permission = Permission::factory()->create([
            'code' => 'user.export',
            'resource' => 'user',
            'action' => 'export',
            'is_system' => false,
        ]);
        $role = Role::factory()->create([
            'code' => 'MANAGER',
        ]);
        $role->permissions()->attach($permission);

        $this->actingAs($this->userWithPermissions(['permission.delete']))
            ->deleteJson('/api/permissions/'.$permission->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'permission' => 'MANAGER hold this permission. Detach them first, or deactivate the code instead.',
            ]);

        $this->assertModelExists($permission);
    }

    public function test_detach_removes_permission_from_roles(): void
    {
        $permission = Permission::factory()->create();
        $role = Role::factory()->create();
        $role->permissions()->attach($permission);

        $this->actingAs($this->userWithPermissions(['permission.delete']))
            ->postJson('/api/permissions/'.$permission->id.'/detach')
            ->assertOk()
            ->assertJsonPath('data.roles_count', 0);

        $this->assertSame(0, $permission->roles()->count());
    }
}
