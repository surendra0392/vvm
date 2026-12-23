<?php

namespace Database\Factories;

use App\Models\Faq;
use App\Models\FaqAssignment;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FaqAssignment> */
class FaqAssignmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'faq_id' => Faq::factory(),
            'assignable_type' => 'page',
            'assignable_id' => Page::factory(),
        ];
    }
}
