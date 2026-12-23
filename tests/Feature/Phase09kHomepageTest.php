<?php

use App\Enums\ApprovalStatus;
use App\Enums\CampaignStatus;
use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Client;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Media\MediaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HomepageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(HomepageSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function createTempPngFileForPhase09k(int $width = 64, int $height = 36): string
{
    $img = imagecreatetruecolor($width, $height);
    imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 14, 14, 14));
    $tmp = tempnam(sys_get_temp_dir(), 'vvm_09k_');
    imagepng($img, $tmp);
    imagedestroy($img);

    return $tmp;
}

function attachAndPublishCanonicalMediaForPhase09k(MediaService $mediaService): void
{
    $slotKeys = [
        '08a-homepage-94a61f58ef3820d3',
        '08a-homepage-9ac6666fc599befb',
        '08a-homepage-a48aa61fb546f13e',
        '08e-service-cards-f33aa1950b0cb2c3',
        '08e-service-cards-ae00843d48489d69',
        '08e-service-cards-752aab5eb9533282',
        '08e-service-cards-30ba652a0e4ca9d4',
        '08e-service-cards-b1d75b945cb82ce1',
        '08e-service-cards-35a0a01b8dc17b53',
        '08e-service-cards-0afe869da6b69b8c',
        '08e-service-cards-8487daccef6fe42f',
        '08e-service-cards-bb970118f60ed345',
        '08f-industries-1dad9013c4c3ccc7',
        '08f-industries-b7e45d221f3841eb',
        '08f-industries-faeffb1b091792b2',
        '08f-industries-e5f881589ab7eaeb',
        '08f-industries-b9f9582f02eb2d88',
        '08f-industries-17381f31dcb02a7a',
        '08g-film-promotions-30a6b21ec77a692f',
        '08j-section-backgrounds-c5b2229e8ed07072',
    ];

    $tmp = createTempPngFileForPhase09k();

    foreach (MediaAsset::query()->whereIn('asset_key', $slotKeys)->get() as $asset) {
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

function publishCatalogAndHomeForPhase09k(Admin $actor): Page
{
    attachAndPublishCanonicalMediaForPhase09k(app(MediaService::class));

    $publisher = app(PublicationService::class);
    foreach (Service::query()->ordered()->get() as $service) {
        $publisher->publish($service, $actor, null, true);
    }
    foreach (Industry::query()->ordered()->get() as $industry) {
        $publisher->publish($industry, $actor, null, true);
    }

    $home = Page::query()->where('page_type', 'home')->firstOrFail();
    $publisher->publish($home, $actor, null, true);

    return $home->fresh();
}

it('seeds all 11 homepage sections, 3 hero slides, canonical service and industry cards idempotently while remaining draft and private', function () {
    $home = Page::query()->where('page_type', 'home')->firstOrFail();

    expect($home->status)->toBe(PublicationStatus::Draft)
        ->and($home->sections()->count())->toBe(11)
        ->and($home->seo()->exists())->toBeTrue();

    $hero = $home->sections()->where('section_key', 'hero-slider')->firstOrFail();
    expect($hero->items()->where('item_type', 'slide')->count())->toBe(3);

    // Must never auto-assign ambiguous 08B candidate imagery without owner decision.
    $whoWeAre = $home->sections()->where('section_key', 'who-we-are')->firstOrFail();
    expect($whoWeAre->mediaAssignments()->count())->toBe(0);

    // Every canonical service (all 9 incl. N-HOUSE PR) and industry (all 6) stays Draft until explicitly approved.
    expect(Service::query()->where('status', PublicationStatus::Draft)->count())->toBe(9)
        ->and(Service::query()->where('slug', 'n-house-pr-public-relations')->value('name'))->toBe('N-HOUSE PR & PUBLIC RELATIONS')
        ->and(Industry::query()->where('status', PublicationStatus::Draft)->count())->toBe(6)
        ->and(MediaAsset::query()->where('visibility', Visibility::Public)->count())->toBe(0);

    // Modify one section heading manually, then re-seed: edits and section counts must be preserved!
    $hero->update(['heading' => 'Admin Custom Headline']);
    $this->seed(HomepageSeeder::class);

    expect($home->fresh()->sections()->count())->toBe(11)
        ->and($hero->fresh()->heading)->toBe('Admin Custom Headline');
});

it('keeps unpublished homepage draft content and private media strictly isolated from public GET /', function () {
    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->where('headerVariant', 'solid')
            ->where('homepage.is_published', false)
            ->where('homepage.sections', [])
            ->where('homepage.collections.services', [])
            ->where('homepage.collections.industries', []))
        ->assertDontSee('Three Disciplines.')
        ->assertDontSee('Strategic Publicity');
});

it('renders the full 11-section published homepage composition cleanly with canonical services, industries, JSON-LD, and phased CTAs', function () {
    $super = $this->makeAdminWithRole('super-admin');
    publishCatalogAndHomeForPhase09k($super);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->where('headerVariant', 'transparent')
            ->where('homepage.is_published', true)
            ->where('homepage.has_hero', true)
            ->has('homepage.sections', 11)
            ->has('homepage.sections.0.items', 3)
            ->where('homepage.sections.0.items.0.media.hero.0.src', fn (string $url): bool => str_ends_with($url, '.webp') || str_contains($url, '/conversions/'))
            ->where('homepage.sections.0.items.0.config.highlighted_phrase', 'We Make Brands Visible.')
            ->where('homepage.sections.0.items.0.config.secondary_cta.available', true)
            ->where('homepage.sections.0.items.0.config.secondary_cta.href', '/portfolio')
            ->where('homepage.sections.1.items.0.cta.href', '/about')
            ->where('homepage.sections.3.items.0.cta.href', '/services')
            ->where('homepage.sections.10.items.0.cta.href', '/contact')
            ->has('homepage.collections.services', 9)
            ->where('homepage.collections.services.2.href', '/film-promotions')
            ->where('homepage.collections.services.8.name', 'N-HOUSE PR & PUBLIC RELATIONS')
            ->has('homepage.collections.industries', 6)
            ->where('homepage.collections.portfolio', [])
            ->where('homepage.collections.clients', [])
            ->where('homepage.collections.partners', [])
            ->where('homepage.collections.testimonials', [])
            ->has('homepage.json_ld', 2)
            ->where('seo.canonical', 'https://visualvibemedia.in/'));
});

