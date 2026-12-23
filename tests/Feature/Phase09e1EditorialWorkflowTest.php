<?php

use App\Enums\ApprovalStatus;
use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Enums\Visibility;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\Testimonial;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationScheduleService;
use App\Services\Editorial\PublicationService;
use App\Services\PublicContent\PublicContentResolver;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('isolates working draft edits and child sections from the live published revision', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $reviewer = $this->makeAdminWithRole('administrator');
    $page = Page::query()->where('slug', 'home')->firstOrFail();

    $section = PageSection::create([
        'page_id' => $page->id,
        'section_key' => 'hero-main',
        'section_type' => 'hero',
        'internal_label' => 'Homepage Hero',
        'heading' => 'Published Hero Headline',
        'body' => '<p>Approved public copy.</p>',
        'is_enabled' => true,
        'sort_order' => 1,
    ]);
    $section->items()->create([
        'item_type' => 'slide',
        'title' => 'Slide One Live',
        'link_label' => 'Start Project',
        'link_url' => '/contact',
        'is_enabled' => true,
        'sort_order' => 0,
    ]);

    $reviews = app(EditorialReviewService::class);
    $publisher = app(PublicationService::class);
    $graph = app(ContentGraphService::class);
    $resolver = app(PublicContentResolver::class);

    // 1. Editor submits working draft for review -> creates immutable revision snapshot.
    $review = $reviews->submitForReview($page, $editor, 'Ready for launch', $reviewer->id);
    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->revision->snapshot['schema_version'])->toBe(2);

    // 2. Editor modifies working draft & child section AFTER submission; submitted snapshot must NOT change!
    $page->update(['title' => 'Unpublished Draft Title']);
    $section->update(['heading' => 'Unpublished Draft Hero Headline']);
    $graph->touchWorkingDraft($page->fresh(), $editor);

    expect($graph->workingDraftDiffersFromRevision($page->fresh(), $review->revision))->toBeTrue()
        ->and($review->revision->fresh()->snapshot['attributes']['title'])->not->toBe('Unpublished Draft Title');

    // 3. Separation of duties: Content Manager cannot self-approve their own submission!
    expect(fn () => $reviews->approve($review, $editor, 'Self approve'))
        ->toThrow(HttpException::class);

    // 4. Reviewer approves exact immutable submitted revision, then publishes it.
    $approved = $reviews->approve($review->fresh(), $reviewer, 'Verified copy and CTAs');
    expect($approved->status)->toBe(ReviewStatus::Approved);

    $publisher->publish($page->fresh(), $reviewer, $review->revision);

    // 5. PublicContentResolver MUST serve the exact published revision snapshot, NOT the mutable working draft!
    $publicHome = $resolver->resolvePage('home');
    expect($publicHome)->not->toBeNull()
        ->and($publicHome['title'])->not->toBe('Unpublished Draft Title')
        ->and($publicHome['sections'])->toHaveCount(1)
        ->and($publicHome['sections'][0]['heading'])->toBe('Published Hero Headline')
        ->and($publicHome['sections'][0]['items'][0]['title'])->toBe('Slide One Live');
});

it('handles request-changes, rejection, approval revocation cancelling schedules, and archive exclusion', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $reviewer = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'about')->firstOrFail();

    $reviews = app(EditorialReviewService::class);
    $schedules = app(PublicationScheduleService::class);
    $publisher = app(PublicationService::class);
    $resolver = app(PublicContentResolver::class);

    // Request changes workflow
    $rev1 = $reviews->submitForReview($page, $editor, 'First pass');
    $reviews->requestChanges($rev1, $reviewer, 'Please expand agency mission copy.');
    expect($rev1->fresh()->status)->toBe(ReviewStatus::ChangesRequested);

    // Rejection workflow
    $rev2 = $reviews->submitForReview($page, $editor, 'Second pass');
    $reviews->reject($rev2, $reviewer, 'Needs brand signoff');
    expect($rev2->fresh()->status)->toBe(ReviewStatus::Rejected);

    // Approve + schedule + revoke -> revoking MUST cancel the pending schedule!
    $rev3 = $reviews->submitForReview($page, $editor, 'Final approved pass');
    $reviews->approve($rev3, $reviewer, 'Approved');
    $schedule = $schedules->schedule($page, $rev3->revision, now()->addHours(2)->utc(), $reviewer);
    expect($schedule->status)->toBe(ScheduleStatus::Pending);

    $reviews->revokeApproval($rev3->fresh(), $reviewer, 'Legal review requested hold');
    expect($rev3->fresh()->status)->toBe(ReviewStatus::Revoked)
        ->and($schedule->fresh()->status)->toBe(ScheduleStatus::Cancelled);

    // Direct publish by authorized Super Admin -> Archive -> excluded from public resolver -> Restore to draft
    $publisher->publish($page->fresh(), $reviewer, null, true);
    expect($resolver->resolvePage('about'))->not->toBeNull();

    $publisher->archive($page->fresh(), $reviewer);
    expect($page->fresh()->status)->toBe(PublicationStatus::Archived)
        ->and($resolver->resolvePage('about'))->toBeNull();

    $publisher->restoreToDraft($page->fresh(), $reviewer);
    expect($page->fresh()->status)->toBe(PublicationStatus::Draft);
});

