<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development Role '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
        ];
    }
}
