<?php

namespace Database\Factories;

use App\Models\FilmCampaign;
use App\Models\FilmCampaignMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FilmCampaignMetric> */
class FilmCampaignMetricFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'film_campaign_id' => FilmCampaign::factory(),
            'label' => 'Development-only fixture',
        ];
    }
}
