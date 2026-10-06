<?php

namespace Database\Factories;

use App\Models\Role;
use App\RoleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('role_????')),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'status' => RoleStatus::Active,
            'is_system' => false,
        ];
    }
}
