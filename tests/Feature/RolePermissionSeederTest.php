<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\PermissionStatus;
use App\RoleStatus;
use App\UserStatus;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_default_seed_creates_admin_and_user_roles(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Role::query()->where('code', 'ADMIN')->firstOrFail();
        $userRole = Role::query()->where('code', 'USER')->firstOrFail();

        $this->assertSame(2, Role::query()->count());
        $this->assertSame('Admin', $admin->name);
        $this->assertSame('User', $userRole->name);
        $this->assertSame(RoleStatus::Active, $admin->status);
        $this->assertSame(RoleStatus::Active, $userRole->status);
        $this->assertTrue($admin->is_system);
        $this->assertTrue($userRole->is_system);
    }

    public function test_admin_receives_every_permission_and_user_receives_profile_access(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Role::query()->where('code', 'ADMIN')->firstOrFail();
        $userRole = Role::query()->where('code', 'USER')->firstOrFail();
        $viewUsers = Permission::query()->where('code', 'user.read')->firstOrFail();
        $activityLog = Permission::query()->where('code', 'activity-log.read')->firstOrFail();
        $userPermissions = $userRole->permissions()->orderBy('code')->pluck('code')->all();

        $this->assertSame(24, Permission::query()->count());
        $this->assertSame(24, $admin->permissions()->count());
        $this->assertSame(['profile.read', 'profile.update'], $userPermissions);
        $this->assertSame('user', $viewUsers->resource);
        $this->assertSame('read', $viewUsers->action);
        $this->assertSame(PermissionStatus::Active, $viewUsers->status);
        $this->assertTrue($viewUsers->is_system);
        $this->assertSame('activity-log', $activityLog->resource);
        $this->assertSame('read', $activityLog->action);
    }

    public function test_user_stores_one_role(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $role = Role::query()->where('code', 'USER')->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
        ]);

        $this->assertTrue($user->role->is($role));
        $this->assertSame(UserStatus::Active, $user->status);
    }

    public function test_deleting_a_user_keeps_the_account_for_restore(): void
    {
        $user = User::factory()->create();

        $user->delete();

        $this->assertSoftDeleted($user);
    }
}
