<?php

namespace App\Services\Editorial;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\PublicationSchedule;
use App\Models\Service;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Seo\PublicCacheInvalidator;
use App\Services\Seo\RedirectService;
use App\Support\Admin\Audit;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PublicationService
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly PublicationValidator $validator,
        private readonly RedirectService $redirects,
        private readonly CanonicalUrlResolver $canonical,
        private readonly PublicCacheInvalidator $cacheInvalidator,
    ) {}

    public static function publishPermissionFor(string $alias): string
    {
        return match ($alias) {
            'page' => 'pages.publish',
            'service' => 'services.publish',
            'industry' => 'industries.publish',
            'portfolio-project' => 'portfolio.publish',
            'case-study' => 'case-studies.publish',
            'film-campaign' => 'film-campaigns.publish',
            'reusable-block' => 'reusable-blocks.publish',
            'faq' => 'faqs.publish',
            'testimonial' => 'testimonials.publish',
            default => throw new \InvalidArgumentException("No publish permission mapped for {$alias}."),
        };
    }

    public function publish(
        Model $entity,
        Admin $actor,
        ?ContentRevision $revision = null,
        bool $allowDirectPublish = false,
    ): Model {
        $alias = ContentTargets::aliasFor($entity);
        $permission = self::publishPermissionFor($alias);
        abort_unless($actor->hasPermission($permission), 403);

        return DB::transaction(function () use ($entity, $actor, $revision, $allowDirectPublish, $alias): Model {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entity->getKey())->lockForUpdate()->firstOrFail();
            $entityId = (int) $locked->getKey();
            $previousPublishedSlug = null;
            $prevRevId = $locked->getAttribute('published_revision_id');
            if (is_numeric($prevRevId)) {
                /** @var ContentRevision|null $prevRev */
                $prevRev = ContentRevision::query()->find((int) $prevRevId);
                $prevSnap = $prevRev?->snapshot;
                $prevSlug = is_array($prevSnap['attributes'] ?? null) ? ($prevSnap['attributes']['slug'] ?? null) : null;
                if (is_string($prevSlug) && $prevSlug !== '') {
                    $previousPublishedSlug = $prevSlug;
                }
            }

            $targetRevision = $revision;
            if ($targetRevision !== null) {
                if ($targetRevision->revisionable_type !== $alias || $targetRevision->revisionable_id !== $entityId) {
                    throw ValidationException::withMessages(['revision_id' => 'The specified revision does not belong to this content record.']);
                }

                $hasApprovedReview = ContentReview::query()
                    ->where('reviewable_type', $alias)
                    ->where('reviewable_id', $entityId)
                    ->where('content_revision_id', $targetRevision->id)
                    ->where('status', ReviewStatus::Approved)
                    ->exists();

                if (! $hasApprovedReview && ! ($allowDirectPublish && $actor->isSuperAdministrator())) {
                    throw ValidationException::withMessages(['revision_id' => 'This revision must be approved through editorial review before publication.']);
                }
            } else {
                $latestApproved = ContentReview::query()
                    ->where('reviewable_type', $alias)
                    ->where('reviewable_id', $entityId)
                    ->where('status', ReviewStatus::Approved)
                    ->latest('reviewed_at')
                    ->first();

                if ($latestApproved !== null && $latestApproved->revision !== null) {
                    $targetRevision = $latestApproved->revision;
                } elseif ($allowDirectPublish && ($actor->isSuperAdministrator() || $actor->hasPermission('content-reviews.approve'))) {
                    $targetRevision = $this->graph->createRevision($locked, $actor, 'Direct authorized publication snapshot');
                } else {
                    throw ValidationException::withMessages(['review' => 'Submit and approve a revision before publishing, or use an authorized publisher with direct-publication privilege.']);
                }
            }

            $issues = $this->validator->validate($locked, $targetRevision);
            if ($issues !== []) {
                $messages = [];
                foreach ($issues as $issue) {
                    $messages[$issue['field']][] = ($issue['section'] !== null ? "[{$issue['section']}] " : '').$issue['message'];
                }
                throw ValidationException::withMessages($messages);
            }

            $pubColumn = $locked instanceof FilmCampaign ? 'publication_status' : 'status';
            $previousStatus = $locked->getAttribute($pubColumn);
            $previousValue = $previousStatus instanceof PublicationStatus ? $previousStatus->value : (string) $previousStatus;

            $hasNewerDraft = $this->graph->workingDraftDiffersFromRevision($locked, $targetRevision);

            $locked->forceFill([
                $pubColumn => PublicationStatus::Published,
                'published_at' => now(),
                'published_revision_id' => $targetRevision->id,
                'published_by_admin_id' => $actor->getKey(),
                'has_unpublished_changes' => $hasNewerDraft,
            ])->save();

            // Record 301 redirect automatically when a previously published entity's slug changed upon publication.
            $newSlug = $locked->getAttribute('slug');
            if ($previousPublishedSlug !== null && is_string($newSlug) && $newSlug !== '' && $newSlug !== $previousPublishedSlug) {
                $oldPath = $this->slugPathForModel($locked, $previousPublishedSlug);
                $newPath = $this->canonical->pathForEntity($locked);
                if ($oldPath !== null && $oldPath !== $newPath) {
                    $this->redirects->recordPublishedSlugChange($oldPath, $newPath, $actor);
                }
            }

            Audit::recordModel(
                AuditEvent::ContentPublished,
                $alias,
                $actor,
                $locked,
                "Published revision v{$targetRevision->version_number}",
                [$pubColumn => $previousValue],
                [$pubColumn => PublicationStatus::Published->value, 'revision_id' => $targetRevision->id, 'version_number' => $targetRevision->version_number]
            );

            DB::afterCommit(fn () => $this->cacheInvalidator->forgetAllPublic());

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function unpublish(Model $entity, Admin $actor): Model
    {
        $alias = ContentTargets::aliasFor($entity);
        abort_unless($actor->hasPermission(self::publishPermissionFor($alias)), 403);

        return DB::transaction(function () use ($entity, $actor, $alias): Model {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entity->getKey())->lockForUpdate()->firstOrFail();
            $pubColumn = $locked instanceof FilmCampaign ? 'publication_status' : 'status';
            $previous = $locked->getAttribute($pubColumn);
            $prevValue = $previous instanceof PublicationStatus ? $previous->value : (string) $previous;

            $locked->forceFill([
                $pubColumn => PublicationStatus::Draft,
                'published_at' => null,
                'has_unpublished_changes' => false,
            ])->save();

            Audit::recordModel(
                AuditEvent::ContentUnpublished,
                $alias,
                $actor,
                $locked,
                'Unpublished content to draft',
                [$pubColumn => $prevValue],
                [$pubColumn => PublicationStatus::Draft->value]
            );

            DB::afterCommit(fn () => $this->cacheInvalidator->forgetAllPublic());

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function archive(Model $entity, Admin $actor): Model
    {
        $alias = ContentTargets::aliasFor($entity);
        abort_unless($actor->hasPermission(self::publishPermissionFor($alias)), 403);

        return DB::transaction(function () use ($entity, $actor, $alias): Model {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entity->getKey())->lockForUpdate()->firstOrFail();
            $pubColumn = $locked instanceof FilmCampaign ? 'publication_status' : 'status';
            $previous = $locked->getAttribute($pubColumn);
            $prevValue = $previous instanceof PublicationStatus ? $previous->value : (string) $previous;

            $locked->forceFill([
                $pubColumn => PublicationStatus::Archived,
                'has_unpublished_changes' => false,
            ])->save();

            PublicationSchedule::query()
                ->where('schedulable_type', $alias)
                ->where('schedulable_id', $locked->getKey())
                ->where('status', ScheduleStatus::Pending)
                ->update([
                    'status' => ScheduleStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancelled_by_admin_id' => $actor->getKey(),
                    'active_lock_key' => null,
                    'failure_reason' => 'Content record was archived.',
                ]);

            Audit::recordModel(
                AuditEvent::ContentUnpublished,
                $alias,
                $actor,
                $locked,
                'Archived content',
                [$pubColumn => $prevValue],
                [$pubColumn => PublicationStatus::Archived->value]
            );

            DB::afterCommit(fn () => $this->cacheInvalidator->forgetAllPublic());

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function restoreToDraft(Model $entity, Admin $actor): Model
    {
        $alias = ContentTargets::aliasFor($entity);
        abort_unless($actor->hasPermission(self::publishPermissionFor($alias)), 403);

        return DB::transaction(function () use ($entity, $actor, $alias): Model {
            /** @var Model $locked */
            $locked = $entity->newQuery()->whereKey($entity->getKey())->lockForUpdate()->firstOrFail();
            $pubColumn = $locked instanceof FilmCampaign ? 'publication_status' : 'status';
            $previous = $locked->getAttribute($pubColumn);
            $prevValue = $previous instanceof PublicationStatus ? $previous->value : (string) $previous;

            $locked->forceFill([
                $pubColumn => PublicationStatus::Draft,
                'published_at' => null,
            ])->save();

            Audit::recordModel(
                AuditEvent::RecordRestored,
                $alias,
                $actor,
                $locked,
                'Restored archived content to draft',
                [$pubColumn => $prevValue],
                [$pubColumn => PublicationStatus::Draft->value]
            );

            DB::afterCommit(fn () => $this->cacheInvalidator->forgetAllPublic());

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    private function slugPathForModel(Model $model, string $slug): ?string
    {
        if ($model instanceof Service) {
            return $model->destination_type->value === 'dedicated_page' ? null : '/services/'.$slug;
        }
        if ($model instanceof Industry) {
            return '/industries/'.$slug;
        }
        if ($model instanceof PortfolioProject) {
            return '/portfolio/'.$slug;
        }
        if ($model instanceof Page && $model->page_type->value === 'custom') {
            return '/pages/'.$slug;
        }

        return null;
    }
}
