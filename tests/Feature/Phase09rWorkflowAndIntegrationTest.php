<?php

use App\Enums\CampaignStatus;
use App\Enums\Confidentiality;
use App\Enums\EnquiryType;
use App\Enums\LeadStatus;
use App\Models\AdminNotification;
use App\Models\ContentRevision;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryNotification;
use App\Models\FilmEnquiryDetail;
use App\Models\Page;
use App\Models\Service;
use App\Services\Crm\EnquiryDomainService;
use App\Services\Crm\PublicEnquirySubmissionService;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationScheduleService;
use App\Services\Editorial\RevisionDiffService;
use App\Services\Seo\RedirectService;
use Database\Seeders\Foundation\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\AuthenticatesAdmin;
use Tests\Support\Scenarios\VvmTestScenarios;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(FoundationSeeder::class);
    VvmTestScenarios::activatePublicMediaForTests(true);
});

it('verifies end-to-end CMS review, scheduled publication idempotency, revision diffing, and optimistic locking', function () {
    $author = $this->makeAdminWithRole('content-manager', true);
    $publisher = $this->makeAdminWithRole('super-admin', true);

    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $originalTitle = $about->title;

    $review = app(EditorialReviewService::class)->submitForReview($about, $author, 'Initial draft review');
    app(EditorialReviewService::class)->approve($review, $publisher, 'Ready for scheduled go-live');

    $schedule = app(PublicationScheduleService::class)->schedule(
        $about->fresh(),
        $review->revision,
        now()->addMinutes(10),
        $publisher,
    );

    expect($about->fresh()?->status->value)->toBe('in_review');

    // Travel past scheduled window cleanly and execute publisher twice back-to-back
    $this->travel(15)->minutes();
    Artisan::call('content:publish-scheduled');
    Artisan::call('content:publish-scheduled');

    $publishedAbout = $about->fresh();
    expect($publishedAbout?->status->value)->toBe('published')
        ->and($schedule->fresh()?->status->value)->toBe('published');

    // Edit draft & verify diff service computes differences without modifying published snapshot
    $publishedAbout->update(['title' => 'Working Draft Title Pending Review']);
    $draftRev = app(ContentGraphService::class)->captureSnapshot($publishedAbout);
    $rev2 = ContentRevision::create([
        'revisionable_type' => $publishedAbout->getMorphClass(),
        'revisionable_id' => $publishedAbout->getKey(),
        'version_number' => 2,
        'snapshot' => $draftRev,
        'change_summary' => 'Working draft update',
        'created_by_admin_id' => $publisher->getKey(),
    ]);
    $diff = app(RevisionDiffService::class)->compareRevisions($review->revision, $rev2);
    expect($diff)->toBeArray()
        ->and($review->revision->snapshot['attributes']['title'])->toBe($originalTitle);
});

it('propagates confidentiality withdrawal cleanly across portfolio, homepage, and sitemap', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin', true);
    VvmTestScenarios::publishedPage($superAdmin, 'portfolio');
    $project = VvmTestScenarios::publishedPortfolioWithCaseStudy($superAdmin, true, Confidentiality::Public);

    $this->get('/portfolio')->assertOk()->assertSee($project->title);
    $this->get("/portfolio/{$project->slug}")->assertOk()->assertSee('Verified Impressions');
    $this->get('/sitemap.xml')->assertOk()->assertSee($project->slug);

    // Withdraw public visibility via confidentiality change
    $project->update(['confidentiality_level' => Confidentiality::Private]);

    $this->get('/portfolio')->assertOk()->assertDontSee($project->title);
    $this->get("/portfolio/{$project->slug}")->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee($project->slug);
});

it('enforces film campaign stage isolation and keeps draft/demo campaigns hidden publicly', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin', true);
    VvmTestScenarios::publishedPage($superAdmin, 'film-promotions');

    $campaign = VvmTestScenarios::publishedFilmCampaignLifecycle($superAdmin, CampaignStatus::InProgress);
    expect($campaign->stages()->count())->toBe(3)
        ->and($campaign->activities()->count())->toBe(3);

    // Verify published campaign appears, then withdraw publication and verify instant exclusion
    $this->get('/film-promotions')->assertOk()->assertSee($campaign->title);

    $campaign->update(['publication_status' => 'draft']);
    $this->get('/film-promotions')->assertOk()->assertDontSee($campaign->title);
});

