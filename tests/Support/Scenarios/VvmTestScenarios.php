<?php

namespace Tests\Support\Scenarios;

use App\Enums\ActivityType;
use App\Enums\AssetStatus;
use App\Enums\CampaignStage;
use App\Enums\CampaignStatus;
use App\Enums\Confidentiality;
use App\Enums\EnquiryType;
use App\Enums\VerificationStatus;
use App\Enums\Visibility;
use App\Enums\WorkStatus;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignStage;
use App\Models\FilmEnquiryDetail;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\Service;
use App\Services\Crm\PublicEnquirySubmissionService;
use App\Services\Editorial\PublicationService;
use Illuminate\Support\Str;

/**
 * Deterministic isolated Layer 3 test scenario builders for cross-module automated testing.
 */
final class VvmTestScenarios
{
    public static function adminForRole(string $roleSlug, bool $withConfirmed2fa = true): Admin
    {
        $factory = Admin::factory()->active()->forRole($roleSlug);
        if ($withConfirmed2fa) {
            $factory = $factory->confirmedTwoFactor();
        }

        $admin = $factory->create();
        $admin->forceFill(['password_changed_at' => now()->subMinute()])->save();

        return $admin->fresh() ?? $admin;
    }

    public static function publishedService(Admin $actor, string $slug = 'digital-marketing'): Service
    {
        $service = Service::query()->where('slug', $slug)->first()
            ?? Service::factory()->create(['slug' => $slug]);

        /** @var Service $published */
        $published = app(PublicationService::class)->publish($service, $actor, null, true);

        return $published;
    }

    public static function publishedIndustry(Admin $actor, string $slug = 'real-estate'): Industry
    {
        $industry = Industry::query()->where('slug', $slug)->first()
            ?? Industry::factory()->create(['slug' => $slug]);

        /** @var Industry $published */
        $published = app(PublicationService::class)->publish($industry, $actor, null, true);

        return $published;
    }

    public static function publishedPage(Admin $actor, string $slug): Page
    {
        $page = Page::query()->where('slug', $slug)->firstOrFail();

        /** @var Page $published */
        $published = app(PublicationService::class)->publish($page, $actor, null, true);

        return $published;
    }

    public static function publishedPortfolioWithCaseStudy(
        Admin $actor,
        bool $withVerifiedMetric = true,
        Confidentiality $confidentiality = Confidentiality::Public,
    ): PortfolioProject {
        $client = Client::factory()->publicApproved()->create([
            'name' => 'Fixture Approved Client '.Str::upper(Str::random(4)),
        ]);

        $project = PortfolioProject::factory()->nonDemo()->create([
            'title' => 'Fixture Showcase Project '.Str::upper(Str::random(4)),
            'client_id' => $client->getKey(),
            'display_client_name' => $confidentiality === Confidentiality::Public ? $client->name : null,
            'confidentiality_level' => Confidentiality::Public,
            'is_featured' => true,
            'created_by_admin_id' => $actor->getKey(),
            'updated_by_admin_id' => $actor->getKey(),
        ]);

        if ($category = PortfolioCategory::query()->first()) {
            $project->categories()->sync([$category->getKey() => ['sort_order' => 1]]);
        }
        if ($service = Service::query()->where('slug', 'digital-marketing')->first()) {
            $project->services()->sync([$service->getKey() => ['sort_order' => 1]]);
        }
        if ($industry = Industry::query()->where('slug', 'real-estate')->first()) {
            $project->industries()->sync([$industry->getKey() => ['sort_order' => 1]]);
        }

        /** @var PortfolioProject $publishedProject */
        $publishedProject = app(PublicationService::class)->publish($project, $actor, null, true);

        $caseStudy = CaseStudy::factory()->create([
            'portfolio_project_id' => $publishedProject->getKey(),
            'challenge' => 'Isolated scenario challenge statement.',
            'objectives' => 'Isolated scenario objective.',
            'strategy' => 'Isolated scenario strategy.',
            'execution' => 'Isolated scenario execution.',
            'outcomes' => 'Isolated scenario qualitative outcome.',
        ]);

        app(PublicationService::class)->publish($caseStudy, $actor, null, true);

        if ($withVerifiedMetric) {
            ProjectMetric::factory()->verified()->publicMetric()->create([
                'portfolio_project_id' => $publishedProject->getKey(),
                'label' => 'Verified Impressions',
                'numeric_value' => 125000,
                'display_value' => '125K',
                'unit' => 'Views',
                'measurement_period' => 'Test Window Q1',
                'verification_status' => VerificationStatus::Verified,
                'verified_by_admin_id' => $actor->getKey(),
            ]);
        }

        if ($confidentiality !== Confidentiality::Public) {
            $publishedProject->update(['confidentiality_level' => $confidentiality]);
        }

        return $publishedProject->fresh() ?? $publishedProject;
    }

