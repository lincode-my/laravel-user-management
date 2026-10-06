<?php

namespace Database\Factories;

use App\Models\Permission;
use App\PermissionStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $action = fake()->unique()->lexify('act????');

        return [
            'code' => 'resource.'.$action,
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'resource' => 'resource',
            'action' => $action,
            'status' => PermissionStatus::Active,
            'is_system' => false,
        ];
    }
}
