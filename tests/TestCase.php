<?php

namespace Tests;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\UserStatus;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  list<string>  $codes
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithPermissions(array $codes, array $attributes = []): User
    {
        $role = Role::factory()->create();

        $permissionIds = collect($codes)->map(function (string $code): int {
            [$resource, $action] = explode('.', $code, 2);

            return Permission::factory()->create([
                'code' => $code,
                'resource' => $resource,
                'action' => $action,
            ])->id;
        });

        $role->permissions()->sync($permissionIds);

        return User::factory()->create([
            'role_id' => $role->id,
            'status' => UserStatus::Active,
            ...$attributes,
        ]);
    }
}
