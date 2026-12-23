<?php

use App\Enums\ApprovalStatus;
use App\Enums\Confidentiality;
use App\Enums\MediaCollection;
use App\Enums\PublicationStatus;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\Theme;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\Role;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use Database\Seeders\DatabaseSeeder;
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
    Storage::fake('local');
    Storage::fake('public');
});

function createPngFixtureForPhase09m(int $width = 120, int $height = 75): string
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09m_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

function attachAndPublishAssetForPhase09m(MediaAsset $asset, int $width = 120, int $height = 75): MediaAsset
{
    $mediaService = app(MediaService::class);
    $tmp = createPngFixtureForPhase09m($width, $height);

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

function publishSeededCatalogMediaForPhase09m(array $models = []): void
{
    $mediaService = app(MediaService::class);
    $tmp = createPngFixtureForPhase09m();
    $assetIds = [];
    foreach ($models as $model) {
        if (method_exists($model, 'mediaAssignments')) {
            foreach ($model->mediaAssignments()->pluck('media_asset_id')->all() as $id) {
                $assetIds[] = (int) $id;
            }
        }
        if (method_exists($model, 'sections')) {
            foreach ($model->sections()->with(['items.mediaAssignments', 'mediaAssignments'])->get() as $sec) {
                foreach ($sec->mediaAssignments as $ma) {
                    $assetIds[] = (int) $ma->media_asset_id;
                }
                foreach ($sec->items as $item) {
                    foreach ($item->mediaAssignments as $ma) {
                        $assetIds[] = (int) $ma->media_asset_id;
                    }
                }
            }
        }
    }

    $query = MediaAsset::query();
    if ($assetIds !== []) {
        $query->whereIn('id', array_values(array_unique($assetIds)));
    } else {
        $query->where('asset_key', '!=', '08h-portfolio-contact-281ef4a8585b868a');
    }

    foreach ($query->get() as $asset) {
        $asset->clearMediaCollection('original');
        $asset->addMedia($tmp)->preservingOriginal()->usingFileName("{$asset->asset_key}.png")->toMediaCollection('original', 'local');
        $asset->forceFill(['asset_status' => 'active', 'visibility' => Visibility::Public, 'conversion_status' => 'ready'])->save();
        $mediaService->publishDeliveryCopy($asset);
    }
    @unlink($tmp);
}

function publishProjectThroughWorkflowForPhase09m(PortfolioProject $project, Admin $actor, Admin $reviewer): PortfolioProject
{
    $review = app(EditorialReviewService::class);
    $publisher = app(PublicationService::class);

    $contentReview = $review->submitForReview($project, $actor, 'Submit portfolio project', $reviewer->id);
    $review->approve($contentReview, $reviewer, 'Approved');

    /** @var PortfolioProject */
    return $publisher->publish($project, $actor, $contentReview->revision, false);
}

it('seeds portfolio CMS sections and categories idempotently while keeping drafts, private 08H-01, and zero fake projects', function () {
    $portfolioPage = Page::query()->where('slug', 'portfolio')->firstOrFail();
    $heroAsset = MediaAsset::query()->where('asset_key', '08h-portfolio-contact-281ef4a8585b868a')->firstOrFail();
    $tmp = createPngFixtureForPhase09m();
    $heroAsset->clearMediaCollection('original');
    $heroAsset->addMedia($tmp)->preservingOriginal()->usingFileName('portfolio-hero.png')->toMediaCollection('original', 'local');
    $heroAsset->forceFill(['asset_status' => 'active', 'visibility' => Visibility::Private, 'conversion_status' => 'ready'])->save();
    @unlink($tmp);

    expect($portfolioPage->status)->toBe(PublicationStatus::Draft)
        ->and($portfolioPage->sections()->count())->toBe(8)
        ->and(PortfolioCategory::query()->where('is_active', true)->count())->toBe(7)
        ->and(PortfolioProject::query()->count())->toBe(0);

    $heroAsset = MediaAsset::query()->where('asset_key', '08h-portfolio-contact-281ef4a8585b868a')->firstOrFail();
    expect($heroAsset->visibility)->toBe(Visibility::Private);

    // Re-run seeder idempotently.
    $this->seed(PortfolioPageSeeder::class);
    expect($portfolioPage->sections()->count())->toBe(8)
        ->and(PortfolioProject::query()->count())->toBe(0);

    // Unpublished portfolio page serves honest empty fallback publicly without leaking draft sections or private 08H-01.
    $this->get('/portfolio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/portfolio/index')
            ->where('portfolioIndex.is_published', false)
            ->where('portfolioIndex.total_public_projects', 0)
            ->where('portfolioIndex.projects', [])
            ->where('portfolioIndex.sections', [])
            ->where('headerVariant', 'solid'));
});

