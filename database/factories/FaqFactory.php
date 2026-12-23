<?php

namespace Database\Factories;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Faq> */
class FaqFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'question' => 'Development-only fixture',
            'answer' => 'Development-only fixture',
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

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }
}