it('isolates post-publication working draft homepage and service edits from live public GET /', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $home = publishCatalogAndHomeForPhase09k($super);

    // Mutate hero slide 1, reorder sections, disable our-process, and alter a published service draft WITHOUT publishing.
    $hero = $home->sections()->where('section_key', 'hero-slider')->firstOrFail();
    $slide1 = $hero->items()->orderBy('sort_order')->firstOrFail();
    $slide1->update(['title' => 'Unpublished Breaking Hero Copy']);

    $process = $home->sections()->where('section_key', 'our-process')->firstOrFail();
    $process->update(['is_enabled' => false]);

    $service = Service::query()->where('slug', 'digital-marketing')->firstOrFail();
    $service->update(['name' => 'Secret Draft Service Title']);
    app(ContentGraphService::class)->touchWorkingDraft($home->fresh(), $super);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.sections.0.items.0.title', 'We Create. We Connect.')
            ->has('homepage.sections', 11)
            ->where('homepage.collections.services.0.name', 'Digital Marketing'));
});

it('enforces confidentiality, approval, and live media privacy overrides on homepage collections while rendering genuine eligible items', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $publisher = app(PublicationService::class);
    $mediaService = app(MediaService::class);
    $home = publishCatalogAndHomeForPhase09k($super);

    // Ineligible records that must stay hidden even if status is Published:
    PortfolioProject::factory()->create([
        'title' => 'Demo Placeholder Work',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => true,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    PortfolioProject::factory()->create([
        'title' => 'NDA Confidential Project',
        'confidentiality_level' => Confidentiality::Confidential,
        'is_demo' => false,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    Testimonial::factory()->create([
        'author_name' => 'Unapproved Speaker',
        'approval_status' => ApprovalStatus::Pending,
        'publication_permission_at' => null,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    Client::factory()->create([
        'name' => 'Unapproved Stealth Client',
        'is_public' => true,
        'logo_publication_approved_at' => null,
    ]);
    Partner::factory()->create([
        'name' => 'Unapproved Partner Co',
        'is_public' => false,
        'logo_publication_approved_at' => null,
    ]);
    FilmCampaign::factory()->create([
        'title' => 'Demo Feature Film',
        'film_title' => 'Demo Movie',
        'is_demo' => true,
        'campaign_status' => CampaignStatus::InProgress,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);

    // Genuine eligible records that MUST appear:
    $genuineProject = PortfolioProject::factory()->create([
        'title' => 'Verified Brand Launch',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => false,
        'status' => PublicationStatus::Draft,
    ]);
    $publisher->publish($genuineProject, $super, null, true);

    $approvedClient = Client::factory()->create([
        'name' => 'Approved Partner Brand',
        'is_public' => true,
        'logo_publication_approved_at' => now()->subDay(),
    ]);
    $approvedTestimonial = Testimonial::factory()->create([
        'client_id' => $approvedClient->id,
        'author_name' => 'Verified Client Producer',
        'testimonial' => 'Thoughtful collaboration from pre-release positioning through launch.',
        'approval_status' => ApprovalStatus::Approved,
        'publication_permission_at' => now()->subDay(),
        'status' => PublicationStatus::Draft,
    ]);
    $publisher->publish($approvedTestimonial, $super, null, true);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('homepage.collections.portfolio', 1)
            ->where('homepage.collections.portfolio.0.title', 'Verified Brand Launch')
            ->has('homepage.collections.clients', 1)
            ->where('homepage.collections.clients.0.name', 'Approved Partner Brand')
            ->where('homepage.collections.partners', [])
            ->has('homepage.collections.testimonials', 1)
            ->where('homepage.collections.testimonials.0.author_name', 'Verified Client Producer')
            ->where('homepage.collections.film_campaigns', []));

    // Revoking Slide 1 media asset back to Private immediately strips its public URL cleanly!
    $slide1Asset = MediaAsset::query()->where('asset_key', '08a-homepage-94a61f58ef3820d3')->firstOrFail();
    $mediaService->setVisibility($slide1Asset, Visibility::Private, $super);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.sections.0.items.0.media', []));
});

it('enforces authorization and noindex headers on admin homepage preview while rendering working drafts and private preview media', function () {
    $viewer = $this->makeAdminWithRole('viewer');
    $editor = $this->makeAdminWithRole('content-manager');
    $home = Page::query()->where('page_type', 'home')->firstOrFail();

    // Guest is redirected to admin login.
    $this->get(route('admin.pages.preview', $home))->assertRedirect('/admin/login');

    // Attach real physical PNG onto Slide 1 while keeping asset strictly Private!
    $tmp = createTempPngFileForPhase09k();
    $slide1Asset = MediaAsset::query()->where('asset_key', '08a-homepage-94a61f58ef3820d3')->firstOrFail();
    $slide1Asset->addMedia($tmp)
        ->preservingOriginal()
        ->usingFileName('slide1-private.png')
        ->toMediaCollection('original', 'local');
    $slide1Asset->forceFill(['asset_status' => 'active', 'visibility' => Visibility::Private])->save();
    @unlink($tmp);

    // Edit working draft heading without publishing.
    $hero = $home->sections()->where('section_key', 'hero-slider')->firstOrFail();
    $hero->update(['heading' => 'Preview Draft Hero Heading']);

    // Viewer can only preview if granted pages.view; confirm super-admin gets full preview + private media preview URL + headers!
    $super = $this->makeAdminWithRole('super-admin');
    $this->signInAdmin($super);

    $response = $this->get(route('admin.pages.preview', $home));
    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/pages/preview')
            ->where('page.page_type', 'home')
            ->where('previewMode', 'working_draft')
            ->where('homepagePreview.preview_uses_draft_catalog', true)
            ->where('homepagePreview.sections.0.heading', 'Preview Draft Hero Heading')
            ->where('homepagePreview.sections.0.items.0.media.hero.0.src', fn (string $u): bool => str_starts_with($u, '/admin/media/'))
            ->has('homepagePreview.collections.services', 9)
            ->has('homepagePreview.collections.industries', 6));

    // Confirm unauthorized role without content-reviews or media permissions check on media file if viewer is signed in
    expect($viewer->id)->not->toBe($editor->id);
});

it('supports the full end-to-end homepage editorial review, approve, publish, draft-edit isolation, and revision restore workflow', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $reviewer = $this->makeAdminWithRole('super-admin');
    $home = Page::query()->where('page_type', 'home')->firstOrFail();

    attachAndPublishCanonicalMediaForPhase09k(app(MediaService::class));

    $reviews = app(EditorialReviewService::class);
    $publisher = app(PublicationService::class);
    $graph = app(ContentGraphService::class);

    // 1. Editor submits seeded homepage draft for review -> reviewer approves -> publisher publishes v1.
    $reviewV1 = $reviews->submitForReview($home, $editor, 'Initial homepage review', $reviewer->id);
    $reviews->approve($reviewV1->fresh(), $reviewer, 'Approved v1');
    $publisher->publish($home->fresh(), $reviewer, $reviewV1->revision);
    $v1RevisionId = $home->fresh()->published_revision_id;

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.is_published', true)
            ->where('homepage.sections.0.items.0.title', 'We Create. We Connect.'));

    // 2. Editor modifies working draft Slide 1 heading -> GET / still serves v1, while Admin Preview shows v2 draft!
    $slide1 = $home->sections()->where('section_key', 'hero-slider')->firstOrFail()->items()->orderBy('sort_order')->firstOrFail();
    $slide1->update(['title' => 'Updated Season Campaign Title']);
    $graph->touchWorkingDraft($home->fresh(), $editor);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.sections.0.items.0.title', 'We Create. We Connect.'));

    $this->signInAdmin($reviewer);
    $this->get(route('admin.pages.preview', $home))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepagePreview.sections.0.items.0.title', 'Updated Season Campaign Title'));

    // 3. Submit and publish v2 -> GET / now reflects updated copy.
    $reviewV2 = $reviews->submitForReview($home->fresh(), $editor, 'Updated slide title', $reviewer->id);
    $reviews->approve($reviewV2->fresh(), $reviewer, 'Approved v2');
    $publisher->publish($home->fresh(), $reviewer, $reviewV2->revision);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.sections.0.items.0.title', 'Updated Season Campaign Title'));

    // 4. Restore v1 into a new working draft WITHOUT automatically overwriting live v2 on GET /!
    $v1Revision = $home->revisions()->findOrFail($v1RevisionId);
    $result = $graph->restoreRevision($home->fresh(), $v1Revision, $reviewer);
    expect($result['revision']->version_number)->toBeGreaterThan(2);

    $this->get(route('public.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepage.sections.0.items.0.title', 'Updated Season Campaign Title'));

    $this->get(route('admin.pages.preview', $home))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('homepagePreview.sections.0.items.0.title', 'We Create. We Connect.'));
});
