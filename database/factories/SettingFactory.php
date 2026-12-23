<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Setting> */
class SettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'group' => 'website',
            'key' => fake()->unique()->slug(),
            'value' => 'Development fixture',
            'value_type' => 'string',
        ];
    }
}
