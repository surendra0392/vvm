<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PageSection> */
class PageSectionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'section_key' => fake()->unique()->slug(),
            'section_type' => 'introduction',
            'internal_label' => 'Development section',
        ];
    }
}
