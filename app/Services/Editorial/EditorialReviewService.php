<?php

namespace App\Services\Editorial;

use App\Enums\AuditEvent;
use App\Enums\NotificationCategory;
use App\Enums\PublicationStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\FilmCampaign;
use App\Models\PublicationSchedule;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EditorialReviewService
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly PublicationValidator $validator,
        private readonly AdminNotificationService $notifications,
    ) {}

    public function submitForReview(
        Model $entity,
        Admin $submitter,
        ?string $notes = null,
        ?int $assignedReviewerId = null,
    ): ContentReview {
        abort_unless($submitter->hasPermission('content-reviews.submit'), 403);

        $alias = ContentTargets::aliasFor($entity);
        $entityId = (int) $entity->getKey();

        $issues = $this->validator->validate($entity);
        if ($issues !== []) {
            $messages = [];
            foreach ($issues as $issue) {
                $messages[$issue['field']][] = ($issue['section'] !== null ? "[{$issue['section']}] " : '').$issue['message'];
            }
            throw ValidationException::withMessages($messages);
        }

        if ($assignedReviewerId !== null) {
            $reviewer = Admin::query()->active()->find($assignedReviewerId);
            if ($reviewer === null || ! $reviewer->hasPermission('content-reviews.approve')) {
                throw ValidationException::withMessages(['assigned_reviewer_admin_id' => 'Selected reviewer must be an active administrator authorized to approve content.']);
            }
        }

        return DB::transaction(function () use ($entity, $submitter, $notes, $assignedReviewerId, $alias, $entityId): ContentReview {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entityId)->lockForUpdate()->firstOrFail();

            // Supersede any open pending review for this entity without modifying its revision.
            ContentReview::query()
                ->where('reviewable_type', $alias)
                ->where('reviewable_id', $entityId)
                ->where('status', ReviewStatus::Pending)
                ->update(['status' => ReviewStatus::Superseded]);

            $revision = $this->graph->createRevision(
                $locked,
                $submitter,
                $notes !== null && trim($notes) !== '' ? 'Submitted for review: '.trim($notes) : 'Submitted for editorial review'
            );

            // Keep already-published content live! Only move Draft -> InReview.
            $pubColumn = $locked instanceof FilmCampaign ? 'publication_status' : 'status';
            $currentStatus = $locked->getAttribute($pubColumn);
            if ($currentStatus === PublicationStatus::Draft || $currentStatus === 'draft') {
                $locked->forceFill([$pubColumn => PublicationStatus::InReview])->save();
            }

            $review = ContentReview::create([
                'reviewable_type' => $alias,
                'reviewable_id' => $entityId,
                'content_revision_id' => $revision->id,
                'status' => ReviewStatus::Pending,
                'submitted_by_admin_id' => $submitter->getKey(),
                'assigned_reviewer_admin_id' => $assignedReviewerId,
                'submission_notes' => $notes,
                'submitted_at' => now(),
            ]);

            Audit::recordModel(
                AuditEvent::ContentSubmittedForReview,
                $alias,
                $submitter,
                $locked,
                "Submitted revision v{$revision->version_number} for editorial review",
                null,
                ['review_id' => $review->id, 'revision_id' => $revision->id, 'version_number' => $revision->version_number, 'review_status' => ReviewStatus::Pending->value]
            );

            DB::afterCommit(function () use ($review, $revision, $submitter, $alias): void {
                $title = "Content review requested ({$alias} v{$revision->version_number})";
                $summary = "{$submitter->name} submitted revision v{$revision->version_number} for review.";
                $url = "/admin/reviews/{$review->id}";

                if ($review->assigned_reviewer_admin_id !== null) {
                    $assigned = Admin::query()->find($review->assigned_reviewer_admin_id);
                    if ($assigned !== null) {
                        $this->notifications->notify($assigned, NotificationCategory::Review, 'review.submitted', $title, $summary, $url, $review, "review-sub-{$review->id}");

                        return;
                    }
                }

                $this->notifications->notifyByPermission(
                    'content-reviews.approve',
                    NotificationCategory::Review,
                    'review.submitted',
                    $title,
                    $summary,
                    $url,
                    $review,
                    "review-sub-{$review->id}",
                    excludeAdminId: (int) $submitter->getKey()
                );
            });

            return $review->load(['revision', 'submittedByAdmin', 'assignedReviewer']);
        }, 3);
    }

    public function approve(ContentReview $review, Admin $reviewer, ?string $notes = null): ContentReview
    {
        abort_unless($reviewer->hasPermission('content-reviews.approve'), 403);

        return DB::transaction(function () use ($review, $reviewer, $notes): ContentReview {
            /** @var ContentReview $locked */
            $locked = ContentReview::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReviewStatus::Pending) {
                throw ValidationException::withMessages(['review' => 'Only pending reviews may be approved.']);
            }

            // Separation of duties: regular editors cannot approve their own submission.
            // Super Administrators are explicitly permitted single-owner agency approval, recorded in audit.
            if ($locked->submitted_by_admin_id === $reviewer->getKey() && ! $reviewer->isSuperAdministrator()) {
                abort(403, 'Submitters cannot approve their own content review.');
            }

            $entity = $locked->reviewable;
            $revision = $locked->revision;
            if ($entity === null || $revision === null
                || $revision->revisionable_type !== $locked->reviewable_type
                || $revision->revisionable_id !== $locked->reviewable_id) {
                throw ValidationException::withMessages(['review' => 'Review target or revision ownership could not be verified.']);
            }

            $issues = $this->validator->validate($entity, $revision);
            if ($issues !== []) {
                $messages = [];
                foreach ($issues as $issue) {
                    $messages[$issue['field']][] = $issue['message'];
                }
                throw ValidationException::withMessages($messages);
            }

            $locked->update([
                'status' => ReviewStatus::Approved,
                'reviewed_by_admin_id' => $reviewer->getKey(),
                'review_notes' => $notes,
                'reviewed_at' => now(),
            ]);

            $selfApproved = $locked->submitted_by_admin_id === $reviewer->getKey();
            Audit::recordModel(
                AuditEvent::ContentReviewApproved,
                $locked->reviewable_type,
                $reviewer,
                $entity,
                $selfApproved
                    ? "Super Administrator approved own revision v{$revision->version_number} under single-owner policy"
                    : "Approved revision v{$revision->version_number}",
                ['review_status' => ReviewStatus::Pending->value],
                ['review_id' => $locked->id, 'revision_id' => $revision->id, 'version_number' => $revision->version_number, 'review_status' => ReviewStatus::Approved->value]
            );

            DB::afterCommit(function () use ($locked, $revision, $reviewer): void {
                if ($locked->submitted_by_admin_id !== null && $locked->submitted_by_admin_id !== $reviewer->getKey()) {
                    $submitter = Admin::query()->find($locked->submitted_by_admin_id);
                    if ($submitter !== null) {
                        $this->notifications->notify(
                            $submitter,
                            NotificationCategory::Review,
                            'review.approved',
                            "Revision v{$revision->version_number} approved",
                            "{$reviewer->name} approved your submitted revision.",
                            "/admin/reviews/{$locked->id}",
                            $locked,
                            "review-app-{$locked->id}"
                        );
                    }
                }
            });

            return $locked->fresh(['revision', 'reviewedByAdmin', 'submittedByAdmin']) ?? $locked;
        }, 3);
    }

    public function requestChanges(ContentReview $review, Admin $reviewer, string $notes): ContentReview
    {
        abort_unless($reviewer->hasPermission('content-reviews.approve'), 403);

        if (trim($notes) === '') {
            throw ValidationException::withMessages(['review_notes' => 'Provide actionable feedback when requesting changes.']);
        }

        return DB::transaction(function () use ($review, $reviewer, $notes): ContentReview {
            /** @var ContentReview $locked */
            $locked = ContentReview::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReviewStatus::Pending) {
                throw ValidationException::withMessages(['review' => 'Only pending reviews can request changes.']);
            }

            $locked->update([
                'status' => ReviewStatus::ChangesRequested,
                'reviewed_by_admin_id' => $reviewer->getKey(),
                'review_notes' => trim($notes),
                'reviewed_at' => now(),
            ]);

            $entity = $locked->reviewable;
            if ($entity !== null) {
                $pubColumn = $entity instanceof FilmCampaign ? 'publication_status' : 'status';
                if ($entity->getAttribute($pubColumn) === PublicationStatus::InReview) {
                    $entity->forceFill([$pubColumn => PublicationStatus::Draft])->save();
                }

                Audit::recordModel(
                    AuditEvent::ContentChangesRequested,
                    $locked->reviewable_type,
                    $reviewer,
                    $entity,
                    'Requested changes on submitted revision',
                    ['review_status' => ReviewStatus::Pending->value],
                    ['review_id' => $locked->id, 'revision_id' => $locked->content_revision_id, 'review_status' => ReviewStatus::ChangesRequested->value]
                );
            }

            DB::afterCommit(function () use ($locked, $reviewer): void {
                if ($locked->submitted_by_admin_id !== null) {
                    $submitter = Admin::query()->find($locked->submitted_by_admin_id);
                    if ($submitter !== null) {
                        $this->notifications->notify(
                            $submitter,
                            NotificationCategory::Review,
                            'review.changes_requested',
                            'Changes requested on your submission',
                            "{$reviewer->name} requested updates before publication.",
                            "/admin/reviews/{$locked->id}",
                            $locked,
                            "review-chg-{$locked->id}"
                        );
                    }
                }
            });

            return $locked->fresh(['revision', 'reviewedByAdmin', 'submittedByAdmin']) ?? $locked;
        }, 3);
    }

    public function reject(ContentReview $review, Admin $reviewer, string $notes): ContentReview
    {
        abort_unless($reviewer->hasPermission('content-reviews.approve'), 403);

        if (trim($notes) === '') {
            throw ValidationException::withMessages(['review_notes' => 'Provide a reason when rejecting a review.']);
        }

        return DB::transaction(function () use ($review, $reviewer, $notes): ContentReview {
            /** @var ContentReview $locked */
            $locked = ContentReview::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReviewStatus::Pending) {
                throw ValidationException::withMessages(['review' => 'Only pending reviews may be rejected.']);
            }

            $locked->update([
                'status' => ReviewStatus::Rejected,
                'reviewed_by_admin_id' => $reviewer->getKey(),
                'review_notes' => trim($notes),
                'reviewed_at' => now(),
            ]);

            $entity = $locked->reviewable;
            if ($entity !== null) {
                $pubColumn = $entity instanceof FilmCampaign ? 'publication_status' : 'status';
                if ($entity->getAttribute($pubColumn) === PublicationStatus::InReview) {
                    $entity->forceFill([$pubColumn => PublicationStatus::Draft])->save();
                }

                Audit::recordModel(
                    AuditEvent::ContentReviewRejected,
                    $locked->reviewable_type,
                    $reviewer,
                    $entity,
                    'Rejected submitted revision',
                    ['review_status' => ReviewStatus::Pending->value],
                    ['review_id' => $locked->id, 'revision_id' => $locked->content_revision_id, 'review_status' => ReviewStatus::Rejected->value]
                );
            }

            return $locked->fresh(['revision', 'reviewedByAdmin', 'submittedByAdmin']) ?? $locked;
        }, 3);
    }

    public function revokeApproval(ContentReview $review, Admin $actor, string $reason): ContentReview
    {
        abort_unless($actor->hasPermission('content-reviews.approve'), 403);

        return DB::transaction(function () use ($review, $actor, $reason): ContentReview {
            /** @var ContentReview $locked */
            $locked = ContentReview::query()->whereKey($review->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReviewStatus::Approved) {
                throw ValidationException::withMessages(['review' => 'Only approved reviews can be revoked.']);
            }

            $locked->update([
                'status' => ReviewStatus::Revoked,
                'revoked_at' => now(),
                'review_notes' => trim(($locked->review_notes ? $locked->review_notes."\n" : '').'Revoked: '.$reason),
            ]);

            // Immediately cancel any pending publication schedule relying on this approval.
            PublicationSchedule::query()
                ->where('content_review_id', $locked->id)
                ->where('status', ScheduleStatus::Pending)
                ->update([
                    'status' => ScheduleStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancelled_by_admin_id' => $actor->getKey(),
                    'active_lock_key' => null,
                    'failure_reason' => 'Associated review approval was revoked.',
                ]);

            $entity = $locked->reviewable;
            if ($entity !== null) {
                Audit::recordModel(
                    AuditEvent::ContentReviewRevoked,
                    $locked->reviewable_type,
                    $actor,
                    $entity,
                    'Revoked revision approval',
                    ['review_status' => ReviewStatus::Approved->value],
                    ['review_id' => $locked->id, 'revision_id' => $locked->content_revision_id, 'review_status' => ReviewStatus::Revoked->value]
                );
            }

            return $locked->fresh() ?? $locked;
        }, 3);
    }
}
