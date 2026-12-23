<?php

namespace Database\Factories;

use App\Models\MediaAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MediaAsset> */
class MediaAssetFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'asset_key' => 'dev-'.fake()->unique()->slug(),
            'title' => 'Development MediaAsset '.fake()->unique()->numberBetween(1000, 999999),
            'original_filename' => 'development-fixture.png',
            'asset_category' => '08a-homepage',
        ];
    }

    public function pendingImport(): static
    {
        return $this->state(fn (): array => ['asset_status' => 'pending_import']);
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['asset_status' => 'active']);
    }

    public function privateAsset(): static
    {
        return $this->state(fn (): array => ['visibility' => 'private']);
    }

    public function publicAsset(): static
    {
        return $this->state(fn (): array => ['visibility' => 'public']);
    }
}
