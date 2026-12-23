<?php

namespace Database\Seeders\Development;

use App\Enums\RecordStatus;
use App\Models\Client;
use App\Models\Industry;
use App\Models\Partner;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 18 synthetic demonstration clients across all 6 industries and 8 synthetic partners.
 */
class DemoClientsAndPartnersSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $industries = Industry::query()->orderBy('sort_order')->get()->values();

            $sectors = [
                'Entertainment Studio',
                'Realty Group',
                'Apparel Label',
                'Hospitality House',
                'Enterprise Advisory',
                'Consumer D2C',
            ];

            for ($i = 1; $i <= 18; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $industry = $industries->isNotEmpty() ? $industries->get(($i - 1) % $industries->count()) : null;
                $sectorLabel = $sectors[($i - 1) % count($sectors)];
                $isPublic = $i <= 12;
                $logoApproved = $i <= 10;
                $status = $i <= 15 ? RecordStatus::Active : RecordStatus::Inactive;

                Client::withTrashed()->firstOrCreate(
                    ['slug' => "demo-client-{$num}"],
                    [
                        'name' => "Demo Client — {$sectorLabel} {$num}",
                        'short_description' => "Synthetic development client profile {$num} for isolated visual & CRM verification.",
                        'industry_id' => $industry?->getKey(),
                        'website_url' => "https://demo-client-{$num}.example.test",
                        'location' => ['Mumbai', 'Bengaluru', 'Hyderabad', 'Delhi NCR', 'Chennai', 'Pune'][($i - 1) % 6],
                        'is_featured' => $i <= 6,
                        'is_public' => $isPublic,
                        'logo_publication_approved_at' => $logoApproved ? now()->subDays(15) : null,
                        'sort_order' => 100 + $i,
                        'status' => $status,
                    ],
                );
            }

            $partnerTypes = [
                'creative-production' => 'Creative Production',
                'digital-media' => 'Digital Media',
                'promotional-collaboration' => 'Promotional Collaboration',
                'photography' => 'Photography',
                'video-production' => 'Video Production',
                'entertainment-publicity' => 'Entertainment Publicity',
                'influencer-coordination' => 'Influencer Coordination',
                'business-collaboration' => 'Business Collaboration',
            ];

            $pIdx = 0;
            foreach ($partnerTypes as $slugSuffix => $typeLabel) {
                $pIdx++;
                $num = str_pad((string) $pIdx, 2, '0', STR_PAD_LEFT);
                Partner::withTrashed()->firstOrCreate(
                    ['slug' => "demo-partner-{$num}"],
                    [
                        'name' => "Demo Partner — {$typeLabel} {$num}",
                        'partner_type' => $slugSuffix,
                        'description' => "Synthetic development partner ({$typeLabel}) strictly for isolated environment testing.",
                        'website_url' => "https://demo-partner-{$num}.example.test",
                        'is_featured' => $pIdx <= 4,
                        'is_public' => $pIdx <= 6,
                        'logo_publication_approved_at' => $pIdx <= 5 ? now()->subDays(10) : null,
                        'sort_order' => 100 + $pIdx,
                        'status' => $pIdx <= 7 ? RecordStatus::Active : RecordStatus::Inactive,
                    ],
                );
            }
        });
    }
}