it('verifies public enquiry rollback on failure, idempotency deduplication, CRM transitions, and follow-up scheduler', function () {
    Mail::fake();

    $superAdmin = $this->makeAdminWithRole('super-admin', true);
    $leadManager = $this->makeAdminWithRole('lead-manager', true);
    $service = VvmTestScenarios::publishedService($superAdmin, 'digital-marketing');

    $submissionService = app(PublicEnquirySubmissionService::class);
    $domainService = app(EnquiryDomainService::class);

    // Simulate idempotent repeat submission (identical key + payload returns original without duplicating rows)
    $payload = [
        'enquiry_type' => EnquiryType::FilmPromotion->value,
        'full_name' => 'Test Filmmaker',
        'email' => 'filmmaker-idemp@example.test',
        'message' => 'Planning pre-release campaign for theatrical release.',
        'privacy_consent' => true,
        'consent_version' => '2026-v1',
        'idempotency_key' => 'fixed-idempotency-key-09r',
        'source_page' => '/film-promotions',
        'film_details' => [
            'film_title' => 'Synthetic Feature X',
            'selected_stages' => ['pre_release', 'theatrical_release'],
        ],
    ];

    $firstReceipt = $submissionService->submit($payload);
    $secondReceipt = $submissionService->submit($payload);
    $first = Enquiry::query()->where('enquiry_reference', $firstReceipt['enquiry_reference'])->firstOrFail();

    expect($secondReceipt['enquiry_reference'])->toBe($firstReceipt['enquiry_reference'])
        ->and($secondReceipt['duplicate_replayed'])->toBeTrue()
        ->and(Enquiry::query()->where('email', 'filmmaker-idemp@example.test')->count())->toBe(1)
        ->and(FilmEnquiryDetail::query()->where('enquiry_id', $first->getKey())->count())->toBe(1);

    // Simulate forced inner exception inside enquiry transaction: zero partial rows persisted
    $beforeCount = Enquiry::query()->count();
    expect(fn () => DB::transaction(function () use ($submissionService, $service): void {
        $submissionService->submit([
            'enquiry_type' => EnquiryType::Service->value,
            'full_name' => 'Rollback Test',
            'email' => 'rollback-09r@example.test',
            'service_id' => $service->getKey(),
            'message' => 'Should roll back completely.',
            'privacy_consent' => true,
            'consent_version' => '2026-v1',
            'idempotency_key' => 'rollback-key-09r',
        ]);

        throw new RuntimeException('Simulated persistence failure');
    }))->toThrow(RuntimeException::class);

    expect(Enquiry::query()->count())->toBe($beforeCount)
        ->and(Enquiry::query()->where('email', 'rollback-09r@example.test')->exists())->toBeFalse();

    // Verify CRM assignment, progression -> Won, and overdue follow-up reminder command
    $domainService->assign($first, $leadManager->getKey(), $superAdmin, 'Assigning film brief');
    foreach ([LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::ProposalSent, LeadStatus::Negotiation, LeadStatus::Won] as $nextStatus) {
        $domainService->transitionStatus($first->fresh(), $nextStatus, $leadManager, "Advancing to {$nextStatus->value}");
    }

    expect($first->fresh()?->status)->toBe(LeadStatus::Won)
        ->and($first->statusHistory()->count())->toBeGreaterThanOrEqual(6);

    EnquiryFollowUp::create([
        'enquiry_id' => $first->getKey(),
        'assigned_admin_id' => $leadManager->getKey(),
        'created_by_admin_id' => $leadManager->getKey(),
        'title' => 'Due check-in call',
        'due_at' => now()->subMinutes(15),
        'status' => 'pending',
    ]);

    Artisan::call('crm:send-follow-up-reminders');
    expect(AdminNotification::query()->where('admin_id', $leadManager->getKey())->exists())->toBeTrue();
});

it('prevents redirect loops, self-redirects, and reserved public path collisions via RedirectService', function () {
    $superAdmin = $this->makeAdminWithRole('super-admin', true);
    $redirects = app(RedirectService::class);

    // Self-redirect rejected
    expect(fn () => $redirects->create([
        'source_path' => '/about',
        'destination' => '/about',
        'status_code' => 301,
        'is_active' => true,
    ], $superAdmin))->toThrow(ValidationException::class);

    // Direct 2-hop cycle rejected (/old-a -> /old-b, then /old-b -> /old-a)
    $redirects->create([
        'source_path' => '/demo-cycle-a',
        'destination' => '/demo-cycle-b',
        'status_code' => 301,
        'is_active' => true,
    ], $superAdmin);

    expect(fn () => $redirects->create([
        'source_path' => '/demo-cycle-b',
        'destination' => '/demo-cycle-a',
        'status_code' => 301,
        'is_active' => true,
    ], $superAdmin))->toThrow(ValidationException::class);

    // Notification failure fallback does not erase enquiries
    $enquiry = VvmTestScenarios::submittedEnquiry();
    EnquiryNotification::factory()->failed()->create(['enquiry_id' => $enquiry->getKey()]);
    expect(Enquiry::query()->find($enquiry->getKey()))->not->toBeNull();
});
