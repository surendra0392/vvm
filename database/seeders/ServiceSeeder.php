<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public const array SERVICES = [
        'digital-marketing' => 'Digital Marketing',
        'influencer-marketing' => 'Influencer Marketing',
        'film-entertainment-promotions' => 'Film & Entertainment Promotions',
        'video-production-content-creation' => 'Video Production & Content Creation',
        'creative-designing-branding' => 'Creative Designing & Branding',
        'performance-marketing' => 'Performance Marketing',
        'podcast-media-production' => 'Podcast & Media Production',
        'public-relations-promotions' => 'Public Relations & Promotions',
        'n-house-pr-public-relations' => 'N-HOUSE PR & PUBLIC RELATIONS',
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::SERVICES as $slug => $name) {
            $isFilm = $slug === 'film-entertainment-promotions';
            Service::withTrashed()->firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'template_key' => 'service-detail',
                'destination_type' => $isFilm ? 'dedicated_page' : 'detail',
                'destination_url' => $isFilm ? '/film-promotions' : null,
                'sort_order' => ++$order,
            ]);
        }
    }
}
