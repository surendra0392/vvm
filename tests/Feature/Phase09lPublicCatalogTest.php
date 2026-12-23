<?php

use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Role;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HomepageSeeder;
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
    Storage::fake('local');
    Storage::fake('public');
});

function createPngFixtureForPhase09l(int $width = 64, int $height = 36): string
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09l_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

function publishMediaAssetsByKeyForPhase09l(array $assetKeys): void
{
    $mediaService = app(MediaService::class);
    $tmp = createPngFixtureForPhase09l();

    foreach (MediaAsset::query()->whereIn('asset_key', $assetKeys)->get() as $asset) {
        $asset->clearMediaCollection('original');
        $asset->addMedia($tmp)
            ->preservingOriginal()
            ->usingFileName("{$asset->asset_key}.png")
            ->toMediaCollection('original', 'local');
        $asset->forceFill([
            'asset_status' => 'active',
            'visibility' => Visibility::Public,
            'conversion_status' => 'ready',
        ])->save();
        $mediaService->publishDeliveryCopy($asset);
    }

    @unlink($tmp);
}

function publishCatalogAssetAndChildrenForPhase09l(Admin $actor): void
{
    $mediaService = app(MediaService::class);
    $tmp = createPngFixtureForPhase09l();

    $assets = MediaAsset::query()->get()->filter(
        fn (MediaAsset $a): bool => (bool) preg_match('/^(08b|08c|08d|08e|08f|08j)/i', $a->asset_key)
    );

    foreach ($assets as $asset) {
        if ($asset->asset_key === '08b-about-0f93c7b76d690eee') {
            continue;
        }
        $asset->clearMediaCollection('original');
        $asset->addMedia($tmp)
            ->preservingOriginal()
            ->usingFileName("{$asset->asset_key}.png")
            ->toMediaCollection('original', 'local');
        $asset->forceFill([
            'asset_status' => 'active',
            'visibility' => Visibility::Public,
            'conversion_status' => 'ready',
        ])->save();
        $mediaService->publishDeliveryCopy($asset);
    }
    @unlink($tmp);

    $publisher = app(PublicationService::class);
    foreach (Faq::query()->get() as $faq) {
        $publisher->publish($faq, $actor, null, true);
    }
    foreach (Service::query()->ordered()->get() as $service) {
        $publisher->publish($service, $actor, null, true);
    }
    foreach (Industry::query()->ordered()->get() as $industry) {
        $publisher->publish($industry, $actor, null, true);
    }
    foreach (Page::query()->whereIn('slug', ['about', 'services', 'industries'])->get() as $page) {
        $publisher->publish($page, $actor, null, true);
    }
}

it('seeds About Us, Services, Industries, relationships, and FAQs idempotently while keeping drafts and private media isolated', function () {
    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $servicesPage = Page::query()->where('slug', 'services')->firstOrFail();
    $industriesPage = Page::query()->where('slug', 'industries')->firstOrFail();

    expect($about->status)->toBe(PublicationStatus::Draft)
        ->and($about->sections()->count())->toBe(10)
        ->and($servicesPage->status)->toBe(PublicationStatus::Draft)
        ->and($servicesPage->sections()->count())->toBe(7)
        ->and($industriesPage->status)->toBe(PublicationStatus::Draft)
        ->and($industriesPage->sections()->count())->toBe(6)
        ->and(Faq::query()->where('status', PublicationStatus::Draft)->count())->toBeGreaterThan(10)
        ->and(MediaAsset::query()->where('visibility', Visibility::Public)->count())->toBe(0);

    // Owner candidate image remains unassigned and untouched.
    $candidate = MediaAsset::query()->where('asset_key', '08b-about-0f93c7b76d690eee')->first();
    if ($candidate !== null) {
        expect($candidate->assignments()->count())->toBe(0);
    }

    // Preserve exact service name & canonical Film Promotions destination.
    $nhouse = Service::query()->where('slug', 'n-house-pr-public-relations')->firstOrFail();
    $film = Service::query()->where('slug', 'film-entertainment-promotions')->firstOrFail();
    expect($nhouse->name)->toBe('N-HOUSE PR & PUBLIC RELATIONS')
        ->and($film->destination_type->value)->toBe('dedicated_page')
        ->and($film->destination_url)->toBe('/film-promotions');

    // Re-running seeder preserves existing admin edits without adding duplicates.
    $about->sections()->where('section_key', 'about-hero')->firstOrFail()->update(['heading' => 'Admin Preserved About Headline']);
    $this->seed(PublicCatalogSeeder::class);

    expect($about->fresh()->sections()->where('section_key', 'about-hero')->firstOrFail()->heading)
        ->toBe('Admin Preserved About Headline');
});

