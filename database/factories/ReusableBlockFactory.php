<?php

namespace Database\Factories;

use App\Models\ReusableBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReusableBlock> */
class ReusableBlockFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development ReusableBlock '.fake()->unique()->numberBetween(1000, 999999),
            'block_key' => fake()->unique()->slug(),
            'block_type' => 'cta',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => 'draft', 'published_at' => null]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published', 'published_at' => now()->subMinute()]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => ['status' => 'published', 'published_at' => now()->addDay()]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['status' => 'archived']);
    }
}
