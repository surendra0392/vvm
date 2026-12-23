<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EnquiryFollowUp> */
class EnquiryFollowUpFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'title' => 'Development EnquiryFollowUp '.fake()->unique()->numberBetween(1000, 999999),
            'due_at' => now()->addDay(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => 'pending', 'completed_at' => null]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => 'completed', 'completed_at' => now()]);
    }
}
