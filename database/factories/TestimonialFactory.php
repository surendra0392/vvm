<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Testimonial> */
class TestimonialFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'author_name' => 'Development author',
            'testimonial' => 'Development-only feedback fixture.',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['approval_status' => 'approved', 'publication_permission_at' => now()]);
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