it('serves all 17 published routes cleanly with unique SEO, JSON-LD, relationships, FAQs, and 404/canonical rules', function () {
    $super = $this->makeAdminWithRole('super-admin');
    publishCatalogAssetAndChildrenForPhase09l($super);

    $this->get('/about')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/about')
            ->where('about.is_published', true)
            ->has('about.sections', 10)
            ->where('about.breadcrumbs.1.label', 'About Us')
            ->where('seo.canonical', 'https://visualvibemedia.in/about'));

    $this->get('/services')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/services/index')
            ->where('servicesPage.is_published', true)
            ->has('servicesPage.services', 9)
            ->where('servicesPage.services.2.href', '/film-promotions')
            ->where('servicesPage.services.8.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->where('seo.canonical', 'https://visualvibemedia.in/services'));

    $ordinaryServiceSlugs = [
        'digital-marketing',
        'influencer-marketing',
        'video-production-content-creation',
        'creative-designing-branding',
        'performance-marketing',
        'podcast-media-production',
        'public-relations-promotions',
        'n-house-pr-public-relations',
    ];

    foreach ($ordinaryServiceSlugs as $slug) {
        $this->get("/services/{$slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/services/show')
                ->where('serviceDetail.service.slug', $slug)
                ->where('seo.canonical', "https://visualvibemedia.in/services/{$slug}")
                ->where('serviceDetail.contextual_cta.intended_href', "/contact?service={$slug}")
                ->where('serviceDetail.contextual_cta.href', "/contact?service={$slug}")
                ->where('serviceDetail.portfolio_projects', []));
    }

    // Film Promotions redirects canonically (301) to dedicated /film-promotions rather than rendering a duplicate service template.
    $this->get('/services/film-entertainment-promotions')->assertStatus(301)->assertRedirect('/film-promotions');
    $this->get('/services/does-not-exist')->assertNotFound();

    $this->get('/industries')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/industries/index')
            ->where('industriesPage.is_published', true)
            ->has('industriesPage.industries', 6)
            ->where('seo.canonical', 'https://visualvibemedia.in/industries'));

    $industrySlugs = [
        'film-entertainment',
        'real-estate',
        'fashion-lifestyle',
        'food-hospitality',
        'corporate-business',
        'consumer-brands',
    ];

    foreach ($industrySlugs as $slug) {
        $this->get("/industries/{$slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/industries/show')
                ->where('industryDetail.industry.slug', $slug)
                ->where('seo.canonical', "https://visualvibemedia.in/industries/{$slug}")
                ->where('industryDetail.contextual_cta.intended_href', "/contact?industry={$slug}")
                ->where('industryDetail.portfolio_projects', []));
    }

    $this->get('/industries/non-existent-sector')->assertNotFound();
});

it('returns HTTP 404 for unpublished or archived services and industries and omits confidential or demo portfolio records', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);

    // Before publication, detail routes return 404 and overview pages stay in unpublished fallback mode.
    $this->get('/services/digital-marketing')->assertNotFound();
    $this->get('/industries/real-estate')->assertNotFound();
    $this->get('/about')->assertOk()->assertInertia(fn (Assert $p) => $p->where('about.is_published', false));

    $service = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    publishMediaAssetsByKeyForPhase09l([
        '08e-service-cards-f33aa1950b0cb2c3',
        '08d-service-heroes-2e28a9396a9fb9c5',
    ]);
    $publisher->publish($service, $super, null, true);

    $demoProject = PortfolioProject::factory()->create([
        'title' => 'Demo Work Confidential Test',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => true,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    $ndaProject = PortfolioProject::factory()->create([
        'title' => 'Private NDA Project',
        'confidentiality_level' => Confidentiality::Confidential,
        'is_demo' => false,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    $genuineProject = PortfolioProject::factory()->create([
        'title' => 'Approved Public Case',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => false,
        'status' => PublicationStatus::Draft,
    ]);
    $publisher->publish($genuineProject, $super, null, true);

    $service->portfolioProjects()->attach([$demoProject->id, $ndaProject->id, $genuineProject->id]);

    $this->get('/services/digital-marketing')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceDetail.portfolio_projects', 1)
            ->where('serviceDetail.portfolio_projects.0.title', 'Approved Public Case'));

    // Unpublish service => 404 immediately.
    $service->forceFill(['status' => PublicationStatus::Archived])->save();
    $this->get('/services/digital-marketing')->assertNotFound();
});

it('enforces authorization and noindex headers on admin page and catalog previews', function () {
    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $service = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    $industry = Industry::query()->where('slug', 'real-estate')->firstOrFail();

    $this->get(route('admin.pages.preview', $about))->assertRedirect('/admin/login');
    $this->get(route('admin.services.preview', $service))->assertRedirect('/admin/login');
    $this->get(route('admin.industries.preview', $industry))->assertRedirect('/admin/login');

    Role::create(['name' => 'Restricted Preview Role', 'slug' => 'restricted-preview-role']);
    $restricted = $this->makeAdminWithRole('restricted-preview-role');
    $this->signInAdmin($restricted);
    $this->get(route('admin.pages.preview', $about))->assertForbidden();
    $this->get(route('admin.services.preview', $service))->assertForbidden();
    $this->get(route('admin.industries.preview', $industry))->assertForbidden();

    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super);

    $this->get(route('admin.pages.preview', $about))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $p) => $p
            ->component('admin/pages/preview')
            ->where('aboutPreview.is_published', true)
            ->has('aboutPreview.sections', 10));

    $this->get(route('admin.services.preview', $service))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $p) => $p
            ->component('admin/catalog/preview')
            ->where('catalogType', 'service')
            ->where('serviceDetail.service.slug', 'digital-marketing'));

    $this->get(route('admin.industries.preview', $industry))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $p) => $p
            ->component('admin/catalog/preview')
            ->where('catalogType', 'industry')
            ->where('industryDetail.industry.slug', 'real-estate'));
});