it('enforces strict public project eligibility and HTTP 404 isolation for draft, archived, private, confidential, demo, and unknown slugs', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    $draft = PortfolioProject::factory()->nonDemo()->publicProject()->draft()->create(['slug' => 'draft-work']);
    $archived = PortfolioProject::factory()->nonDemo()->publicProject()->archived()->create(['slug' => 'archived-work']);
    $private = PortfolioProject::factory()->nonDemo()->privateProject()->create(['slug' => 'private-work', 'status' => PublicationStatus::Published, 'published_at' => now()->subMinute()]);
    $confidential = PortfolioProject::factory()->nonDemo()->create(['slug' => 'confidential-work', 'confidentiality_level' => Confidentiality::Confidential, 'status' => PublicationStatus::Published, 'published_at' => now()->subMinute()]);
    $demo = PortfolioProject::factory()->demo()->publicProject()->published()->create(['slug' => 'demo-fixture-work']);

    $publicProject = PortfolioProject::factory()->nonDemo()->publicProject()->draft()->create([
        'title' => 'Approved Brand Campaign',
        'slug' => 'approved-brand-campaign',
        'short_description' => 'Approved public project summary.',
    ]);
    $publisher->publish($publicProject, $super, null, true);

    foreach (['unknown-slug', $draft->slug, $archived->slug, $private->slug, $confidential->slug, $demo->slug] as $blockedSlug) {
        $this->get("/portfolio/{$blockedSlug}")->assertNotFound();
    }

    $this->get("/portfolio/{$publicProject->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/portfolio/show')
            ->where('projectDetail.project.title', 'Approved Brand Campaign')
            ->where('projectDetail.seo.canonical', rtrim(config('site.canonical_url'), '/').'/portfolio/approved-brand-campaign'));

    // Listing exposes only the 1 truly public non-demo project and hides confidential/demo/draft titles completely.
    $response = $this->get('/portfolio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('portfolioIndex.total_public_projects', 1)
            ->has('portfolioIndex.projects', 1)
            ->where('portfolioIndex.projects.0.slug', 'approved-brand-campaign'));

    expect($response->getContent())
        ->not->toContain('draft-work')
        ->not->toContain('confidential-work')
        ->not->toContain('demo-fixture-work');
});

