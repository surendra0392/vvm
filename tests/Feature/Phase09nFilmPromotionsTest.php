<?php

use App\Enums\ActivityType;
use App\Enums\MediaCollection;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Role;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FilmPromotionsPageSeeder;
use Database\Seeders\HomepageSeeder;
use Database\Seeders\PortfolioPageSeeder;
use Database\Seeders\PublicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(HomepageSeeder::class);
    $this->seed(PublicCatalogSeeder::class);
    $this->seed(PortfolioPageSeeder::class);
    $this->seed(FilmPromotionsPageSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createPngFixtureForPhase09n(int $width = 160, int $height = 100): string
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09n_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

function attachAndPublishAssetForPhase09n(MediaAsset $asset, int $width = 160, int $height = 100): MediaAsset
{
    $mediaService = app(MediaService::class);
    $tmp = createPngFixtureForPhase09n($width, $height);

    $asset->clearMediaCollection('original');
    $asset->addMedia($tmp)
        ->preservingOriginal()
        ->usingFileName("{$asset->asset_key}.png")
        ->toMediaCollection('original', 'local');

    $asset->forceFill([
        'asset_status' => 'active',
        'visibility' => Visibility::Public,
        'conversion_status' => 'ready',
        'width' => $width,
        'height' => $height,
    ])->save();

    $mediaService->publishDeliveryCopy($asset);
    @unlink($tmp);

    return $asset->fresh() ?? $asset;
}

function publishSeededMediaForPhase09n(array $assetKeys, iterable $models = []): void
{
    $ids = [];
    foreach ($models as $model) {
        if (method_exists($model, 'mediaAssignments')) {
            foreach ($model->mediaAssignments()->pluck('media_asset_id')->all() as $id) {
                $ids[] = (int) $id;
            }
        }
        if (method_exists($model, 'sections')) {
            foreach ($model->sections()->with(['items.mediaAssignments', 'mediaAssignments'])->get() as $sec) {
                foreach ($sec->mediaAssignments as $ma) {
                    $ids[] = (int) $ma->media_asset_id;
                }
                foreach ($sec->items as $item) {
                    foreach ($item->mediaAssignments as $ma) {
                        $ids[] = (int) $ma->media_asset_id;
                    }
                }
            }
        }
    }

    $assets = MediaAsset::query()
        ->whereIn('asset_key', $assetKeys)
        ->when($ids !== [], fn ($q) => $q->orWhereIn('id', array_values(array_unique($ids))))
        ->get();

    foreach ($assets as $asset) {
        attachAndPublishAssetForPhase09n($asset);
    }
}

it('seeds Film Promotions sections and draft FAQs idempotently while keeping drafts, private 08G assets, and zero fake campaigns isolated', function () {
    $filmPage = Page::query()->where('slug', 'film-promotions')->firstOrFail();

    expect($filmPage->status)->toBe(PublicationStatus::Draft)
        ->and($filmPage->sections()->count())->toBe(12)
        ->and($filmPage->faqAssignments()->count())->toBe(8)
        ->and(FilmCampaign::count())->toBe(0);

    // Confirm seeded 08G assets remain untouched (private by default in fresh test baseline) until approved.
    foreach ([
        '08g-film-promotions-30a6b21ec77a692f',
        '08g-film-promotions-c60d1691dc33647a',
        '08g-film-promotions-1b475f1c3ecd6806',
        '08g-film-promotions-e56f7cf09d550043',
        '08g-film-promotions-a690b6c31fbf3464',
        '08g-film-promotions-6a2d44b8b706076a',
    ] as $privKey) {
        expect(MediaAsset::where('asset_key', $privKey)->firstOrFail()->visibility)->toBe(Visibility::Private);
    }

    // Admin edit on Film Promotions section must survive a re-seed.
    $intro = $filmPage->sections()->where('section_key', 'film-marketing-introduction')->firstOrFail();
    $intro->update(['heading' => 'Admin Custom Entertainment Heading']);

    $this->seed(FilmPromotionsPageSeeder::class);

    expect($filmPage->fresh()->sections()->count())->toBe(12)
        ->and($intro->fresh()->heading)->toBe('Admin Custom Entertainment Heading')
        ->and(Faq::whereHas('faqCategory', fn ($q) => $q->where('slug', 'film-promotions'))->count())->toBe(8)
        ->and(Faq::whereHas('faqCategory', fn ($q) => $q->where('slug', 'film-promotions'))->where('status', PublicationStatus::Draft)->count())->toBe(8)
        ->and(FilmCampaign::count())->toBe(0);
});

it('serves /film-promotions cleanly, redirects /services/film-entertainment-promotions with 301, keeps /industries/film-entertainment distinct, and hides drafts publicly', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);
    $services = Service::all();
    $industries = Industry::all();

    publishSeededMediaForPhase09n([], [...$services, ...$industries]);
    foreach ($services as $service) {
        $publisher->publish($service, $super, null, true);
    }
    foreach ($industries as $industry) {
        $publisher->publish($industry, $super, null, true);
    }

    // Service detail slug redirects canonically (301) to dedicated /film-promotions rather than duplicating content.
    $this->get('/services/film-entertainment-promotions')
        ->assertStatus(301)
        ->assertRedirect('/film-promotions');

    // Film & Entertainment industry page remains distinct on /industries/film-entertainment.
    $this->get('/industries/film-entertainment')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/industries/show')
            ->where('industryDetail.industry.slug', 'film-entertainment'));

    // While pages.slug=film-promotions is draft, /film-promotions renders safe launch fallback without exposing draft sections or private 08G media.
    $res = $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/film-promotions/index')
            ->where('headerVariant', 'solid')
            ->where('filmPromotions.is_published', false)
            ->where('filmPromotions.has_hero', false)
            ->where('filmPromotions.sections', [])
            ->has('filmPromotions.related_services', 8)
            ->where('filmPromotions.featured_campaigns', [])
            ->where('filmPromotions.faqs', [])
            ->where('filmPromotions.contextual_cta.intended_href', '/contact?type=film_promotion&service=film-entertainment-promotions')
            ->where('filmPromotions.contextual_cta.href', '/contact?type=film_promotion&service=film-entertainment-promotions')
            ->where('seo.canonical', 'https://visualvibemedia.in/film-promotions'));

    expect($res->getContent())
        ->not->toContain('08g-film-promotions-c60d1691dc33647a')
        ->not->toContain('What stages of film promotion can Visual Vibe Media support?');
});

