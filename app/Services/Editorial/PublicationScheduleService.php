<?php

namespace App\Services\Editorial;

use App\Enums\AuditEvent;
use App\Enums\NotificationCategory;
use App\Enums\PublicationStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\PublicationSchedule;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PublicationScheduleService
{
    public const int MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly PublicationService $publication,
        private readonly PublicationValidator $validator,
        private readonly AdminNotificationService $notifications,
    ) {}

    public function schedule(
        Model $entity,
        ContentRevision $revision,
        CarbonInterface $scheduledForUtc,
        Admin $actor,
        string $timezone = 'Asia/Kolkata',
    ): PublicationSchedule {
        $alias = ContentTargets::aliasFor($entity);
        $entityId = (int) $entity->getKey();

        abort_unless(
            $actor->hasAllPermissions(['content-reviews.schedule', PublicationService::publishPermissionFor($alias)]),
            403
        );

        $utc = CarbonImmutable::instance($scheduledForUtc)->utc();
        if ($utc->lessThanOrEqualTo(now()->utc())) {
            throw ValidationException::withMessages(['scheduled_for' => 'Scheduled publication time must be in the future.']);
        }

        if ($revision->revisionable_type !== $alias || $revision->revisionable_id !== $entityId) {
            throw ValidationException::withMessages(['content_revision_id' => 'The selected revision does not belong to this content record.']);
        }

        return DB::transaction(function () use ($entity, $revision, $utc, $actor, $timezone, $alias, $entityId): PublicationSchedule {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entityId)->lockForUpdate()->firstOrFail();

            $approvedReview = ContentReview::query()
                ->where('reviewable_type', $alias)
                ->where('reviewable_id', $entityId)
                ->where('content_revision_id', $revision->id)
                ->where('status', ReviewStatus::Approved)
                ->latest('reviewed_at')
                ->first();

            if ($approvedReview === null) {
                throw ValidationException::withMessages(['content_revision_id' => 'Only an approved immutable revision may be scheduled for publication.']);
            }

            $issues = $this->validator->validate($locked, $revision);
            if ($issues !== []) {
                $messages = [];
                foreach ($issues as $issue) {
                    $messages[$issue['field']][] = $issue['message'];
                }
                throw ValidationException::withMessages($messages);
            }

            $lockKey = PublicationSchedule::lockKeyFor($alias, $entityId);
            if (PublicationSchedule::query()->where('active_lock_key', $lockKey)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['scheduled_for' => 'An active publication schedule already exists for this record. Reschedule or cancel it first.']);
            }

            $schedule = PublicationSchedule::create([
                'schedulable_type' => $alias,
                'schedulable_id' => $entityId,
                'content_revision_id' => $revision->id,
                'content_review_id' => $approvedReview->id,
                'scheduled_for' => $utc,
                'timezone' => $timezone,
                'scheduled_by_admin_id' => $actor->getKey(),
                'status' => ScheduleStatus::Pending,
                'active_lock_key' => $lockKey,
            ]);

            Audit::recordModel(
                AuditEvent::ContentScheduled,
                $alias,
                $actor,
                $locked,
                "Scheduled revision v{$revision->version_number} for {$utc->toIso8601String()}",
                null,
                ['schedule_id' => $schedule->id, 'revision_id' => $revision->id, 'version_number' => $revision->version_number, 'schedule_status' => ScheduleStatus::Pending->value]
            );

            return $schedule->load(['revision', 'review', 'scheduledByAdmin']);
        }, 3);
    }

    public function reschedule(
        PublicationSchedule $schedule,
        CarbonInterface $newUtc,
        Admin $actor,
        string $timezone = 'Asia/Kolkata',
    ): PublicationSchedule {
        abort_unless(
            $actor->hasAllPermissions(['content-reviews.schedule', PublicationService::publishPermissionFor($schedule->schedulable_type)]),
            403
        );

        $utc = CarbonImmutable::instance($newUtc)->utc();
        if ($utc->lessThanOrEqualTo(now()->utc())) {
            throw ValidationException::withMessages(['scheduled_for' => 'Rescheduled publication time must be in the future.']);
        }

        return DB::transaction(function () use ($schedule, $utc, $actor, $timezone): PublicationSchedule {
            /** @var PublicationSchedule $locked */
            $locked = PublicationSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ScheduleStatus::Pending) {
                throw ValidationException::withMessages(['schedule' => 'Only pending schedules can be rescheduled.']);
            }

            $locked->update([
                'scheduled_for' => $utc,
                'timezone' => $timezone,
                'scheduled_by_admin_id' => $actor->getKey(),
                'failure_reason' => null,
            ]);

            $entity = $locked->schedulable;
            if ($entity !== null) {
                Audit::recordModel(
                    AuditEvent::ContentScheduled,
                    $locked->schedulable_type,
                    $actor,
                    $entity,
                    "Rescheduled publication to {$utc->toIso8601String()}",
                    null,
                    ['schedule_id' => $locked->id, 'revision_id' => $locked->content_revision_id, 'schedule_status' => ScheduleStatus::Pending->value]
                );
            }

            return $locked->fresh(['revision', 'review']) ?? $locked;
        }, 3);
    }

    public function cancel(PublicationSchedule $schedule, Admin $actor): PublicationSchedule
    {
        abort_unless(
            $actor->hasAllPermissions(['content-reviews.schedule', PublicationService::publishPermissionFor($schedule->schedulable_type)]),
            403
        );

        return DB::transaction(function () use ($schedule, $actor): PublicationSchedule {
            /** @var PublicationSchedule $locked */
            $locked = PublicationSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ScheduleStatus::Pending) {
                throw ValidationException::withMessages(['schedule' => 'Only pending schedules can be cancelled.']);
            }

            $locked->update([
                'status' => ScheduleStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by_admin_id' => $actor->getKey(),
                'active_lock_key' => null,
            ]);

            $entity = $locked->schedulable;
            if ($entity !== null) {
                Audit::recordModel(
                    AuditEvent::ContentScheduleCancelled,
                    $locked->schedulable_type,
                    $actor,
                    $entity,
                    'Cancelled scheduled publication',
                    ['schedule_status' => ScheduleStatus::Pending->value],
                    ['schedule_id' => $locked->id, 'schedule_status' => ScheduleStatus::Cancelled->value]
                );
            }

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    /** @return array{published: int, failed: int, skipped: int} */
    public function processDueSchedules(int $batchSize = 25): array
    {
        $ids = PublicationSchedule::query()
            ->due()
            ->orderBy('scheduled_for')
            ->limit($batchSize)
            ->pluck('id')
            ->all();

        $stats = ['published' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($ids as $id) {
            $outcome = $this->executeSchedule((int) $id);
            $stats[$outcome]++;
        }

        return $stats;
    }

    /** @return 'published'|'failed'|'skipped' */
    public function executeSchedule(int $scheduleId): string
    {
        // Step 1: Atomically claim schedule with row lock so concurrent workers cannot double-run.
        $claimed = DB::transaction(function () use ($scheduleId): ?PublicationSchedule {
            /** @var PublicationSchedule|null $schedule */
            $schedule = PublicationSchedule::query()->whereKey($scheduleId)->lockForUpdate()->first();
            if ($schedule === null
                || $schedule->status !== ScheduleStatus::Pending
                || $schedule->scheduled_for->isFuture()) {
                return null;
            }

            $schedule->update([
                'status' => ScheduleStatus::Processing,
                'attempts' => $schedule->attempts + 1,
            ]);

            return $schedule;
        }, 3);

        if ($claimed === null) {
            return 'skipped';
        }

        try {
            $entity = $claimed->schedulable;
            $revision = $claimed->revision;
            $review = $claimed->review;
            $actor = $claimed->scheduledByAdmin;

            if ($entity === null || (method_exists($entity, 'trashed') && $entity->trashed())) {
                return $this->failPermanently($claimed, 'Target content no longer exists or has been deleted.');
            }

            $pubColumn = $entity instanceof FilmCampaign ? 'publication_status' : 'status';
            if ($entity->getAttribute($pubColumn) === PublicationStatus::Archived) {
                return $this->failPermanently($claimed, 'Archived content cannot be published by schedule.');
            }

            if ($revision === null
                || $revision->revisionable_type !== $claimed->schedulable_type
                || $revision->revisionable_id !== $claimed->schedulable_id) {
                return $this->failPermanently($claimed, 'Scheduled revision ownership could not be verified.');
            }

            if ($review === null || $review->status !== ReviewStatus::Approved || $review->content_revision_id !== $revision->id) {
                return $this->failPermanently($claimed, 'Scheduled revision approval is no longer active or was revoked.');
            }

            if ($actor === null || ! $actor->securityEligible()
                || ! $actor->hasAllPermissions(['content-reviews.schedule', PublicationService::publishPermissionFor($claimed->schedulable_type)])) {
                return $this->failPermanently($claimed, 'Scheduling administrator is no longer active or authorized to publish.');
            }

            $this->publication->publish($entity, $actor, $revision, allowDirectPublish: false);

            DB::transaction(function () use ($claimed): void {
                PublicationSchedule::query()->whereKey($claimed->id)->lockForUpdate()->update([
                    'status' => ScheduleStatus::Published,
                    'executed_at' => now(),
                    'failure_reason' => null,
                    'active_lock_key' => null,
                ]);
            }, 3);

            $this->notifications->notify(
                $actor,
                NotificationCategory::Publication,
                'schedule.published',
                "Scheduled publication completed ({$claimed->schedulable_type} v{$revision->version_number})",
                "Revision v{$revision->version_number} was published on schedule.",
                '/admin/publication-schedule',
                $claimed,
                "sched-pub-{$claimed->id}"
            );

            return 'published';
        } catch (ValidationException $e) {
            $reason = implode(' ', array_map(fn (array $msgs): string => implode(' ', $msgs), $e->errors()));

            return $this->failPermanently($claimed, $reason !== '' ? $reason : $e->getMessage());
        } catch (Throwable $e) {
            if ($claimed->attempts < self::MAX_ATTEMPTS) {
                PublicationSchedule::query()->whereKey($claimed->id)->update([
                    'status' => ScheduleStatus::Pending,
                    'failure_reason' => substr($e->getMessage(), 0, 500),
                ]);

                return 'failed';
            }

            return $this->failPermanently($claimed, $e->getMessage());
        }
    }

    /** @return 'failed' */
    private function failPermanently(PublicationSchedule $schedule, string $reason): string
    {
        $cleanReason = substr(trim($reason), 0, 500);

        DB::transaction(function () use ($schedule, $cleanReason): void {
            PublicationSchedule::query()->whereKey($schedule->id)->lockForUpdate()->update([
                'status' => ScheduleStatus::Failed,
                'failed_at' => now(),
                'failure_reason' => $cleanReason,
                'active_lock_key' => null,
            ]);
        }, 3);

        $entity = $schedule->schedulable;
        $actor = $schedule->scheduledByAdmin;

        Audit::recordModel(
            AuditEvent::ContentScheduleFailed,
            $schedule->schedulable_type,
            $actor,
            $entity,
            "Scheduled publication failed: {$cleanReason}",
            ['schedule_status' => ScheduleStatus::Processing->value],
            ['schedule_id' => $schedule->id, 'revision_id' => $schedule->content_revision_id, 'schedule_status' => ScheduleStatus::Failed->value]
        );

        if ($actor !== null && $actor->isEligible()) {
            $this->notifications->notify(
                $actor,
                NotificationCategory::Publication,
                'schedule.failed',
                "Scheduled publication failed ({$schedule->schedulable_type})",
                $cleanReason,
                '/admin/publication-schedule',
                $schedule,
                "sched-fail-{$schedule->id}"
            );
        }

        return 'failed';
    }
}
