<?php

namespace Database\Seeders;

use App\Models\PortfolioCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PortfolioCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Digital Marketing', 'Branding', 'Video Production', 'Film Promotions', 'Influencer Campaigns', 'Public Relations', 'Performance Marketing'] as $index => $name) {
            PortfolioCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $index + 1]);
        }
    }
}