it('blocks unauthorized review approval and enforces publication validation preserving live revisions', function () {
    $viewer = $this->makeAdminWithRole('viewer');
    $super = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'home')->firstOrFail();

    $reviews = app(EditorialReviewService::class);
    $publisher = app(PublicationService::class);

    // Publish valid version first.
    $publisher->publish($page, $super, null, true);
    $liveRevId = $page->fresh()->published_revision_id;

    // Submit review, then confirm viewer cannot approve or publish via HTTP routes.
    $review = $reviews->submitForReview($page->fresh(), $super, 'Check permissions');
    $this->signInAdmin($viewer);
    $this->post("/admin/reviews/{$review->id}/approve")->assertForbidden();
    $this->post("/admin/editorial/page/{$page->id}/publish", ['direct_publish' => true])->assertForbidden();

    // Create invalid content states that PublicationValidator MUST reject:
    // 1. Demo portfolio project
    $demoProject = PortfolioProject::factory()->create([
        'title' => 'Demo Placeholder',
        'confidentiality_level' => Confidentiality::Public,
        'is_demo' => true,
        'status' => PublicationStatus::Draft,
    ]);
    expect(fn () => $publisher->publish($demoProject, $super, null, true))
        ->toThrow(ValidationException::class);

    // 2. Confidential portfolio project
    $confProject = PortfolioProject::factory()->create([
        'title' => 'NDA Client Project',
        'confidentiality_level' => Confidentiality::Confidential,
        'is_demo' => false,
        'status' => PublicationStatus::Draft,
    ]);
    expect(fn () => $publisher->publish($confProject, $super, null, true))
        ->toThrow(ValidationException::class);

    // 3. Unapproved testimonial
    $testimonial = Testimonial::factory()->create([
        'approval_status' => ApprovalStatus::Pending,
        'publication_permission_at' => null,
        'status' => PublicationStatus::Draft,
    ]);
    expect(fn () => $publisher->publish($testimonial, $super, null, true))
        ->toThrow(ValidationException::class);

    // 4. Page assigned a private media asset -> publish fails and live revision remains untouched!
    $privateAsset = MediaAsset::factory()->create(['visibility' => Visibility::Private]);
    $page->mediaAssignments()->create([
        'media_asset_id' => $privateAsset->id,
        'collection_key' => 'hero',
        'sort_order' => 0,
    ]);
    expect(fn () => $publisher->publish($page->fresh(), $super, null, true))
        ->toThrow(ValidationException::class);
    expect($page->fresh()->published_revision_id)->toBe($liveRevId);
});

it('keeps reusable block draft edits isolated from live published pages', function () {
    $super = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'services')->firstOrFail();
    $publisher = app(PublicationService::class);
    $resolver = app(PublicContentResolver::class);

    $block = ReusableBlock::create([
        'name' => 'Agency CTA',
        'block_key' => 'agency-cta',
        'block_type' => 'cta',
        'heading' => 'Published CTA Heading',
        'body' => '<p>Published CTA body.</p>',
        'status' => PublicationStatus::Draft,
    ]);
    $publisher->publish($block, $super, null, true);

    $section = PageSection::create([
        'page_id' => $page->id,
        'section_key' => 'cta-band',
        'section_type' => 'cta',
        'internal_label' => 'CTA Band',
        'is_enabled' => true,
        'sort_order' => 1,
    ]);
    $section->reusableBlocks()->attach($block->id, ['sort_order' => 0]);
    $publisher->publish($page->fresh(), $super, null, true);

    // Mutate reusable block working draft WITHOUT publishing it.
    $block->update(['heading' => 'Unpublished Draft CTA']);

    $resolved = $resolver->resolvePage('services');
    expect($resolved['sections'][0]['reusable_blocks'][0]['heading'])->toBe('Published CTA Heading');
});
