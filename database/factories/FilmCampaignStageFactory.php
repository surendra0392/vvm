<?php

namespace Database\Factories;

use App\Models\FilmCampaign;
use App\Models\FilmCampaignStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FilmCampaignStage> */
class FilmCampaignStageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'film_campaign_id' => FilmCampaign::factory(),
            'stage_type' => 'pre_release',
            'title' => 'Development FilmCampaignStage '.fake()->unique()->numberBetween(1000, 999999),
        ];
    }
}
