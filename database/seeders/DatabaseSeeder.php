<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\UserStatus;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingSeeder::class,
        ]);

        User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin@example.com',
                'password' => 'password',
                'country_code' => '+60',
                'country_iso' => 'MY',
                'phone_number' => '100000001',
                'role_id' => Role::query()->where('code', 'ADMIN')->firstOrFail()->id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['username' => 'test.user'],
            [
                'first_name' => 'Test',
                'last_name' => 'User',
                'email' => 'test@example.com',
                'password' => 'password',
                'country_code' => '+60',
                'country_iso' => 'MY',
                'phone_number' => '100000002',
                'role_id' => Role::query()->where('code', 'USER')->firstOrFail()->id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
    }
}
