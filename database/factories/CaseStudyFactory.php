<?php

namespace Database\Factories;

use App\Models\CaseStudy;
use App\Models\PortfolioProject;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CaseStudy> */
class CaseStudyFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'portfolio_project_id' => PortfolioProject::factory(),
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
