<?php

namespace Database\Factories;

use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MediaAssignment> */
class MediaAssignmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'media_asset_id' => MediaAsset::factory(),
            'assignable_type' => 'page',
            'assignable_id' => Page::factory(),
            'collection_key' => 'gallery',
        ];
    }
}
