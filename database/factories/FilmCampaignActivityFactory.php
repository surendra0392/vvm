<?php

namespace Database\Factories;

use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FilmCampaignActivity> */
class FilmCampaignActivityFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'film_campaign_id' => FilmCampaign::factory(),
            'activity_type' => 'trailer_promotion',
            'title' => 'Development FilmCampaignActivity '.fake()->unique()->numberBetween(1000, 999999),
        ];
    }
}
