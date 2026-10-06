<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\PermissionStatus;
use App\RoleStatus;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->permissions() as $permission) {
            [$resource, $action] = explode('.', $permission['code'], 2);

            Permission::query()->updateOrCreate(
                ['code' => $permission['code']],
                [
                    'name' => $permission['name'],
                    'description' => $permission['description'],
                    'resource' => $resource,
                    'action' => $action,
                    'status' => PermissionStatus::Active,
                    'is_system' => true,
                ],
            );
        }

        $admin = Role::query()->updateOrCreate(
            ['code' => 'ADMIN'],
            [
                'name' => 'Admin',
                'description' => 'Full access to the console.',
                'status' => RoleStatus::Active,
                'is_system' => true,
            ],
        );

        $user = Role::query()->updateOrCreate(
            ['code' => 'USER'],
            [
                'name' => 'User',
                'description' => 'Can view and update their own profile.',
                'status' => RoleStatus::Active,
                'is_system' => true,
            ],
        );

        $admin->permissions()->sync(Permission::query()->pluck('id'));

        $user->permissions()->sync(
            Permission::query()->whereIn('code', ['profile.read', 'profile.update'])->pluck('id'),
        );
    }

    /**
     * Permission catalogue taken from the admin console screens.
     *
     * @return list<array{code: string, name: string, description: string}>
     */
    private function permissions(): array
    {
        return [
            ['code' => 'user.read', 'name' => 'View users', 'description' => 'Users list and detail, plus the side menu item'],
            ['code' => 'user.create', 'name' => 'Create user', 'description' => 'New User button and the create form'],
            ['code' => 'user.update', 'name' => 'Edit user', 'description' => 'Edit action and the edit form'],
            ['code' => 'user.delete', 'name' => 'Delete user', 'description' => 'Delete action (soft delete)'],
            ['code' => 'user.restore', 'name' => 'Restore user', 'description' => 'Restore action on deleted rows'],
            ['code' => 'user.export', 'name' => 'Export users', 'description' => 'Export button on the list toolbar'],
            ['code' => 'user.reset_password', 'name' => 'Reset user password', 'description' => 'Reset Password action'],
            ['code' => 'role.read', 'name' => 'View roles', 'description' => 'Roles list and the side menu item'],
            ['code' => 'role.create', 'name' => 'Create role', 'description' => 'New Role button'],
            ['code' => 'role.update', 'name' => 'Edit role', 'description' => 'Edit action on a role'],
            ['code' => 'role.delete', 'name' => 'Delete role', 'description' => 'Delete action on a role'],
            ['code' => 'role.assign_permission', 'name' => 'Assign permissions', 'description' => 'Permissions tab inside the role editor'],
            ['code' => 'permission.read', 'name' => 'View permissions', 'description' => 'Permissions list and the side menu item'],
            ['code' => 'permission.create', 'name' => 'Create permission', 'description' => 'New Permission button'],
            ['code' => 'permission.update', 'name' => 'Edit permission', 'description' => 'Edit action on a permission'],
            ['code' => 'permission.delete', 'name' => 'Delete permission', 'description' => 'Delete action on a permission'],
            ['code' => 'setting.read', 'name' => 'View settings', 'description' => 'Settings page and the side menu item'],
            ['code' => 'setting.update_appearance', 'name' => 'Change theme', 'description' => 'Saving the Appearance tab'],
            ['code' => 'setting.update_localisation', 'name' => 'Change timezone and formats', 'description' => 'Saving the Localisation tab'],
            ['code' => 'setting.update_branding', 'name' => 'Change branding', 'description' => 'Saving the Branding tab'],
            ['code' => 'setting.update_security', 'name' => 'Change security policy', 'description' => 'Saving the Security tab'],
            ['code' => 'profile.read', 'name' => 'View own profile', 'description' => 'My Profile page'],
            ['code' => 'profile.update', 'name' => 'Edit own profile', 'description' => 'Saving My Profile'],
            ['code' => 'activity-log.read', 'name' => 'View activity log', 'description' => 'Activity log page and the dashboard activity card'],
        ];
    }
}
