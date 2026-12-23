<?php

namespace Database\Factories;

use App\Models\FaqCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FaqCategory> */
class FaqCategoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development FaqCategory '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
        ];
    }
}
