<?php

namespace Database\Factories;

use App\Models\PortfolioProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortfolioProject> */
class PortfolioProjectFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => 'Development PortfolioProject '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
            'project_type' => 'digital-marketing',
            'is_demo' => true,
        ];
    }

    public function demo(): static
    {
        return $this->state(fn (): array => ['is_demo' => true]);
    }

    public function nonDemo(): static
    {
        return $this->state(fn (): array => ['is_demo' => false]);
    }

    public function privateProject(): static
    {
        return $this->state(fn (): array => ['confidentiality_level' => 'private']);
    }

    public function confidential(): static
    {
        return $this->state(fn (): array => ['confidentiality_level' => 'confidential']);
    }

    public function publicProject(): static
    {
        return $this->state(fn (): array => ['confidentiality_level' => 'public']);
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

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
