<?php

namespace Database\Factories;

use App\Models\FilmCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FilmCampaign> */
class FilmCampaignFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => 'Development FilmCampaign '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
            'film_title' => 'Development-only fixture',
            'is_demo' => true,
        ];
    }

    public function planned(): static
    {
        return $this->state(fn (): array => ['campaign_status' => 'planned']);
    }

    public function nonDemo(): static
    {
        return $this->state(fn (): array => ['is_demo' => false]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['campaign_status' => 'completed']);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['publication_status' => 'draft', 'published_at' => null]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['publication_status' => 'published', 'published_at' => now()->subMinute()]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => ['publication_status' => 'published', 'published_at' => now()->addDay()]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['publication_status' => 'archived']);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