it('supports category, service, industry, combined AND filters, public-only search, pagination, and filter noindex SEO without duplicate rows or private categories', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);
    $branding = PortfolioCategory::query()->where('slug', 'branding')->firstOrFail();
    $digital = PortfolioCategory::query()->where('slug', 'digital-marketing')->firstOrFail();
    $privateOnlyCat = PortfolioCategory::create(['name' => 'Secret NDA Category', 'slug' => 'secret-nda-category', 'is_active' => true, 'sort_order' => 99]);

    $serviceDesign = Service::query()->where('slug', 'creative-designing-branding')->firstOrFail();
    $servicePerf = Service::query()->where('slug', 'performance-marketing')->firstOrFail();
    $industryRealEstate = Industry::query()->where('slug', 'real-estate')->firstOrFail();
    $industryConsumer = Industry::query()->where('slug', 'consumer-brands')->firstOrFail();
    publishSeededCatalogMediaForPhase09m([$serviceDesign, $servicePerf, $industryRealEstate, $industryConsumer]);
    $publisher->publish($serviceDesign, $super, null, true);
    $publisher->publish($servicePerf, $super, null, true);
    $publisher->publish($industryRealEstate, $super, null, true);
    $publisher->publish($industryConsumer, $super, null, true);

    $privateProj = PortfolioProject::factory()->nonDemo()->privateProject()->published()->create(['title' => 'Hidden Private Project', 'slug' => 'hidden-private-project']);
    $privateProj->categories()->attach($privateOnlyCat->id);

    // Multi-category project must appear only ONCE when unfiltered.
    $target = PortfolioProject::factory()->nonDemo()->publicProject()->featured()->create([
        'title' => 'Horizon Skyline Identity',
        'slug' => 'horizon-skyline-identity',
        'short_description' => 'Integrated identity system for modern residences.',
        'overview' => '<p>SECRET_INTERNAL_KEYWORD never searched publicly</p>',
        'sort_order' => 1,
    ]);
    $target->categories()->sync([$branding->id, $digital->id]);
    $target->services()->sync([$serviceDesign->id]);
    $target->industries()->sync([$industryRealEstate->id]);
    $publisher->publish($target, $super, null, true);

    // Create 10 more public projects in digital + consumer-brands to verify pagination (> 9 per page) without duplicates.
    for ($i = 1; $i <= 10; $i++) {
        $extra = PortfolioProject::factory()->nonDemo()->publicProject()->create([
            'title' => "Consumer Campaign {$i}",
            'slug' => "consumer-campaign-{$i}",
            'sort_order' => $i + 1,
        ]);
        $extra->categories()->sync([$digital->id]);
        $extra->services()->sync([$servicePerf->id]);
        $extra->industries()->sync([$industryConsumer->id]);
        $publisher->publish($extra, $super, null, true);
    }

    // Unfiltered page 1: 9 items of 11 total, zero duplicate target, private category omitted from filter options.
    $indexRes = $this->get('/portfolio')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('portfolioIndex.total_public_projects', 11)
            ->where('portfolioIndex.pagination.last_page', 2)
            ->where('portfolioIndex.pagination.next_page_url', '/portfolio?page=2')
            ->has('portfolioIndex.projects', 9)
            ->has('portfolioIndex.featured_projects', 1)
            ->where('portfolioIndex.filter_options.categories.0.slug', 'digital-marketing')
            ->where('portfolioIndex.filter_options.categories.0.count', 11));

    expect($indexRes->getContent())->not->toContain('secret-nda-category');

    // Page 2 delivers the remaining 2 projects.
    $this->get('/portfolio?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('portfolioIndex.pagination.current_page', 2)
            ->has('portfolioIndex.projects', 2)
            ->where('portfolioIndex.seo.robots_index', false));

    // Combined Category + Service + Industry AND filter matches solely Horizon Skyline Identity with noindex filter SEO.
    $this->get('/portfolio?category=branding&service=creative-designing-branding&industry=real-estate')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('portfolioIndex.projects', 1)
            ->where('portfolioIndex.projects.0.slug', 'horizon-skyline-identity')
            ->where('portfolioIndex.has_active_filters', true)
            ->where('portfolioIndex.seo.robots_index', false)
            ->where('portfolioIndex.seo.canonical', rtrim(config('site.canonical_url'), '/').'/portfolio'));

    // Public search matches title/short_description and excludes overview/internal keywords.
    $this->get('/portfolio?q=Horizon')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('portfolioIndex.projects', 1));
    $this->get('/portfolio?q=SECRET_INTERNAL_KEYWORD')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('portfolioIndex.projects', 0));

    // Invalid filter slug yields clean empty result rather than SQL/500 error.
    $this->get('/portfolio?category=INVALID%20DROP%20TABLE')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('portfolioIndex.projects', 0));
});

