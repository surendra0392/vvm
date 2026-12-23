<?php

namespace Database\Factories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Menu> */
class MenuFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development Menu '.fake()->unique()->numberBetween(1000, 999999),
            'menu_key' => 'dev-'.fake()->unique()->slug(),
            'location' => 'primary_header',
        ];
    }
}
