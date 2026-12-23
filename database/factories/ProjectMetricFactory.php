<?php

namespace Database\Factories;

use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProjectMetric> */
class ProjectMetricFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'portfolio_project_id' => PortfolioProject::factory(),
            'label' => 'Development-only fixture',
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => 'verified',
            'verified_at' => now()->subDay(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'verification_status' => 'pending',
            'verified_at' => null,
        ]);
    }

    public function publicMetric(): static
    {
        return $this->state(fn (): array => ['is_public' => true]);
    }

    public function privateMetric(): static
    {
        return $this->state(fn (): array => ['is_public' => false]);
    }
}
