<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\Testimonial;
use App\Models\TestimonialAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TestimonialAssignment> */
class TestimonialAssignmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'testimonial_id' => Testimonial::factory(),
            'assignable_type' => 'page',
            'assignable_id' => Page::factory(),
        ];
    }
}
