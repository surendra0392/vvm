<?php

namespace Database\Seeders;

use App\Models\MediaFolder;
use Illuminate\Database\Seeder;

class MediaFolderSeeder extends Seeder
{
    /** @var list<array{slug: string, name: string, description: string}> */
    private const array FOLDERS = [
        ['slug' => '08a-homepage', 'name' => 'Homepage Heroes', 'description' => 'Phase 08A homepage hero backgrounds'],
        ['slug' => '08b-about', 'name' => 'About Us Imagery', 'description' => 'Phase 08B About Us imagery'],
        ['slug' => '08c-services', 'name' => 'Services Overview', 'description' => 'Phase 08C services overview hero'],
        ['slug' => '08d-service-heroes', 'name' => 'Service Heroes', 'description' => 'Phase 08D individual service hero images and candidates'],
        ['slug' => '08e-service-cards', 'name' => 'Service Cards', 'description' => 'Phase 08E service card images'],
        ['slug' => '08f-industries', 'name' => 'Industries Imagery', 'description' => 'Phase 08F industry hero and card images'],
        ['slug' => '08g-film-promotions', 'name' => 'Film Promotions', 'description' => 'Phase 08G film promotions editorial artwork'],
        ['slug' => '08h-portfolio-contact', 'name' => 'Portfolio & Contact Heroes', 'description' => 'Phase 08H portfolio and contact hero images'],
        ['slug' => '08i-brand-graphics', 'name' => 'Brand Graphics', 'description' => 'Phase 08I brand graphic backgrounds'],
        ['slug' => '08j-section-backgrounds', 'name' => 'Section Backgrounds', 'description' => 'Phase 08J general section background textures'],
        ['slug' => 'general-uploads', 'name' => 'General Uploads', 'description' => 'Administrator uploaded editorial assets'],
        ['slug' => 'client-assets', 'name' => 'Client & Partner Assets', 'description' => 'Client logos, partner logos, and project imagery'],
        ['slug' => 'crm-attachments', 'name' => 'CRM Private Attachments', 'description' => 'Private enquiry attachments and commercial proposals'],
    ];

    public function run(): void
    {
        foreach (self::FOLDERS as $index => $folder) {
            MediaFolder::firstOrCreate(
                ['slug' => $folder['slug']],
                [
                    'name' => $folder['name'],
                    'description' => $folder['description'],
                    'sort_order' => $index + 1,
                ],
            );
        }
    }
}
