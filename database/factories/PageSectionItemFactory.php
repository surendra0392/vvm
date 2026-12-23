<?php

namespace Database\Factories;

use App\Models\PageSection;
use App\Models\PageSectionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PageSectionItem> */
class PageSectionItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'page_section_id' => PageSection::factory(),
            'item_type' => 'text',
            'title' => 'Development item',
        ];
    }
}
