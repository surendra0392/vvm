<?php

namespace Database\Factories;

use App\Models\MediaFolder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MediaFolder> */
class MediaFolderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $suffix = Str::lower(Str::random(6));

        return [
            'name' => "Fixture Folder {$suffix}",
            'slug' => "fixture-folder-{$suffix}",
            'parent_id' => null,
            'description' => 'Isolated test media folder.',
            'sort_order' => 0,
        ];
    }
}