it('renders the full 12-section published Film Promotions composition with 08G assets, lifecycle, related services, published FAQs, and Service JSON-LD', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    $services = Service::all();
    $industries = Industry::all();
    publishSeededMediaForPhase09n([
        '08g-film-promotions-30a6b21ec77a692f',
        '08g-film-promotions-c60d1691dc33647a',
        '08g-film-promotions-1b475f1c3ecd6806',
        '08g-film-promotions-e56f7cf09d550043',
        '08g-film-promotions-a690b6c31fbf3464',
        '08g-film-promotions-6a2d44b8b706076a',
        '08j-section-backgrounds-c5b2229e8ed07072',
    ], [...$services, ...$industries]);

    foreach ($services as $service) {
        $publisher->publish($service, $super, null, true);
    }
    foreach ($industries as $industry) {
        $publisher->publish($industry, $super, null, true);
    }

    // Publish only 6 of the 8 FAQs to verify draft FAQs never leak publicly.
    $filmFaqs = Faq::query()->whereHas('faqCategory', fn ($q) => $q->where('slug', 'film-promotions'))->ordered()->get();
    foreach ($filmFaqs->take(6) as $faq) {
        $publisher->publish($faq, $super, null, true);
    }

    $filmPage = Page::query()->where('slug', 'film-promotions')->firstOrFail();
    $publisher->publish($filmPage, $super, null, true);

    $res = $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/film-promotions/index')
            ->where('headerVariant', 'transparent')
            ->where('filmPromotions.is_published', true)
            ->where('filmPromotions.has_hero', true)
            ->has('filmPromotions.sections', 12)
            ->where('filmPromotions.sections.0.section_key', 'film-promotions-hero')
            ->where('filmPromotions.sections.0.media.hero.0.src', fn (string $u): bool => str_ends_with($u, '.webp') || str_contains($u, '/conversions/'))
            ->where('filmPromotions.sections.0.config.secondary_cta.href', '/film-promotions#film-lifecycle-overview')
            ->where('filmPromotions.sections.2.items.0.config.stage_key', 'pre_release')
            ->where('filmPromotions.sections.2.items.1.config.stage_key', 'theatrical_release')
            ->where('filmPromotions.sections.2.items.2.config.stage_key', 'post_release')
            ->where('filmPromotions.sections.3.media.featured.0.id', MediaAsset::where('asset_key', '08g-film-promotions-c60d1691dc33647a')->value('id'))
            ->where('filmPromotions.sections.4.media.featured.0.id', MediaAsset::where('asset_key', '08g-film-promotions-1b475f1c3ecd6806')->value('id'))
            ->where('filmPromotions.sections.5.media.featured.0.id', MediaAsset::where('asset_key', '08g-film-promotions-e56f7cf09d550043')->value('id'))
            ->where('filmPromotions.sections.6.media.featured.0.id', MediaAsset::where('asset_key', '08g-film-promotions-a690b6c31fbf3464')->value('id'))
            ->where('filmPromotions.sections.7.media.featured.0.id', MediaAsset::where('asset_key', '08g-film-promotions-6a2d44b8b706076a')->value('id'))
            ->has('filmPromotions.related_services', 8)
            ->where('filmPromotions.related_services.7.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->has('filmPromotions.faqs', 6)
            ->where('filmPromotions.json_ld.0.@type', 'BreadcrumbList')
            ->where('filmPromotions.json_ld.1.@type', 'Service')
            ->where('filmPromotions.json_ld.2.@type', 'FAQPage'));

    expect($res->getContent())
        ->not->toContain('How much does a film promotion campaign cost?')
        ->not->toContain('Can you guarantee ticket sales or box-office success?');
});

