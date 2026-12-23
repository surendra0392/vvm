<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'company' => [
                'name' => ['string', 'Visual Vibe Media', true],
                'tagline' => ['string', config('site.tagline'), true],
                'website_url' => ['string', 'https://visualvibemedia.in/', true],
                'primary_email' => ['string', config('site.email'), true],
                'description' => ['string', null, true],
                'phone_number' => ['string', null, true],
                'whatsapp_number' => ['string', null, true],
                'office_address' => ['string', null, true],
                'business_hours' => ['string', null, true],
            ],
            'branding' => [
                'primary_logo' => ['media_asset', null, true],
                'alternate_logo' => ['media_asset', null, true],
                'footer_logo' => ['media_asset', null, true],
                'favicon' => ['media_asset', null, true],
                'default_social_image' => ['media_asset', null, true],
                'colors' => ['object', [
                    'gold' => '#D9B978', 'obsidian' => '#0E0E0E', 'ivory' => '#FAF8F3',
                    'graphite' => '#242424', 'silver' => '#A6A6A6', 'champagne' => '#E9D8B4',
                ], true],
                'typography' => ['object', ['display' => 'Montserrat', 'interface' => 'Poppins'], true],
            ],
            'social_media' => [
                'instagram' => ['string', null, true],
                'facebook' => ['string', null, true],
                'linkedin' => ['string', null, true],
                'youtube' => ['string', null, true],
                'x' => ['string', null, true],
            ],
            'website' => [
                'default_page_configuration' => ['object', null, false],
                'cta_defaults' => ['object', null, false],
                'footer_copyright' => ['string', null, true],
                'maintenance_presentation' => ['object', null, false],
                'general_display' => ['object', null, false],
            ],
            'seo' => [
                'default_title' => ['string', 'Visual Vibe Media', false],
                'default_description' => ['string', null, false],
                'default_social_metadata' => ['object', null, false],
                'allow_indexing' => ['boolean', false, false],
                'organization_structured_data' => ['object', null, false],
            ],
            'enquiries' => [
                'recipient_email' => ['string', null, false],
                'notification_preferences' => ['object', null, false],
                'default_priority' => ['string', 'normal', false],
                'public_form_configuration' => ['object', null, false],
                'consent_version' => ['string', null, false],
            ],
            'analytics' => [
                'google_analytics_measurement_id' => ['string', null, false],
                'google_tag_manager_container_id' => ['string', null, false],
                'search_console_verification' => ['string', null, false],
            ],
        ];

        foreach ($settings as $group => $entries) {
            foreach ($entries as $key => [$type, $value, $public]) {
                Setting::firstOrCreate(['group' => $group, 'key' => $key], [
                    'value_type' => $type,
                    'value' => $value,
                    'is_public' => $public,
                    'is_editable' => ! ($group === 'branding' && in_array($key, ['colors', 'typography'], true)),
                ]);
            }
        }
    }
}