it('isolates draft case studies, working draft project edits, unverified metrics, private media, and confidential film details', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $reviewer = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);
    $graph = app(ContentGraphService::class);

    $serviceNh = Service::query()->where('slug', 'n-house-pr-public-relations')->firstOrFail();
    $serviceFilm = Service::query()->where('slug', 'film-entertainment-promotions')->firstOrFail();
    $industryFilm = Industry::query()->where('slug', 'film-entertainment')->firstOrFail();
    publishSeededCatalogMediaForPhase09m([$serviceNh, $serviceFilm, $industryFilm]);
    $publisher->publish($serviceNh, $super, null, true);
    $publisher->publish($serviceFilm, $super, null, true);
    $publisher->publish($industryFilm, $super, null, true);

    $client = Client::factory()->create([
        'name' => 'Approved Production Studio',
        'slug' => 'approved-production-studio',
        'is_public' => true,
        'logo_publication_approved_at' => now()->subHour(),
    ]);

    $publicHero = attachAndPublishAssetForPhase09m(MediaAsset::factory()->create(['asset_key' => 'qa-pub-hero', 'title' => 'Approved Hero']));
    $publicPortraitGallery = attachAndPublishAssetForPhase09m(MediaAsset::factory()->create(['asset_key' => 'qa-pub-poster', 'title' => 'Approved Poster']), 600, 900);
    $privateGalleryAsset = attachAndPublishAssetForPhase09m(MediaAsset::factory()->create(['asset_key' => 'qa-priv-gallery', 'title' => 'Withdrawn Gallery']));

    $project = PortfolioProject::factory()->nonDemo()->publicProject()->featured()->create([
        'title' => 'Premiere Visual Identity',
        'slug' => 'premiere-visual-identity',
        'client_id' => $client->id,
        'overview' => '<p>Approved public overview copy.</p>',
    ]);
    $project->services()->sync([$serviceNh->id, $serviceFilm->id]);
    $project->industries()->sync([$industryFilm->id]);

    MediaAssignment::create([
        'assignable_type' => 'portfolio-project',
        'assignable_id' => $project->id,
        'media_asset_id' => $publicHero->id,
        'collection_key' => MediaCollection::Hero,
        'sort_order' => 1,
    ]);
    MediaAssignment::create([
        'assignable_type' => 'portfolio-project',
        'assignable_id' => $project->id,
        'media_asset_id' => $publicPortraitGallery->id,
        'collection_key' => MediaCollection::Gallery,
        'sort_order' => 1,
    ]);
    MediaAssignment::create([
        'assignable_type' => 'portfolio-project',
        'assignable_id' => $project->id,
        'media_asset_id' => $privateGalleryAsset->id,
        'collection_key' => MediaCollection::Gallery,
        'sort_order' => 2,
    ]);

    // Draft case study initially remains excluded on published project!
    $caseStudy = CaseStudy::factory()->draft()->create([
        'portfolio_project_id' => $project->id,
        'challenge' => '<p>Draft challenge must remain hidden.</p>',
    ]);

    // Metrics: 1 verified public (including zero-value formatting), 1 unverified public, 1 private verified.
    ProjectMetric::create([
        'portfolio_project_id' => $project->id,
        'label' => 'Verified Campaigns',
        'display_value' => '0',
        'unit' => 'Incidents',
        'source_description' => 'INTERNAL_AUDIT_PDF_REF',
        'verification_status' => 'verified',
        'verified_at' => now()->subMinute(),
        'is_public' => true,
        'sort_order' => 1,
    ]);
    ProjectMetric::create([
        'portfolio_project_id' => $project->id,
        'label' => 'Unverified Projection',
        'display_value' => '999K',
        'verification_status' => 'pending',
        'is_public' => true,
        'sort_order' => 2,
    ]);
    ProjectMetric::create([
        'portfolio_project_id' => $project->id,
        'label' => 'Internal Cost Metric',
        'display_value' => 'Confidential',
        'verification_status' => 'verified',
        'verified_at' => now()->subMinute(),
        'is_public' => false,
        'sort_order' => 3,
    ]);

    // Film campaign link with confidential distribution notes.
    FilmCampaign::factory()->nonDemo()->published()->create([
        'title' => 'Festival Rollout',
        'slug' => 'festival-rollout',
        'film_title' => 'Silver Screen Opus',
        'portfolio_project_id' => $project->id,
        'distribution_notes' => 'STRICT_CONFIDENTIAL_DISTRIBUTOR_TERMS',
    ]);

    // Approved testimonial vs pending testimonial.
    Testimonial::factory()->create([
        'portfolio_project_id' => $project->id,
        'client_id' => $client->id,
        'author_name' => 'Asha Rao',
        'testimonial' => 'Focused strategic execution.',
        'approval_status' => ApprovalStatus::Approved,
        'publication_permission_at' => now()->subMinute(),
        'status' => PublicationStatus::Published,
        'published_at' => now()->subMinute(),
    ]);
    Testimonial::factory()->create([
        'portfolio_project_id' => $project->id,
        'client_id' => $client->id,
        'author_name' => 'Unapproved Speaker',
        'testimonial' => 'DO_NOT_SHOW_PENDING_QUOTE',
        'approval_status' => ApprovalStatus::Pending,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subMinute(),
    ]);

    $published = publishProjectThroughWorkflowForPhase09m($project, $super, $reviewer);

    // Live withdrawal of a previously published gallery asset MUST exclude it even from the immutable published snapshot!
    $privateGalleryAsset->update(['visibility' => Visibility::Private]);

    // Edit working draft title WITHOUT republishing -> live route must keep published revision title!
    $published->update(['title' => 'Unpublished Edited Title']);

    $res = $this->get('/portfolio/premiere-visual-identity')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('projectDetail.project.title', 'Premiere Visual Identity')
            ->where('projectDetail.case_study', null)
            ->has('projectDetail.gallery', 1)
            ->where('projectDetail.gallery.0.fit', 'contain')
            ->has('projectDetail.metrics', 1)
            ->where('projectDetail.metrics.0.display_value', '0')
            ->has('projectDetail.testimonials', 1)
            ->where('projectDetail.related_services.0.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->where('projectDetail.related_services.1.href', '/film-promotions')
            ->where('projectDetail.related_services.1.available', true));

    expect($res->getContent())
        ->not->toContain('Draft challenge must remain hidden.')
        ->not->toContain('Unverified Projection')
        ->not->toContain('INTERNAL_AUDIT_PDF_REF')
        ->not->toContain('STRICT_CONFIDENTIAL_DISTRIBUTOR_TERMS')
        ->not->toContain('DO_NOT_SHOW_PENDING_QUOTE')
        ->not->toContain('qa-priv-gallery');

    // Now add Deliverables section to CaseStudy, publish CaseStudy, and attach validated YouTube video section -> CaseStudy renders!
    $deliverablesSec = PageSection::create([
        'case_study_id' => $caseStudy->id,
        'section_key' => 'project-deliverables',
        'section_type' => SectionType::Deliverables,
        'internal_label' => 'Deliverables',
        'heading' => 'Deliverables',
        'theme_variant' => Theme::Dark,
        'sort_order' => 1,
        'is_enabled' => true,
    ]);
    $deliverablesSec->items()->create([
        'item_type' => SectionItemType::Feature,
        'title' => 'Key Visual System',
        'subtitle' => 'Branding',
        'description' => 'Primary identity and motion guidelines.',
        'sort_order' => 1,
        'is_enabled' => true,
    ]);
    $videoSec = PageSection::create([
        'case_study_id' => $caseStudy->id,
        'section_key' => 'campaign-video',
        'section_type' => SectionType::Video,
        'internal_label' => 'Campaign Reel',
        'heading' => 'Campaign Film',
        'theme_variant' => Theme::Dark,
        'configuration' => ['video_provider' => 'youtube', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'],
        'sort_order' => 2,
        'is_enabled' => true,
    ]);
    $caseStudy->update(['challenge' => '<p>Published case study challenge.</p>']);
    $csRev = $graph->createRevision($caseStudy->fresh() ?? $caseStudy, $super, 'Publish case study');
    $publisher->publish($caseStudy, $super, $csRev, true);

    $this->get('/portfolio/premiere-visual-identity')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('projectDetail.case_study.sections', 2)
            ->has('projectDetail.deliverables', 1)
            ->where('projectDetail.deliverables.0.title', 'Key Visual System')
            ->has('projectDetail.videos', 1)
            ->where('projectDetail.videos.0.source.provider', 'youtube'));
});

