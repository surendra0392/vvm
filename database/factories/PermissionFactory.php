<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Permission> */
class PermissionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development Permission '.fake()->unique()->numberBetween(1000, 999999),
            'key' => 'development.'.fake()->unique()->slug(),
        ];
    }
}