it('enforces genuine film campaign eligibility, embargoes, confidentiality, client approvals, operational separation, and withdrawal overrides', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    $filmService = Service::where('slug', 'film-entertainment-promotions')->firstOrFail();
    $digitalService = Service::where('slug', 'digital-marketing')->firstOrFail();
    $filmPage = Page::where('slug', 'film-promotions')->firstOrFail();
    publishSeededMediaForPhase09n([
        '08g-film-promotions-30a6b21ec77a692f',
        '08j-section-backgrounds-c5b2229e8ed07072',
    ], [$filmService, $digitalService, $filmPage]);
    $posterPublic = attachAndPublishAssetForPhase09n(
        MediaAsset::factory()->create(['asset_key' => 'qa-film-poster-pub', 'title' => 'Film Poster Public']),
        900,
        1200,
    );
    $posterPrivate = attachAndPublishAssetForPhase09n(
        MediaAsset::factory()->create([
            'asset_key' => 'qa-film-poster-priv',
            'title' => 'Private Film Poster',
        ]),
        900,
        1200,
    );

    $publisher->publish($filmService, $super, null, true);
    $publisher->publish($digitalService, $super, null, true);

    $approvedClient = Client::create([
        'name' => 'Horizon Pictures Studio',
        'slug' => 'horizon-pictures-studio',
        'status' => 'active',
        'is_public' => true,
        'logo_publication_approved_at' => now()->subDay(),
    ]);
    $privateClient = Client::create([
        'name' => 'CONFIDENTIAL_UNAPPROVED_HOUSE',
        'slug' => 'confidential-unapproved-house',
        'status' => 'active',
        'is_public' => false,
    ]);

    $linkedProject = PortfolioProject::factory()->nonDemo()->publicProject()->published()->create([
        'title' => 'Silver Screen Launch Case Study',
        'slug' => 'silver-screen-launch',
        'client_id' => $approvedClient->id,
    ]);
    $linkedProject->services()->sync([$filmService->id]);
    $publisher->publish($linkedProject, $super, null, true);

    // 1. Eligible published non-demo campaign WITH operational status still `in_progress` -> MUST be public!
    $eligible = FilmCampaign::create([
        'title' => 'Golden Horizon Theatrical Campaign',
        'slug' => 'golden-horizon-campaign',
        'film_title' => 'Golden Horizon',
        'production_house' => 'Horizon Pictures Studio',
        'client_id' => $approvedClient->id,
        'portfolio_project_id' => $linkedProject->id,
        'language' => 'Hindi',
        'genre' => 'Drama',
        'release_date' => '2026-12-25',
        'campaign_overview' => '<p>Coordinated three-stage promotional strategy.</p>',
        'distribution_notes' => 'INTERNAL_MGM_DISTRIBUTOR_DEAL_DO_NOT_LEAK',
        'campaign_status' => 'in_progress',
        'publication_status' => 'draft',
        'is_featured' => true,
        'is_demo' => false,
    ]);
    $eligible->services()->sync([$digitalService->id]);
    $stagePre = $eligible->stages()->create(['stage_type' => 'pre_release', 'title' => 'Pre-Release', 'sort_order' => 1]);
    FilmCampaignActivity::create([
        'film_campaign_id' => $eligible->id,
        'film_campaign_stage_id' => $stagePre->id,
        'activity_type' => ActivityType::TrailerPromotion,
        'title' => 'Official Theatrical Trailer Rollout',
        'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        'is_public' => true,
    ]);
    FilmCampaignActivity::create([
        'film_campaign_id' => $eligible->id,
        'film_campaign_stage_id' => $stagePre->id,
        'activity_type' => ActivityType::CelebrityCollaboration,
        'title' => 'Lead Cast Creator Roundtable',
        'external_url' => 'https://example.com/cast-roundtable',
        'is_public' => true,
    ]);
    FilmCampaignActivity::create([
        'film_campaign_id' => $eligible->id,
        'film_campaign_stage_id' => $stagePre->id,
        'activity_type' => ActivityType::PressMeet,
        'title' => 'Trade Premiere Press Conference',
        'external_url' => 'https://example.com/press-meet',
        'is_public' => true,
    ]);
    FilmCampaignActivity::create([
        'film_campaign_id' => $eligible->id,
        'film_campaign_stage_id' => $stagePre->id,
        'activity_type' => ActivityType::MediaInterview,
        'title' => 'SECRET_EMBARGOED_JUNKET_NOTES',
        'is_public' => false,
    ]);
    FilmCampaignMetric::create([
        'film_campaign_id' => $eligible->id,
        'label' => 'Verified Campaign Assets',
        'numeric_value' => 24,
        'display_value' => '24',
        'unit' => 'Assets',
        'verification_status' => VerificationStatus::Verified,
        'verified_at' => now()->subHour(),
        'verified_by_admin_id' => $super->id,
        'source_description' => 'INTERNAL_STUDIO_ANALYTICS_CSV_REF',
        'is_public' => true,
    ]);
    FilmCampaignMetric::create([
        'film_campaign_id' => $eligible->id,
        'label' => 'UNVERIFIED_BOX_OFFICE_ESTIMATE',
        'display_value' => '999Cr',
        'verification_status' => VerificationStatus::Pending,
        'is_public' => true,
    ]);
    MediaAssignment::create([
        'media_asset_id' => $posterPublic->id,
        'assignable_type' => 'film-campaign',
        'assignable_id' => $eligible->id,
        'collection_key' => MediaCollection::Poster,
        'sort_order' => 1,
    ]);
    MediaAssignment::create([
        'media_asset_id' => $posterPrivate->id,
        'assignable_type' => 'film-campaign',
        'assignable_id' => $eligible->id,
        'collection_key' => MediaCollection::Gallery,
        'sort_order' => 1,
    ]);
    $publisher->publish($eligible, $super, null, true);

    // Withdraw public visibility on one previously-published gallery asset -> live public route MUST exclude it despite immutable snapshot!
    $posterPrivate->update(['visibility' => Visibility::Private]);

    // 2. Demo campaign (is_demo = true) -> excluded even if published!
    FilmCampaign::factory()->nonDemo()->published()->create([
        'title' => 'Demo Campaign Hidden',
        'slug' => 'demo-campaign-hidden',
        'film_title' => 'DEMO_HIDDEN_MOVIE',
        'is_demo' => true,
    ]);

    // 3. Future embargoed campaign (published_at in future) -> excluded!
    FilmCampaign::factory()->nonDemo()->scheduled()->create([
        'title' => 'Embargoed Future Announcement',
        'slug' => 'embargoed-future-film',
        'film_title' => 'EMBARGOED_SECRET_SEQUEL',
    ]);

    // 4. Published campaign tied to UNAPPROVED client -> omits production_house!
    $unapprovedClientCamp = FilmCampaign::factory()->nonDemo()->published()->create([
        'title' => 'Indie Festival Showcase',
        'slug' => 'indie-festival-showcase',
        'film_title' => 'Indie Festival Film',
        'client_id' => $privateClient->id,
        'production_house' => 'CONFIDENTIAL_UNAPPROVED_HOUSE',
    ]);
    $publisher->publish($unapprovedClientCamp, $super, null, true);

    $filmPage = Page::where('slug', 'film-promotions')->firstOrFail();
    $publisher->publish($filmPage, $super, null, true);

    $res = $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('filmPromotions.featured_campaigns', 2)
            ->where('filmPromotions.featured_campaigns.0.slug', 'golden-horizon-campaign')
            ->where('filmPromotions.featured_campaigns.0.production_house', 'Horizon Pictures Studio')
            ->where('filmPromotions.featured_campaigns.0.portfolio_href', '/portfolio/silver-screen-launch')
            ->where('filmPromotions.featured_campaigns.0.video.source.provider', 'youtube')
            ->has('filmPromotions.featured_campaigns.0.metrics', 1)
            ->where('filmPromotions.featured_campaigns.0.metrics.0.label', 'Verified Campaign Assets')
            ->where('filmPromotions.featured_campaigns.0.gallery', [])
            ->where('filmPromotions.featured_campaigns.1.production_house', null)
            ->has('filmPromotions.collaborations', 1)
            ->has('filmPromotions.media_coverage', 1)
            ->has('filmPromotions.json_ld', 4)); // BreadcrumbList + Service + VideoObject + ItemList

    expect($res->getContent())
        ->not->toContain('INTERNAL_MGM_DISTRIBUTOR_DEAL_DO_NOT_LEAK')
        ->not->toContain('SECRET_EMBARGOED_JUNKET_NOTES')
        ->not->toContain('INTERNAL_STUDIO_ANALYTICS_CSV_REF')
        ->not->toContain('UNVERIFIED_BOX_OFFICE_ESTIMATE')
        ->not->toContain('DEMO_HIDDEN_MOVIE')
        ->not->toContain('EMBARGOED_SECRET_SEQUEL')
        ->not->toContain('CONFIDENTIAL_UNAPPROVED_HOUSE')
        ->not->toContain('qa-film-poster-priv');

    // Operational completion stays decoupled: completing the campaign does not break publication; revoking publication withdraws it immediately.
    $eligible->update(['campaign_status' => 'completed']);
    expect($this->get('/film-promotions')->getContent())->toContain('Golden Horizon');

    $publisher->unpublish($eligible, $super);
    $publisher->unpublish($unapprovedClientCamp, $super);

    $afterWithdraw = $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filmPromotions.featured_campaigns', [])
            ->where('filmPromotions.collaborations', [])
            ->where('filmPromotions.media_coverage', []));
    expect($afterWithdraw->getContent())->not->toContain('Golden Horizon');
});