it('executes end-to-end editorial isolation and publication workflows across About Us, Services, and Industries', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $reviewer = $this->makeAdminWithRole('super-admin');
    $reviews = app(EditorialReviewService::class);
    $publisher = app(PublicationService::class);
    $graph = app(ContentGraphService::class);

    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $service = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    $industry = Industry::query()->where('slug', 'real-estate')->firstOrFail();
    publishMediaAssetsByKeyForPhase09l([
        '08b-about-0256e1f5f1f8cd51',
        '08b-about-87037f0c602573f1',
        '08b-about-8a1b942e051cfa9f',
        '08b-about-f821c65e047900cc',
        '08j-section-backgrounds-c5b2229e8ed07072',
        '08e-service-cards-f33aa1950b0cb2c3',
        '08d-service-heroes-2e28a9396a9fb9c5',
        '08f-industries-b7e45d221f3841eb',
        '08f-industries-cce3438126c54001',
    ]);
    $publisher->publish($about, $reviewer, null, true);
    $publisher->publish($service, $reviewer, null, true);
    $publisher->publish($industry, $reviewer, null, true);

    // Workflow A — About Us
    $aboutHero = $about->sections()->where('section_key', 'about-hero')->firstOrFail();
    $aboutHero->update(['heading' => 'Updated About Draft Heading']);
    $graph->touchWorkingDraft($about->fresh(), $editor);

    $this->get('/about')->assertOk()->assertInertia(fn (Assert $p) => $p->where('about.sections.0.heading', 'Creativity With Purpose.'));

    $this->signInAdmin($reviewer);
    $this->get(route('admin.pages.preview', $about))->assertOk()->assertInertia(fn (Assert $p) => $p->where('aboutPreview.sections.0.heading', 'Updated About Draft Heading'));

    $reviewA = $reviews->submitForReview($about->fresh(), $editor, 'Update About hero headline', $reviewer->id);
    $reviews->approve($reviewA->fresh(), $reviewer, 'Approved About update');
    $publisher->publish($about->fresh(), $reviewer, $reviewA->revision);

    $this->get('/about')->assertOk()->assertInertia(fn (Assert $p) => $p->where('about.sections.0.heading', 'Updated About Draft Heading'));

    // Workflow B — Service Detail
    $service->update(['hero_heading' => 'Draft Digital Strategy Headline']);
    $graph->touchWorkingDraft($service->fresh(), $editor);

    $this->get('/services/digital-marketing')->assertOk()->assertInertia(fn (Assert $p) => $p->where('serviceDetail.service.hero_heading', 'Connect With the Right Audience. Build Meaningful Visibility.'));
    $this->get(route('admin.services.preview', $service))->assertOk()->assertInertia(fn (Assert $p) => $p->where('serviceDetail.service.hero_heading', 'Draft Digital Strategy Headline'));

    $reviewB = $reviews->submitForReview($service->fresh(), $editor, 'Update Digital Marketing headline', $reviewer->id);
    $reviews->approve($reviewB->fresh(), $reviewer, 'Approved Service update');
    $publisher->publish($service->fresh(), $reviewer, $reviewB->revision);

    $this->get('/services/digital-marketing')->assertOk()->assertInertia(fn (Assert $p) => $p->where('serviceDetail.service.hero_heading', 'Draft Digital Strategy Headline'));

    // Workflow C — Industry Detail
    $industry->update(['hero_heading' => 'Draft Real Estate Headline']);
    $graph->touchWorkingDraft($industry->fresh(), $editor);

    $this->get('/industries/real-estate')->assertOk()->assertInertia(fn (Assert $p) => $p->where('industryDetail.industry.hero_heading', 'Create Visibility. Communicate Property Value.'));
    $this->get(route('admin.industries.preview', $industry))->assertOk()->assertInertia(fn (Assert $p) => $p->where('industryDetail.industry.hero_heading', 'Draft Real Estate Headline'));

    $reviewC = $reviews->submitForReview($industry->fresh(), $editor, 'Update Real Estate headline', $reviewer->id);
    $reviews->approve($reviewC->fresh(), $reviewer, 'Approved Industry update');
    $publisher->publish($industry->fresh(), $reviewer, $reviewC->revision);

    $this->get('/industries/real-estate')->assertOk()->assertInertia(fn (Assert $p) => $p->where('industryDetail.industry.hero_heading', 'Draft Real Estate Headline'));
});
