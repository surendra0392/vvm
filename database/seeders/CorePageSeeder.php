<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class CorePageSeeder extends Seeder
{
    public const array PAGES = [
        'home' => ['Home', 'home'],
        'about' => ['About Us', 'about'],
        'services' => ['Services', 'services'],
        'industries' => ['Industries', 'industries'],
        'portfolio' => ['Our Work / Portfolio', 'portfolio'],
        'film-promotions' => ['Film Promotions', 'film-promotions'],
        'contact' => ['Contact Us', 'contact'],
        'privacy-policy' => ['Privacy Policy', 'legal'],
        'terms-and-conditions' => ['Terms and Conditions', 'legal'],
    ];

    public function run(): void
    {
        foreach (self::PAGES as $slug => [$title, $type]) {
            $identity = $type === 'legal' ? ['slug' => $slug] : ['page_type' => $type];

            Page::withTrashed()->firstOrCreate($identity, [
                'slug' => $slug,
                'title' => $title,
                'page_type' => $type,
                'template_key' => $type,
            ]);
        }
    }
}
