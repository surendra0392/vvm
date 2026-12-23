<?php

namespace App\Support\Admin;

use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\PublicationSchedule;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\PublicationService;
use App\Services\Editorial\PublicationValidator;
use App\Support\ContentTargets;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;

final class EditorialPresenter
{
    public function __construct(
        private readonly PublicationValidator $validator,
        private readonly ContentGraphService $graph,
    ) {}

    /** @return array<string, mixed> */
    public function context(Model $entity, Admin $admin): array
    {
        $alias = ContentTargets::aliasFor($entity);
        $entityId = (int) $entity->getKey();
        $pubColumn = $entity instanceof FilmCampaign ? 'publication_status' : 'status';
        $statusVal = $entity->getAttribute($pubColumn);
        $status = $statusVal instanceof BackedEnum ? $statusVal->value : (string) $statusVal;

        /** @var ContentRevision|null $publishedRev */
        $publishedRev = method_exists($entity, 'publishedRevision') ? $entity->publishedRevision()->first() : null;

        /** @var ContentReview|null $latestReview */
        $latestReview = ContentReview::query()
            ->with(['revision:id,version_number', 'submittedByAdmin:id,name', 'reviewedByAdmin:id,name', 'assignedReviewer:id,name'])
            ->where('reviewable_type', $alias)
            ->where('reviewable_id', $entityId)
            ->latest('submitted_at')
            ->latest('id')
            ->first();

        $approvedRevisions = ContentReview::query()
            ->with('revision:id,version_number,change_summary,created_at')
            ->where('reviewable_type', $alias)
            ->where('reviewable_id', $entityId)
            ->where('status', ReviewStatus::Approved)
            ->latest('reviewed_at')
            ->limit(10)
            ->get()
            ->filter(fn (ContentReview $r): bool => $r->revision !== null)
            ->map(fn (ContentReview $r): array => [
                'review_id' => $r->id,
                'revision_id' => $r->content_revision_id,
                'version_number' => $r->revision?->version_number,
                'change_summary' => $r->revision?->change_summary,
                'approved_at' => $r->reviewed_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        /** @var PublicationSchedule|null $activeSchedule */
        $activeSchedule = PublicationSchedule::query()
            ->with('revision:id,version_number')
            ->where('schedulable_type', $alias)
            ->where('schedulable_id', $entityId)
            ->where('status', ScheduleStatus::Pending)
            ->first();

        $draftMovedAheadOfReview = $latestReview !== null
            && $latestReview->status === ReviewStatus::Pending
            && $latestReview->revision !== null
            && $this->graph->workingDraftDiffersFromRevision($entity, $latestReview->revision);

        $reviewers = Admin::query()
            ->active()
            ->whereHas('roles.permissions', fn ($q) => $q->where('key', 'content-reviews.approve'))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Admin $a): array => ['id' => $a->id, 'name' => $a->name])
            ->values()
            ->all();

        return [
            'type' => $alias,
            'id' => $entityId,
            'status' => $status,
            'published_at' => $entity->getAttribute('published_at')?->toIso8601String(),
            'lock_version' => (int) ($entity->getAttribute('lock_version') ?? 1),
            'has_unpublished_changes' => (bool) ($entity->getAttribute('has_unpublished_changes') ?? false),
            'published_revision' => $publishedRev !== null ? [
                'id' => $publishedRev->id,
                'version_number' => $publishedRev->version_number,
                'created_at' => $publishedRev->created_at->toIso8601String(),
            ] : null,
            'latest_review' => $latestReview !== null ? [
                'id' => $latestReview->id,
                'status' => $latestReview->status->value,
                'version_number' => $latestReview->revision?->version_number,
                'revision_id' => $latestReview->content_revision_id,
                'submitted_by' => $latestReview->submittedByAdmin?->name,
                'reviewed_by' => $latestReview->reviewedByAdmin?->name,
                'submission_notes' => $latestReview->submission_notes,
                'review_notes' => $latestReview->review_notes,
                'submitted_at' => $latestReview->submitted_at->toIso8601String(),
                'reviewed_at' => $latestReview->reviewed_at?->toIso8601String(),
                'draft_moved_ahead' => $draftMovedAheadOfReview,
            ] : null,
            'approved_revisions' => $approvedRevisions,
            'active_schedule' => $activeSchedule !== null ? [
                'id' => $activeSchedule->id,
                'revision_id' => $activeSchedule->content_revision_id,
                'version_number' => $activeSchedule->revision?->version_number,
                'scheduled_for' => $activeSchedule->scheduled_for->utc()->toIso8601String(),
                'timezone' => $activeSchedule->timezone,
            ] : null,
            'validation_issues' => $this->validator->validate($entity),
            'eligible_reviewers' => $reviewers,
            'can' => [
                'submit_review' => $admin->hasPermission('content-reviews.submit'),
                'approve_review' => $admin->hasPermission('content-reviews.approve'),
                'publish' => $admin->hasPermission(PublicationService::publishPermissionFor($alias)),
                'direct_publish' => ($admin->isSuperAdministrator() || $admin->hasPermission('content-reviews.approve'))
                    && $admin->hasPermission(PublicationService::publishPermissionFor($alias)),
                'schedule' => $admin->hasAllPermissions(['content-reviews.schedule', PublicationService::publishPermissionFor($alias)]),
            ],
        ];
    }

    /**
     * @param  iterable<int, MediaAssignment>  $assignments
     * @return list<array<string, mixed>>
     */
    public function presentMediaAssignments(iterable $assignments): array
    {
        $rows = [];
        foreach ($assignments as $a) {
            /** @var MediaAsset|null $asset */
            $asset = $a->mediaAsset;
            $rows[] = [
                'id' => $a->id,
                'media_asset_id' => $a->media_asset_id,
                'collection_key' => $a->collection_key->value,
                'sort_order' => $a->sort_order,
                'alt_text_override' => $a->alt_text_override,
                'caption_override' => $a->caption_override,
                'asset' => $asset !== null ? [
                    'id' => $asset->id,
                    'title' => $asset->title,
                    'original_filename' => $asset->original_filename,
                    'visibility' => $asset->visibility->value,
                    'asset_status' => $asset->asset_status->value,
                    'mime_type' => $asset->mime_type,
                    'width' => $asset->width,
                    'height' => $asset->height,
                    'thumbnail_url' => $asset->publicUrl('thumb') ?? "/admin/media/{$asset->id}/file?variant=thumb",
                ] : null,
            ];
        }

        return $rows;
    }
}
