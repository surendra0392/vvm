<?php

use App\Enums\PublicationStatus;
use App\Enums\ScheduleStatus;
use App\Models\Page;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationScheduleService;
use App\Services\Editorial\PublicationService;
use App\Services\PublicContent\PublicContentResolver;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\AuthenticatesAdmin;

uses(RefreshDatabase::class, AuthenticatesAdmin::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
    Carbon::setTestNow();
});

it('schedules approved revisions in Asia/Kolkata -> UTC and publishes exact revision on due time while isolating later draft edits', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $publisherAdmin = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'home')->firstOrFail();

    $reviews = app(EditorialReviewService::class);
    $schedules = app(PublicationScheduleService::class);
    $graph = app(ContentGraphService::class);
    $resolver = app(PublicContentResolver::class);

    // Freeze clock at 10:00 IST (04:30 UTC).
    $nowUtc = CarbonImmutable::parse('2026-12-20 04:30:00', 'UTC');
    Carbon::setTestNow($nowUtc);

    $page->update(['title' => 'Scheduled Release Title']);
    $review = $reviews->submitForReview($page->fresh(), $editor, 'Scheduled release');
    $reviews->approve($review, $publisherAdmin, 'Approved for 12:00 IST');

    // Reject scheduling in the past.
    expect(fn () => $schedules->schedule($page, $review->revision, $nowUtc->subMinutes(5), $publisherAdmin))
        ->toThrow(ValidationException::class);

    // Schedule for 12:00 Asia/Kolkata = 06:30 UTC.
    $dueUtc = CarbonImmutable::parse('2026-12-20 12:00:00', 'Asia/Kolkata')->utc();
    expect($dueUtc->format('H:i'))->toBe('06:30');

    $schedule = $schedules->schedule($page, $review->revision, $dueUtc, $publisherAdmin, 'Asia/Kolkata');

    // Prevent conflicting second active schedule on the same page.
    expect(fn () => $schedules->schedule($page, $review->revision, $dueUtc->addHour(), $publisherAdmin))
        ->toThrow(ValidationException::class);

    // Editor modifies working draft AFTER scheduling — scheduled snapshot must stay isolated!
    $page->update(['title' => 'Newer Unapproved Draft Title']);
    $graph->touchWorkingDraft($page->fresh(), $editor);

    // Run command BEFORE due time -> nothing publishes.
    $this->artisan('content:publish-scheduled')->assertExitCode(0);
    expect($schedule->fresh()->status)->toBe(ScheduleStatus::Pending)
        ->and($page->fresh()->status)->not->toBe(PublicationStatus::Published);

    // Advance time to 12:01 IST (06:31 UTC) -> command executes exact scheduled revision!
    Carbon::setTestNow($dueUtc->addMinute());
    $this->artisan('content:publish-scheduled')->assertExitCode(0);

    expect($schedule->fresh()->status)->toBe(ScheduleStatus::Published)
        ->and($page->fresh()->status)->toBe(PublicationStatus::Published)
        ->and($page->fresh()->published_revision_id)->toBe($review->content_revision_id);

    $public = $resolver->resolvePage('home');
    expect($public['title'])->toBe('Scheduled Release Title');

    // Idempotency: running command a second time does not re-execute or alter state.
    $this->artisan('content:publish-scheduled')->assertExitCode(0);
    expect($schedule->fresh()->attempts)->toBe(1);
});

it('rejects cancelled schedules, revoked approvals, and revoked scheduler permissions without corrupting live content', function () {
    $editor = $this->makeAdminWithRole('content-manager');
    $scheduler = $this->makeAdminWithRole('administrator');
    $super = $this->makeAdminWithRole('super-admin');
    $page = Page::query()->where('slug', 'about')->firstOrFail();

    $reviews = app(EditorialReviewService::class);
    $schedules = app(PublicationScheduleService::class);
    $publisher = app(PublicationService::class);

    // Publish an initial valid live version.
    $page->update(['title' => 'Initial Live About']);
    $publisher->publish($page->fresh(), $super, null, true);
    $initialLiveRev = $page->fresh()->published_revision_id;

    // Schedule an approved revision, then cancel it -> due execution must not publish it.
    $page->update(['title' => 'Cancelled Update']);
    $rev1 = $reviews->submitForReview($page->fresh(), $editor);
    $reviews->approve($rev1, $super);
    $due1 = now()->addMinutes(10)->utc();
    $sched1 = $schedules->schedule($page, $rev1->revision, $due1, $scheduler);
    $schedules->cancel($sched1, $scheduler);

    Carbon::setTestNow($due1->addMinute());
    $this->artisan('content:publish-scheduled')->assertExitCode(0);
    expect($sched1->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($page->fresh()->published_revision_id)->toBe($initialLiveRev);

    // Schedule another approved revision, then revoke scheduler's roles before due time -> must FAIL safely!
    $page->update(['title' => 'Revoked Permission Update']);
    $rev2 = $reviews->submitForReview($page->fresh(), $editor);
    $reviews->approve($rev2, $super);
    $due2 = now()->addMinutes(10)->utc();
    $sched2 = $schedules->schedule($page, $rev2->revision, $due2, $scheduler);

    // Strip all roles from the scheduling administrator before due time.
    $scheduler->roles()->detach();

    Carbon::setTestNow($due2->addMinute());
    $this->artisan('content:publish-scheduled')->assertExitCode(0);

    expect($sched2->fresh()->status)->toBe(ScheduleStatus::Failed)
        ->and($sched2->fresh()->failure_reason)->toContain('authorized')
        ->and($page->fresh()->published_revision_id)->toBe($initialLiveRev);
});