it('synchronizes cross-module surfaces (Home Selected Work, Services, Industries) and withdraws project everywhere on confidentiality change', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $reviewer = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    $service = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    $industry = Industry::query()->where('slug', 'real-estate')->firstOrFail();
    $home = Page::query()->where('page_type', 'home')->firstOrFail();
    publishSeededCatalogMediaForPhase09m([$service, $industry, $home]);
    $publisher->publish($service, $super, null, true);
    $publisher->publish($industry, $super, null, true);
    $publisher->publish($home, $super, null, true);

    $project = PortfolioProject::factory()->nonDemo()->publicProject()->featured()->create([
        'title' => 'Cross Module Landmark',
        'slug' => 'cross-module-landmark',
    ]);
    $project->services()->sync([$service->id]);
    $project->industries()->sync([$industry->id]);
    $project = publishProjectThroughWorkflowForPhase09m($project, $super, $reviewer);

    // Appears on Home, Service Detail, Industry Detail, and /portfolio!
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('homepage.collections.portfolio.0.available', true));
    $this->get('/services/digital-marketing')->assertInertia(fn (Assert $p) => $p->where('serviceDetail.portfolio_projects.0.href', '/portfolio/cross-module-landmark'));
    $this->get('/industries/real-estate')->assertInertia(fn (Assert $p) => $p->where('industryDetail.portfolio_projects.0.href', '/portfolio/cross-module-landmark'));

    // Live withdrawal: flip confidentiality_level to private -> vanishes across ALL public routes immediately!
    $project->update(['confidentiality_level' => Confidentiality::Private]);

    $this->get('/portfolio/cross-module-landmark')->assertNotFound();
    $this->get('/portfolio')->assertInertia(fn (Assert $p) => $p->where('portfolioIndex.total_public_projects', 0));
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('homepage.collections.portfolio', []));
    $this->get('/services/digital-marketing')->assertInertia(fn (Assert $p) => $p->where('serviceDetail.portfolio_projects', []));
    $this->get('/industries/real-estate')->assertInertia(fn (Assert $p) => $p->where('industryDetail.portfolio_projects', []));
});

