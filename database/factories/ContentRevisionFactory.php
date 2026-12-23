<?php

namespace Database\Factories;

use App\Models\ContentRevision;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContentRevision> */
class ContentRevisionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'revisionable_type' => 'page',
            'revisionable_id' => Page::factory(),
            'version_number' => 1,
            'snapshot' => ['attributes' => ['title' => 'Development revision']],
        ];
    }
}