it('supports full CMS editorial review, draft isolation, approval, publication, and cross-module homepage/service sync', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $super = $this->makeAdminWithRole('super-admin');

    $publisher = app(PublicationService::class);
    $reviews = app(EditorialReviewService::class);
    $graph = app(ContentGraphService::class);

    publishSeededMediaForPhase09n([
        '08g-film-promotions-30a6b21ec77a692f',
        '08g-film-promotions-c60d1691dc33647a',
        '08g-film-promotions-1b475f1c3ecd6806',
        '08g-film-promotions-e56f7cf09d550043',
        '08g-film-promotions-a690b6c31fbf3464',
        '08g-film-promotions-6a2d44b8b706076a',
        '08j-section-backgrounds-c5b2229e8ed07072',
    ]);

    $filmPage = Page::where('slug', 'film-promotions')->firstOrFail();
    $publisher->publish($filmPage, $super, null, true);

    // Edit working draft section WITHOUT publishing.
    $hero = $filmPage->sections()->where('section_key', 'film-promotions-hero')->firstOrFail();
    $hero->update(['heading' => 'Draft Updated Cinema Title']);
    $graph->touchWorkingDraft($filmPage->fresh(), $editor);

    // Live public route MUST keep old published heading.
    $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filmPromotions.sections.0.heading', 'Every Story Deserves'));

    // Submit review -> approve -> publish -> public updates!
    $submission = $reviews->submitForReview($filmPage->fresh(), $editor, 'Update hero heading');
    $reviews->approve($submission->fresh(), $super, 'Approved');
    $publisher->publish($filmPage->fresh(), $super, $submission->revision, true);

    $this->get('/film-promotions')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filmPromotions.sections.0.heading', 'Draft Updated Cinema Title'));

    // Verify Homepage CTA and Film Promotions service card link cleanly to live /film-promotions.
    $homePage = Page::where('slug', 'home')->firstOrFail();
    $homePage->sections()->where('section_key', 'home-hero')->first();
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publicSite.navigation.primary.5.href', '/film-promotions')
        ->where('publicSite.navigation.primary.5.available', true));
});

