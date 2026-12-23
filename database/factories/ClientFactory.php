<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Client> */
class ClientFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development Client '.fake()->unique()->numberBetween(1000, 999999),
            'slug' => fake()->unique()->slug(),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => 'active']);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => 'inactive']);
    }

    public function publicApproved(): static
    {
        return $this->state(fn (): array => [
            'is_public' => true,
            'logo_publication_approved_at' => now()->subDay(),
            'status' => 'active',
        ]);
    }

    public function privateClient(): static
    {
        return $this->state(fn (): array => [
            'is_public' => false,
            'logo_publication_approved_at' => null,
        ]);
    }
}
