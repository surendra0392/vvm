<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PublicationSchedule;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\RevisionDiffService;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RevisionController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RevisionDiffService $diff,
    ) {}

    public function index(Request $request, Page $page): Response
    {
        return $this->history($request, 'page', $page->id);
    }

    public function history(Request $request, string $type, int $id): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        $this->authorizeView($admin, $type);

        $entity = $this->resolveEntity($type, $id);
        $publishedRevId = $entity->getAttribute('published_revision_id');

        $reviewsByRev = ContentReview::query()
            ->where('reviewable_type', $type)
            ->where('reviewable_id', $id)
            ->latest('id')
            ->get()
            ->groupBy('content_revision_id');

        $activeSchedule = PublicationSchedule::query()
            ->where('schedulable_type', $type)
            ->where('schedulable_id', $id)
            ->where('status', ScheduleStatus::Pending)
            ->first();

        $revisions = ContentRevision::query()
            ->with('createdByAdmin:id,name')
            ->where('revisionable_type', $type)
            ->where('revisionable_id', $id)
            ->orderByDesc('version_number')
            ->paginate(20)
            ->withQueryString()
            ->through(function (ContentRevision $rev) use ($publishedRevId, $reviewsByRev, $activeSchedule): array {
                /** @var ContentReview|null $latestReview */
                $latestReview = $reviewsByRev->get($rev->id)?->first();

                return [
                    'id' => $rev->id,
                    'version_number' => $rev->version_number,
                    'schema_version' => (int) ($rev->snapshot['schema_version'] ?? 1),
                    'change_summary' => $rev->change_summary,
                    'created_by' => $rev->createdByAdmin->name ?? 'System',
                    'created_at' => $rev->created_at->toIso8601String(),
                    'is_published' => $publishedRevId !== null && (int) $publishedRevId === $rev->id,
                    'review_status' => $latestReview?->status?->value,
                    'review_id' => $latestReview?->id,
                    'is_approved' => $latestReview?->status === ReviewStatus::Approved,
                    'is_scheduled' => $activeSchedule !== null && $activeSchedule->content_revision_id === $rev->id,
                ];
            });

        $fromId = $request->query('from');
        $toId = $request->query('to');
        $comparison = null;

        if (is_numeric($fromId)) {
            $fromRev = ContentRevision::query()
                ->where('revisionable_type', $type)
                ->where('revisionable_id', $id)
                ->find((int) $fromId);

            if ($fromRev !== null) {
                if ($toId === 'draft' || $toId === null || $toId === '') {
                    $comparison = $this->diff->compareRevisionWithDraft($fromRev, $entity);
                } elseif (is_numeric($toId)) {
                    $toRev = ContentRevision::query()
                        ->where('revisionable_type', $type)
                        ->where('revisionable_id', $id)
                        ->find((int) $toId);
                    if ($toRev !== null) {
                        $comparison = $this->diff->compareRevisions($fromRev, $toRev);
                    }
                }
            }
        }

        return Inertia::render('admin/pages/revisions', [
            'entity' => [
                'type' => $type,
                'id' => $id,
                'title' => (string) ($entity->getAttribute('title') ?? $entity->getAttribute('name') ?? $entity->getAttribute('question') ?? $entity->getAttribute('author_name') ?? "#{$id}"),
                'lock_version' => (int) ($entity->getAttribute('lock_version') ?? 1),
                'published_revision_id' => $publishedRevId !== null ? (int) $publishedRevId : null,
                'has_unpublished_changes' => (bool) ($entity->getAttribute('has_unpublished_changes') ?? false),
            ],
            'revisions' => $revisions,
            'comparison' => $comparison,
            'selectedFrom' => is_numeric($fromId) ? (int) $fromId : null,
            'selectedTo' => is_string($toId) ? $toId : 'draft',
            'canRestore' => $this->canEdit($admin, $type),
        ]);
    }

    public function compare(Request $request, string $type, int $id): JsonResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        $this->authorizeView($admin, $type);

        $entity = $this->resolveEntity($type, $id);
        $fromId = (int) $request->query('from', 0);
        $toParam = (string) $request->query('to', 'draft');

        $fromRev = ContentRevision::query()
            ->where('revisionable_type', $type)
            ->where('revisionable_id', $id)
            ->findOrFail($fromId);

        if ($toParam === 'draft') {
            return response()->json($this->diff->compareRevisionWithDraft($fromRev, $entity));
        }

        $toRev = ContentRevision::query()
            ->where('revisionable_type', $type)
            ->where('revisionable_id', $id)
            ->findOrFail((int) $toParam);

        return response()->json($this->diff->compareRevisions($fromRev, $toRev));
    }

    public function restore(Request $request, string $type, int $id, ContentRevision $revision): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->canEdit($admin, $type), 403);

        $entity = $this->resolveEntity($type, $id);
        abort_unless($revision->revisionable_type === $type && $revision->revisionable_id === $id, 404);

        $expectedLock = $request->filled('lock_version') ? (int) $request->input('lock_version') : null;
        $result = $this->graph->restoreRevision($entity, $revision, $admin, $expectedLock);

        return back()
            ->with('admin_status', "Restored revision v{$revision->version_number} into working draft (created v{$result['revision']->version_number}). Live published content was not changed.")
            ->with('admin_warnings', $result['warnings']);
    }

    private function resolveEntity(string $type, int $id): Model
    {
        $class = ContentTargets::classFor($type, ContentTargets::REVISIONABLE);

        return $class::query()->findOrFail($id);
    }

    private function authorizeView(Admin $admin, string $type): void
    {
        $perm = match ($type) {
            'page' => 'pages.view',
            'service' => 'services.view',
            'industry' => 'industries.view',
            'portfolio-project' => 'portfolio.view',
            'case-study' => 'case-studies.view',
            'film-campaign' => 'film-campaigns.view',
            'reusable-block' => 'reusable-blocks.view',
            'faq' => 'faqs.view',
            'testimonial' => 'testimonials.view',
            default => '__deny__',
        };
        abort_unless($admin->hasPermission($perm), 403);
    }

    private function canEdit(Admin $admin, string $type): bool
    {
        $perm = match ($type) {
            'page' => 'pages.update',
            'service' => 'services.update',
            'industry' => 'industries.update',
            'portfolio-project' => 'portfolio.update',
            'case-study' => 'case-studies.update',
            'film-campaign' => 'film-campaigns.update',
            'reusable-block' => 'reusable-blocks.update',
            'faq' => 'faqs.update',
            'testimonial' => 'testimonials.update',
            default => '__deny__',
        };

        return $admin->hasPermission($perm);
    }
}