it('serves noindex admin previews for Film Promotions CMS page and Film Campaigns with permission checks', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $filmPage = Page::where('slug', 'film-promotions')->firstOrFail();

    $campaign = FilmCampaign::create([
        'title' => 'Preview Draft Film Campaign',
        'slug' => 'preview-draft-film-campaign',
        'film_title' => 'Draft Cinema Preview',
        'language' => 'Telugu',
        'genre' => 'Thriller',
        'campaign_overview' => '<p>Working draft film overview visible only to authenticated reviewers.</p>',
        'publication_status' => 'draft',
        'is_demo' => false,
    ]);
    $posterPriv = MediaAsset::where('asset_key', '08g-film-promotions-c60d1691dc33647a')->firstOrFail();
    $tmp = createPngFixtureForPhase09n();
    $posterPriv->clearMediaCollection('original');
    $posterPriv->addMedia($tmp)->preservingOriginal()->usingFileName('08g-02-priv.png')->toMediaCollection('original', 'local');
    $posterPriv->forceFill(['asset_status' => 'active', 'visibility' => Visibility::Private, 'conversion_status' => 'ready'])->save();
    @unlink($tmp);
    MediaAssignment::create([
        'media_asset_id' => $posterPriv->id,
        'assignable_type' => 'film-campaign',
        'assignable_id' => $campaign->id,
        'collection_key' => MediaCollection::Poster,
        'sort_order' => 1,
    ]);

    Role::create(['name' => 'No Film Preview Role', 'slug' => 'no-film-preview-role']);
    $restricted = $this->makeAdminWithRole('no-film-preview-role');

    // Anonymous access denied.
    $this->get("/admin/pages/{$filmPage->id}/preview")->assertRedirect('/admin/login');
    $this->get("/admin/film-campaigns/{$campaign->id}/preview")->assertRedirect('/admin/login');

    // Unauthorized admin role denied.
    $this->signInAdmin($restricted);
    $this->get("/admin/film-campaigns/{$campaign->id}/preview")->assertForbidden();

    // Authorized admin preview shows private 08G assets, draft FAQs, and draft film campaign posters with noindex + no-store headers.
    $this->signInAdmin($super);

    $this->get("/admin/pages/{$filmPage->id}/preview")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pages/preview')
            ->where('filmPromotionsPreview.is_preview', true)
            ->has('filmPromotionsPreview.sections', 12)
            ->has('filmPromotionsPreview.faqs', 8)
            ->where('filmPromotionsPreview.sections.3.media.featured.0.src', fn (string $u): bool => str_contains($u, '/admin/media/')));

    $this->get("/admin/film-campaigns/{$campaign->id}/preview")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/catalog/preview')
            ->where('catalogType', 'film-campaign')
            ->where('filmCampaignPreview.film_title', 'Draft Cinema Preview')
            ->where('filmCampaignPreview.poster_media.src', fn (string $u): bool => str_contains($u, '/admin/media/')));
});
