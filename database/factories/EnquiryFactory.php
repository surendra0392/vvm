<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Enquiry> */
class EnquiryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_reference' => 'DEV-'.Str::ulid(),
            'full_name' => 'Development Contact',
            'email' => fake()->unique()->safeEmail(),
            'message' => 'Development-only enquiry fixture.',
        ];
    }

    public function newLead(): static
    {
        return $this->state(fn (): array => ['status' => 'new']);
    }

    public function assigned(): static
    {
        return $this->state(fn (): array => ['assigned_admin_id' => Admin::factory()]);
    }

    public function qualified(): static
    {
        return $this->state(fn (): array => ['status' => 'qualified', 'qualified_at' => now()]);
    }

    public function won(): static
    {
        return $this->state(fn (): array => ['status' => 'won', 'closed_at' => now()]);
    }

    public function lost(): static
    {
        return $this->state(fn (): array => ['status' => 'lost', 'closed_at' => now()]);
    }

    public function filmPromotion(): static
    {
        return $this->state(fn (): array => ['enquiry_type' => 'film_promotion']);
    }
}