it('serves noindex admin previews for Our Work CMS page and Portfolio projects with permission checks', function () {
    $super = $this->makeAdminWithRole('super-admin');
    Role::create(['name' => 'Restricted Preview Role', 'slug' => 'restricted-preview-role']);
    $restricted = $this->makeAdminWithRole('restricted-preview-role');

    $portfolioPage = Page::query()->where('slug', 'portfolio')->firstOrFail();
    $heroAsset = MediaAsset::query()->where('asset_key', '08h-portfolio-contact-281ef4a8585b868a')->firstOrFail();
    $tmp = createPngFixtureForPhase09m();
    $heroAsset->clearMediaCollection('original');
    $heroAsset->addMedia($tmp)->preservingOriginal()->usingFileName('portfolio-hero.png')->toMediaCollection('original', 'local');
    $heroAsset->forceFill(['asset_status' => 'active', 'visibility' => Visibility::Private, 'conversion_status' => 'ready'])->save();
    @unlink($tmp);
    $project = PortfolioProject::factory()->nonDemo()->privateProject()->draft()->create([
        'title' => 'Private Draft Exhibition',
        'slug' => 'private-draft-exhibition',
    ]);

    // Unauthorized role denied
    $this->signInAdmin($restricted);
    $this->get("/admin/portfolio/{$project->id}/preview")->assertForbidden();

    // Authorized preview includes working draft + private 08H-01 hero with strict noindex/no-store headers
    $this->signInAdmin($super);
    $this->get("/admin/pages/{$portfolioPage->id}/preview")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $p) => $p
            ->where('page.page_type', 'portfolio')
            ->where('portfolioIndexPreview.sections.0.section_key', 'portfolio-hero')
            ->where('portfolioIndexPreview.sections.0.media.hero.0.src', fn (string $s): bool => str_contains($s, '/admin/media/')));

    $this->get("/admin/portfolio/{$project->id}/preview")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $p) => $p
            ->where('catalogType', 'portfolio')
            ->where('portfolioDetail.project.title', 'Private Draft Exhibition'));
});
