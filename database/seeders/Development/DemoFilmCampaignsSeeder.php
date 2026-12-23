<?php

namespace Database\Seeders\Development;

use App\Enums\ActivityType;
use App\Enums\CampaignStage;
use App\Enums\CampaignStatus;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Enums\WorkStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\FilmCampaignStage;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 12 synthetic film campaigns (is_demo = true), 36 lifecycle stages,
 * 90 stage-consistent campaign activities, and 24 campaign metrics.
 */
class DemoFilmCampaignsSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $actor = Admin::query()->where('email', 'demo.film.01@vvm-demo.example.test')->first()
                ?? Admin::query()->first();

            $clients = Client::query()->where('slug', 'like', 'demo-client-%')->orderBy('id')->get()->values();
            $projects = PortfolioProject::query()->where('slug', 'like', 'demo-project-%')->orderBy('id')->get()->values();
            $filmService = Service::query()->where('slug', 'film-entertainment-promotions')->first();
            $digitalService = Service::query()->where('slug', 'digital-marketing')->first();

            $statuses = [
                CampaignStatus::Completed,
                CampaignStatus::Completed,
                CampaignStatus::InProgress,
                CampaignStatus::InProgress,
                CampaignStatus::InProgress,
                CampaignStatus::Planned,
                CampaignStatus::Planned,
                CampaignStatus::Completed,
                CampaignStatus::InProgress,
                CampaignStatus::Cancelled,
                CampaignStatus::Archived,
                CampaignStatus::Planned,
            ];

            $stageActivities = [
                CampaignStage::PreRelease->value => [
                    ActivityType::FirstLookLaunch,
                    ActivityType::PosterLaunch,
                    ActivityType::TeaserPromotion,
                    ActivityType::SocialMediaCampaign,
                ],
                CampaignStage::TheatricalRelease->value => [
                    ActivityType::TrailerPromotion,
                    ActivityType::PremiereEvent,
                    ActivityType::CelebrityCollaboration,
                ],
                CampaignStage::PostRelease->value => [
                    ActivityType::MediaInterview,
                    ActivityType::AudienceReactionCampaign,
                    ActivityType::PostReleasePromotion,
                ],
            ];

            $activityCount = 0;

            for ($i = 1; $i <= 12; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $slug = "demo-film-campaign-{$num}";
                if (FilmCampaign::withTrashed()->where('slug', $slug)->exists()) {
                    continue;
                }

                $cStatus = $statuses[$i - 1];
                $pubStatus = $i <= 5 ? PublicationStatus::Published : ($i >= 11 ? PublicationStatus::Archived : PublicationStatus::Draft);
                $client = $clients->isNotEmpty() ? $clients->get(($i - 1) % $clients->count()) : null;
                $project = $projects->isNotEmpty() ? $projects->get(($i - 1) % $projects->count()) : null;

                $campaign = FilmCampaign::create([
                    'title' => "Demo Film Campaign {$num}",
                    'slug' => $slug,
                    'film_title' => "Demo Feature Film {$num}",
                    'production_house' => "Demo Banner Studios {$num}",
                    'client_id' => $client?->getKey(),
                    'portfolio_project_id' => $project?->getKey(),
                    'language' => ['Hindi', 'Telugu', 'Tamil', 'Malayalam'][($i - 1) % 4],
                    'genre' => ['Drama', 'Thriller', 'Action', 'Documentary'][($i - 1) % 4],
                    'release_date' => now()->addDays(($i - 6) * 20)->toDateString(),
                    'campaign_start_date' => now()->subDays(45)->toDateString(),
                    'campaign_end_date' => now()->addDays(45)->toDateString(),
                    'campaign_overview' => "Synthetic three-stage release promotional campaign {$num} for isolated QA verification.",
                    'campaign_objectives' => 'Test lifecycle staging, confidentiality boundaries, and stage-to-activity ownership integrity.',
                    'distribution_notes' => 'Internal demo note — never intended for public serialization.',
                    'campaign_status' => $cStatus,
                    'publication_status' => $pubStatus,
                    'published_at' => $pubStatus === PublicationStatus::Published ? now()->subDays(2) : null,
                    'is_featured' => $i <= 3,
                    'is_demo' => true,
                    'sort_order' => 100 + $i,
                    'created_by_admin_id' => $actor?->getKey(),
                    'updated_by_admin_id' => $actor?->getKey(),
                ]);

                if ($pubStatus === PublicationStatus::Published && $actor !== null) {
                    $rev = ContentRevision::create([
                        'revisionable_type' => $campaign->getMorphClass(),
                        'revisionable_id' => $campaign->getKey(),
                        'version_number' => 1,
                        'snapshot' => [
                            'attributes' => [
                                'title' => $campaign->title,
                                'film_title' => $campaign->film_title,
                                'is_demo' => true,
                            ],
                        ],
                        'change_summary' => 'Isolated demo film campaign revision',
                        'created_by_admin_id' => $actor->getKey(),
                    ]);
                    $campaign->update([
                        'published_revision_id' => $rev->getKey(),
                        'published_by_admin_id' => $actor->getKey(),
                    ]);
                }

                $serviceIds = array_values(array_filter([
                    $filmService?->getKey(),
                    $digitalService?->getKey(),
                ]));
                if ($serviceIds !== []) {
                    $campaign->services()->syncWithoutDetaching($serviceIds);
                }

                $stages = [
                    [CampaignStage::PreRelease, 'Pre-Release Campaign', -45, -7, 1],
                    [CampaignStage::TheatricalRelease, 'Theatrical Release Window', -6, 14, 2],
                    [CampaignStage::PostRelease, 'Post-Release Sustenance', 15, 45, 3],
                ];

                foreach ($stages as [$stageEnum, $stageTitle, $startOffset, $endOffset, $sOrder]) {
                    $stageStatus = $cStatus === CampaignStatus::Completed
                        ? WorkStatus::Completed
                        : ($sOrder === 1 ? WorkStatus::InProgress : WorkStatus::Planned);

                    $stage = FilmCampaignStage::create([
                        'film_campaign_id' => $campaign->getKey(),
                        'stage_type' => $stageEnum,
                        'title' => $stageTitle,
                        'description' => "Synthetic lifecycle stage ({$stageEnum->value}) for campaign {$num}.",
                        'start_date' => now()->addDays($startOffset)->toDateString(),
                        'end_date' => now()->addDays($endOffset)->toDateString(),
                        'status' => $stageStatus,
                        'sort_order' => $sOrder,
                    ]);

                    // Distribute 90 activities cleanly (3 + 3 + 2 on first 6 campaigns, 3 + 2 + 2 on next 6 = 48 + 42 = 90)
                    $pool = $stageActivities[$stageEnum->value];
                    $countForStage = ($sOrder === 1 || ($i <= 6 && $sOrder === 2)) ? 3 : 2;

                    for ($a = 0; $a < $countForStage; $a++) {
                        $activityCount++;
                        $actType = $pool[$a % count($pool)];
                        FilmCampaignActivity::create([
                            'film_campaign_id' => $campaign->getKey(),
                            'film_campaign_stage_id' => $stage->getKey(),
                            'activity_type' => $actType,
                            'title' => "Demo Activity {$activityCount}: ".str_replace('_', ' ', ucfirst($actType->value)),
                            'description' => 'Synthetic film promotion activity owned cleanly by parent campaign and matching stage.',
                            'scheduled_at' => now()->addDays($startOffset + $a * 3),
                            'completed_at' => $stageStatus === WorkStatus::Completed ? now()->subDay() : null,
                            'status' => $stageStatus,
                            'external_url' => $a === 0 ? "https://demo-coverage-{$activityCount}.example.test" : null,
                            'is_public' => $pubStatus === PublicationStatus::Published && $a === 0,
                            'sort_order' => $a + 1,
                        ]);
                    }
                }

                // 24 campaign metrics (2 per campaign)
                FilmCampaignMetric::create([
                    'film_campaign_id' => $campaign->getKey(),
                    'label' => 'Synthetic Trailer Reach',
                    'numeric_value' => 1200000 + ($i * 50000),
                    'display_value' => '1.2M+',
                    'unit' => 'Views',
                    'measurement_period' => 'Pre-Release Demo Window',
                    'source_description' => 'Synthetic campaign telemetry fixture.',
                    'verification_status' => $i <= 8 ? VerificationStatus::Verified : VerificationStatus::Pending,
                    'verified_at' => $i <= 8 ? now()->subDay() : null,
                    'verified_by_admin_id' => $i <= 8 ? $actor?->getKey() : null,
                    'is_public' => $i <= 6,
                    'sort_order' => 1,
                ]);

                FilmCampaignMetric::create([
                    'film_campaign_id' => $campaign->getKey(),
                    'label' => 'Press & Media Mentions',
                    'numeric_value' => 15 + $i,
                    'display_value' => (string) (15 + $i),
                    'unit' => 'Outlets',
                    'measurement_period' => 'Release Week Demo Window',
                    'source_description' => 'Synthetic publicity log fixture.',
                    'verification_status' => VerificationStatus::Pending,
                    'is_public' => false,
                    'sort_order' => 2,
                ]);
            }
        });
    }
}
