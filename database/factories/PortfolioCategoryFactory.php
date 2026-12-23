<?php

namespace Database\Factories;

use App\Models\PortfolioCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortfolioCategory> */
class PortfolioCategoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development PortfolioCategory '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
        ];
    }
}
