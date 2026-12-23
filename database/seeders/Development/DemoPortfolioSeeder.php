<?php

namespace Database\Seeders\Development;

use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\ContentRevision;
use App\Models\Industry;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\Service;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 24 synthetic demonstration portfolio projects (all flagged `is_demo = true`),
 * 16 structured case studies, and 60 project metrics with mixed confidentiality,
 * approval, and verification states for isolated development verification.
 */
class DemoPortfolioSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $actor = Admin::query()->where('email', 'demo.creative.01@vvm-demo.example.test')->first()
                ?? Admin::query()->first();

            $categories = PortfolioCategory::query()->orderBy('sort_order')->get()->values();
            $services = Service::query()->orderBy('sort_order')->get()->values();
            $industries = Industry::query()->orderBy('sort_order')->get()->values();
            $clients = Client::query()->where('slug', 'like', 'demo-client-%')->orderBy('id')->get()->values();

            $projectTypes = [
                'Digital Marketing Campaign',
                'Brand Identity & Packaging',
                'Commercial Video Production',
                'Film Promotion Campaign',
                'Creator & Influencer Activation',
                'Performance Funnel Strategy',
                'Podcast & Studio Production',
                'PR & Media Relations',
            ];

            for ($i = 1; $i <= 24; $i++) {
                $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $slug = "demo-project-{$num}";
                $existing = PortfolioProject::withTrashed()->where('slug', $slug)->first();

                if ($existing !== null) {
                    continue;
                }

                $client = $clients->isNotEmpty() ? $clients->get(($i - 1) % $clients->count()) : null;
                $typeLabel = $projectTypes[($i - 1) % count($projectTypes)];

                $confidentiality = match (true) {
                    $i <= 14 => Confidentiality::Public,
                    $i <= 19 => Confidentiality::Private,
                    default => Confidentiality::Confidential,
                };

                $status = match (true) {
                    $i <= 10 => PublicationStatus::Published,
                    $i <= 18 => PublicationStatus::Draft,
                    $i <= 21 => PublicationStatus::Archived,
                    default => PublicationStatus::Draft,
                };

                $project = PortfolioProject::create([
                    'title' => "Demo Project {$num} — {$typeLabel}",
                    'slug' => $slug,
                    'client_id' => $client?->getKey(),
                    'display_client_name' => $i <= 14 ? ($client !== null ? $client->name : "Demo Client {$num}") : null,
                    'short_description' => "Synthetic development showcase project {$num} covering {$typeLabel}. Strictly non-production demo fixture.",
                    'overview' => "Detailed synthetic overview for Demo Project {$num} demonstrating portfolio filtering, relationship resolution, and confidentiality controls.",
                    'project_type' => $typeLabel,
                    'location' => ['Mumbai', 'Bengaluru', 'Hyderabad', 'Delhi NCR'][($i - 1) % 4],
                    'project_date' => now()->subDays($i * 12)->toDateString(),
                    'started_at' => now()->subDays($i * 12 + 30)->toDateString(),
                    'completed_at' => now()->subDays($i * 12)->toDateString(),
                    'external_project_url' => $i <= 10 ? "https://demo-project-{$num}.example.test" : null,
                    'confidentiality_level' => $confidentiality,
                    'is_featured' => $i <= 6,
                    'is_demo' => true,
                    'status' => $status,
                    'published_at' => $status === PublicationStatus::Published ? now()->subDays($i) : null,
                    'sort_order' => 100 + $i,
                    'created_by_admin_id' => $actor?->getKey(),
                    'updated_by_admin_id' => $actor?->getKey(),
                ]);

                if ($status === PublicationStatus::Published && $actor !== null) {
                    $revision = ContentRevision::create([
                        'revisionable_type' => $project->getMorphClass(),
                        'revisionable_id' => $project->getKey(),
                        'version_number' => 1,
                        'snapshot' => [
                            'attributes' => [
                                'title' => $project->title,
                                'slug' => $project->slug,
                                'short_description' => $project->short_description,
                                'overview' => $project->overview,
                                'confidentiality_level' => $confidentiality->value,
                                'is_demo' => true,
                            ],
                        ],
                        'change_summary' => 'Isolated demo published-shaped revision snapshot',
                        'created_by_admin_id' => $actor->getKey(),
                    ]);

                    $project->update([
                        'published_revision_id' => $revision->getKey(),
                        'published_by_admin_id' => $actor->getKey(),
                    ]);
                }

                if ($categories->isNotEmpty()) {
                    $cat = $categories->get(($i - 1) % $categories->count());
                    if ($cat !== null) {
                        $project->categories()->syncWithoutDetaching([$cat->getKey() => ['sort_order' => 1]]);
                    }
                }
                if ($services->isNotEmpty()) {
                    $svcA = $services->get(($i - 1) % $services->count());
                    $svcB = $services->get($i % $services->count());
                    if ($svcA !== null) {
                        $pivotServices = [$svcA->getKey() => ['sort_order' => 1]];
                        if ($svcB !== null && $svcB->getKey() !== $svcA->getKey()) {
                            $pivotServices[$svcB->getKey()] = ['sort_order' => 2];
                        }
                        $project->services()->syncWithoutDetaching($pivotServices);
                    }
                }
                if ($industries->isNotEmpty()) {
                    $ind = $industries->get(($i - 1) % $industries->count());
                    if ($ind !== null) {
                        $project->industries()->syncWithoutDetaching([$ind->getKey() => ['sort_order' => 1]]);
                    }
                }

                // First 16 projects receive structured CaseStudy entries
                if ($i <= 16) {
                    $csStatus = $i <= 10 ? PublicationStatus::Published : PublicationStatus::Draft;
                    $caseStudy = CaseStudy::create([
                        'portfolio_project_id' => $project->getKey(),
                        'challenge' => "Synthetic business challenge statement for Demo Project {$num}.",
                        'objectives' => "Synthetic measurable objectives aligned with {$typeLabel}.",
                        'strategy' => "Multi-channel creative & communication framework tailored in isolated demo fixture {$num}.",
                        'execution' => "Phased asset delivery, channel orchestration, and creative QA steps for Demo Project {$num}.",
                        'outcomes' => "Observed qualitative outcome summary for isolated review of Demo Project {$num}.",
                        'conclusion' => 'Summary takeaway for case study layout verification.',
                        'status' => $csStatus,
                        'published_at' => $csStatus === PublicationStatus::Published ? now()->subDays($i) : null,
                    ]);

                    if ($csStatus === PublicationStatus::Published && $actor !== null) {
                        $csRevision = ContentRevision::create([
                            'revisionable_type' => $caseStudy->getMorphClass(),
                            'revisionable_id' => $caseStudy->getKey(),
                            'version_number' => 1,
                            'snapshot' => [
                                'attributes' => [
                                    'challenge' => $caseStudy->challenge,
                                    'objectives' => $caseStudy->objectives,
                                    'strategy' => $caseStudy->strategy,
                                    'execution' => $caseStudy->execution,
                                    'outcomes' => $caseStudy->outcomes,
                                    'conclusion' => $caseStudy->conclusion,
                                ],
                            ],
                            'change_summary' => 'Isolated demo case study snapshot',
                            'created_by_admin_id' => $actor->getKey(),
                        ]);
                        $caseStudy->update([
                            'published_revision_id' => $csRevision->getKey(),
                            'published_by_admin_id' => $actor->getKey(),
                        ]);
                    }
                }

                // 60 project metrics distributed (projects 1..20 * 3 metrics = 60)
                if ($i <= 20) {
                    $metricSpecs = [
                        ['Synthetic Reach', '240K', 240000, 'Impressions', VerificationStatus::Verified, true],
                        ['Engagement Uplift', '+34%', 34, '%', $i % 3 === 0 ? VerificationStatus::Pending : VerificationStatus::Verified, $i <= 14],
                        ['Internal Cost Benchmark', '0', 0, 'INR', VerificationStatus::Rejected, false],
                    ];

                    foreach ($metricSpecs as $mIdx => [$label, $display, $numVal, $unit, $vStatus, $isPublic]) {
                        ProjectMetric::create([
                            'portfolio_project_id' => $project->getKey(),
                            'label' => $label,
                            'numeric_value' => $numVal,
                            'display_value' => $display,
                            'unit' => $unit,
                            'measurement_period' => 'Q4 Demo Fixture',
                            'source_description' => 'Synthetic analytics fixture — non-production data.',
                            'verification_status' => $vStatus,
                            'verified_at' => $vStatus === VerificationStatus::Verified ? now()->subDays(3) : null,
                            'verified_by_admin_id' => $vStatus === VerificationStatus::Verified ? $actor?->getKey() : null,
                            'is_public' => $isPublic,
                            'sort_order' => $mIdx + 1,
                        ]);
                    }
                }
            }
        });
    }
}
