<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Models\Admin;
use App\Models\ContentReview;
use App\Models\ContentRevision;
use App\Services\Editorial\ContentGraphService;
use App\Services\Editorial\EditorialReviewService;
use App\Services\Editorial\PublicationService;
use App\Services\Editorial\PublicationValidator;
use App\Services\Editorial\RevisionDiffService;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContentReviewController
{
    public function __construct(
        private readonly EditorialReviewService $reviews,
        private readonly PublicationValidator $validator,
        private readonly RevisionDiffService $diff,
        private readonly ContentGraphService $graph,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $allowedTypes = $this->allowedReviewableTypes($admin);
        $scope = trim((string) $request->query('scope', 'all'));
        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $submittedBy = $request->query('submitted_by');
        $reviewerId = $request->query('reviewer_id');

        $query = ContentReview::query()
            ->with(['revision:id,version_number,change_summary', 'submittedByAdmin:id,name', 'assignedReviewer:id,name', 'reviewedByAdmin:id,name'])
            ->whereIn('reviewable_type', $allowedTypes === [] ? ['__none__'] : $allowedTypes)
            ->when($scope === 'assigned', fn (Builder $q) => $q->where('assigned_reviewer_admin_id', $admin->id))
            ->when($status !== '' && ReviewStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($type !== '' && in_array($type, $allowedTypes, true), fn (Builder $q) => $q->where('reviewable_type', $type))
            ->when(is_numeric($submittedBy), fn (Builder $q) => $q->where('submitted_by_admin_id', (int) $submittedBy))
            ->when(is_numeric($reviewerId), fn (Builder $q) => $q->where('assigned_reviewer_admin_id', (int) $reviewerId))
            ->latest('submitted_at')
            ->latest('id');

        $paginated = $query->paginate(20)->withQueryString()->through(function (ContentReview $review): array {
            $entity = $review->reviewable;

            return [
                'id' => $review->id,
                'reviewable_type' => $review->reviewable_type,
                'reviewable_id' => $review->reviewable_id,
                'content_title' => $this->resolveEntityTitle($entity, $review->revision),
                'version_number' => $review->revision?->version_number,
                'status' => $review->status->value,
                'submitted_by' => $review->submittedByAdmin->name ?? 'System',
                'assigned_reviewer' => $review->assignedReviewer?->name,
                'reviewed_by' => $review->reviewedByAdmin?->name,
                'submission_notes' => $review->submission_notes,
                'review_notes' => $review->review_notes,
                'submitted_at' => $review->submitted_at->toIso8601String(),
                'reviewed_at' => $review->reviewed_at?->toIso8601String(),
            ];
        });

        $counts = [];
        foreach (ReviewStatus::cases() as $case) {
            $counts[$case->value] = ContentReview::query()
                ->whereIn('reviewable_type', $allowedTypes === [] ? ['__none__'] : $allowedTypes)
                ->where('status', $case)
                ->count();
        }

        return Inertia::render('admin/reviews/index', [
            'reviews' => $paginated,
            'counts' => $counts,
            'filters' => [
                'scope' => $scope,
                'status' => $status,
                'type' => $type,
                'submitted_by' => is_numeric($submittedBy) ? (int) $submittedBy : null,
                'reviewer_id' => is_numeric($reviewerId) ? (int) $reviewerId : null,
            ],
            'allowedTypes' => $allowedTypes,
            'admins' => Admin::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, ContentReview $review): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless(in_array($review->reviewable_type, $this->allowedReviewableTypes($admin), true), 403);

        $review->load(['revision', 'submittedByAdmin:id,name', 'assignedReviewer:id,name', 'reviewedByAdmin:id,name']);
        $entity = $review->reviewable;
        abort_if($entity === null || $review->revision === null, 404);

        /** @var ContentRevision|null $publishedRevision */
        $publishedRevision = method_exists($entity, 'publishedRevision') ? $entity->publishedRevision()->first() : null;

        $diffVsPublished = $publishedRevision !== null
            ? $this->diff->compareRevisions($publishedRevision, $review->revision)
            : null;

        $workingDraftMovedAhead = $this->graph->workingDraftDiffersFromRevision($entity, $review->revision);
        $validationIssues = $this->validator->validate($entity, $review->revision);

        $canApprove = $admin->hasPermission('content-reviews.approve')
            && $review->status === ReviewStatus::Pending
            && ($review->submitted_by_admin_id !== $admin->id || $admin->isSuperAdministrator());

        $canPublish = $review->status === ReviewStatus::Approved
            && $admin->hasPermission(PublicationService::publishPermissionFor($review->reviewable_type));

        $canSchedule = $canPublish && $admin->hasPermission('content-reviews.schedule');

        return Inertia::render('admin/reviews/show', [
            'review' => [
                'id' => $review->id,
                'reviewable_type' => $review->reviewable_type,
                'reviewable_id' => $review->reviewable_id,
                'content_title' => $this->resolveEntityTitle($entity, $review->revision),
                'content_revision_id' => $review->content_revision_id,
                'version_number' => $review->revision->version_number,
                'published_version_number' => $publishedRevision?->version_number,
                'status' => $review->status->value,
                'submitted_by' => $review->submittedByAdmin->name ?? 'System',
                'assigned_reviewer' => $review->assignedReviewer?->name,
                'reviewed_by' => $review->reviewedByAdmin?->name,
                'submission_notes' => $review->submission_notes,
                'review_notes' => $review->review_notes,
                'submitted_at' => $review->submitted_at->toIso8601String(),
                'reviewed_at' => $review->reviewed_at?->toIso8601String(),
                'snapshot' => $review->revision->snapshot,
                'working_draft_moved_ahead' => $workingDraftMovedAhead,
            ],
            'diff' => $diffVsPublished,
            'validationIssues' => $validationIssues,
            'permissions' => [
                'canApprove' => $canApprove,
                'canReject' => $admin->hasPermission('content-reviews.approve') && $review->status === ReviewStatus::Pending,
                'canRevoke' => $admin->hasPermission('content-reviews.approve') && $review->status === ReviewStatus::Approved,
                'canPublish' => $canPublish,
                'canSchedule' => $canSchedule,
            ],
        ]);
    }

    public function submit(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $entity = $this->resolveEntity($type, $id);
        abort_unless(in_array($type, $this->allowedReviewableTypes($admin), true), 403);

        $data = $request->validate([
            'submission_notes' => ['nullable', 'string', 'max:2000'],
            'assigned_reviewer_admin_id' => ['nullable', 'integer', 'exists:admins,id'],
        ]);

        $review = $this->reviews->submitForReview(
            $entity,
            $admin,
            $data['submission_notes'] ?? null,
            isset($data['assigned_reviewer_admin_id']) ? (int) $data['assigned_reviewer_admin_id'] : null,
        );

        return back()->with('admin_status', "Submitted revision v{$review->revision?->version_number} for editorial review.");
    }

    public function approve(Request $request, ContentReview $review): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless(in_array($review->reviewable_type, $this->allowedReviewableTypes($admin), true), 403);

        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        $this->reviews->approve($review, $admin, $data['review_notes'] ?? null);

        return to_route('admin.reviews.show', $review)->with('admin_status', 'Revision approved. It is now eligible for publication or scheduling.');
    }

    public function requestChanges(Request $request, ContentReview $review): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless(in_array($review->reviewable_type, $this->allowedReviewableTypes($admin), true), 403);

        $data = $request->validate(['review_notes' => ['required', 'string', 'max:2000']]);
        $this->reviews->requestChanges($review, $admin, (string) $data['review_notes']);

        return to_route('admin.reviews.show', $review)->with('admin_status', 'Changes requested and submitter notified.');
    }

    public function reject(Request $request, ContentReview $review): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless(in_array($review->reviewable_type, $this->allowedReviewableTypes($admin), true), 403);

        $data = $request->validate(['review_notes' => ['required', 'string', 'max:2000']]);
        $this->reviews->reject($review, $admin, (string) $data['review_notes']);

        return to_route('admin.reviews.show', $review)->with('admin_status', 'Revision rejected.');
    }

    public function revoke(Request $request, ContentReview $review): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless(in_array($review->reviewable_type, $this->allowedReviewableTypes($admin), true), 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->reviews->revokeApproval($review, $admin, (string) $data['reason']);

        return to_route('admin.reviews.show', $review)->with('admin_status', 'Approval revoked and any dependent pending schedules cancelled.');
    }

    /** @return list<string> */
    private function allowedReviewableTypes(Admin $admin): array
    {
        $map = [
            'page' => 'pages.view',
            'service' => 'services.view',
            'industry' => 'industries.view',
            'portfolio-project' => 'portfolio.view',
            'case-study' => 'case-studies.view',
            'film-campaign' => 'film-campaigns.view',
            'reusable-block' => 'reusable-blocks.view',
            'faq' => 'faqs.view',
            'testimonial' => 'testimonials.view',
        ];

        $allowed = [];
        foreach ($map as $type => $permission) {
            if ($admin->hasPermission($permission)) {
                $allowed[] = $type;
            }
        }

        return $allowed;
    }

    private function resolveEntity(string $type, int $id): Model
    {
        $class = ContentTargets::classFor($type, ContentTargets::REVISIONABLE);

        return $class::query()->findOrFail($id);
    }

    private function resolveEntityTitle(?Model $entity, ?ContentRevision $revision): string
    {
        $attrs = is_array($revision?->snapshot['attributes'] ?? null) ? $revision->snapshot['attributes'] : [];

        return (string) (
            $attrs['title']
            ?? $attrs['name']
            ?? $attrs['question']
            ?? $attrs['author_name']
            ?? $entity?->getAttribute('title')
            ?? $entity?->getAttribute('name')
            ?? $entity?->getAttribute('question')
            ?? $entity?->getAttribute('author_name')
            ?? 'Untitled Content'
        );
    }
}