    public static function publishedFilmCampaignLifecycle(
        Admin $actor,
        CampaignStatus $status = CampaignStatus::InProgress,
    ): FilmCampaign {
        $campaign = FilmCampaign::factory()->nonDemo()->create([
            'title' => 'Fixture Film Campaign '.Str::upper(Str::random(4)),
            'film_title' => 'Fixture Feature Title',
            'campaign_status' => $status,
            'created_by_admin_id' => $actor->getKey(),
            'updated_by_admin_id' => $actor->getKey(),
        ]);

        /** @var FilmCampaign $published */
        $published = app(PublicationService::class)->publish($campaign, $actor, null, true);

        foreach ([CampaignStage::PreRelease, CampaignStage::TheatricalRelease, CampaignStage::PostRelease] as $idx => $stageEnum) {
            $stage = FilmCampaignStage::create([
                'film_campaign_id' => $published->getKey(),
                'stage_type' => $stageEnum,
                'title' => $stageEnum->name,
                'status' => WorkStatus::InProgress,
                'sort_order' => $idx + 1,
            ]);

            FilmCampaignActivity::create([
                'film_campaign_id' => $published->getKey(),
                'film_campaign_stage_id' => $stage->getKey(),
                'activity_type' => ActivityType::SocialMediaCampaign,
                'title' => "Fixture activity {$stageEnum->value}",
                'status' => WorkStatus::InProgress,
                'is_public' => true,
                'sort_order' => 1,
            ]);
        }

        return $published->fresh() ?? $published;
    }

    public static function submittedEnquiry(
        EnquiryType $type = EnquiryType::Service,
        ?Service $service = null,
        ?Industry $industry = null,
    ): Enquiry {
        $submission = app(PublicEnquirySubmissionService::class);
        $serviceId = $type === EnquiryType::Service ? ($service?->getKey() ?? Service::query()->value('id')) : null;

        $enquiry = Enquiry::create([
            'enquiry_reference' => $submission->generateUniqueReference(),
            'enquiry_type' => $type,
            'full_name' => 'Fixture Visitor '.Str::upper(Str::random(3)),
            'email' => 'fixture-'.Str::lower(Str::random(8)).'@example.test',
            'service_id' => $serviceId,
            'industry_id' => $industry?->getKey(),
            'message' => 'Automated isolated enquiry scenario fixture.',
            'privacy_consent_at' => now(),
            'consent_version' => 'v-test',
            'last_activity_at' => now(),
        ]);

        if ($type === EnquiryType::FilmPromotion) {
            FilmEnquiryDetail::create([
                'enquiry_id' => $enquiry->getKey(),
                'film_title' => 'Fixture Enquiry Film',
                'language' => 'Hindi',
                'release_type' => 'theatrical',
                'selected_stages' => ['pre_release', 'theatrical_release'],
            ]);
        }

        return $enquiry->fresh() ?? $enquiry;
    }

    public static function verifiedPublicMedia(string $key = '08e-service-cards-f33aa1950b0cb2c3'): MediaAsset
    {
        $asset = MediaAsset::query()->where('asset_key', $key)->first()
            ?? MediaAsset::factory()->active()->publicAsset()->create(['asset_key' => $key]);

        $asset->update([
            'asset_status' => AssetStatus::Active,
            'visibility' => Visibility::Public,
            'conversion_status' => 'ready',
        ]);

        return $asset;
    }

    public static function activatePublicMediaForTests(bool $includePortfolioAndFilmHero = false): void
    {
        $query = MediaAsset::query();

        if (! $includePortfolioAndFilmHero) {
            $query->whereNotIn('asset_key', ['08g-02', '08g-03', '08g-04', '08g-05', '08g-06', '08h-02']);
        }

        $query->update([
            'asset_status' => AssetStatus::Active->value,
            'visibility' => Visibility::Public->value,
            'conversion_status' => 'ready',
        ]);
    }
}
