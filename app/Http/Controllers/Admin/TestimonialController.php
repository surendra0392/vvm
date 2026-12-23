<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\PortfolioProject;
use App\Models\Testimonial;
use App\Services\Editorial\ContentGraphService;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController
{
    public function __construct(
        private readonly ContentGraphService $graph,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $approval = trim((string) $request->query('approval_status', ''));

        $testimonials = Testimonial::query()
            ->with(['client:id,name', 'portfolioProject:id,title'])
            ->when($search !== '', fn ($q) => $q->where('author_name', 'like', "%{$search}%")->orWhere('organization_name', 'like', "%{$search}%"))
            ->when($approval !== '' && ApprovalStatus::tryFrom($approval) !== null, fn ($q) => $q->where('approval_status', $approval))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Testimonial $t): array => [
                'id' => $t->id,
                'author_name' => $t->author_name,
                'author_designation' => $t->author_designation,
                'organization_name' => $t->organization_name,
                'client_name' => $t->client?->name,
                'project_title' => $t->portfolioProject?->title,
                'rating' => $t->rating,
                'approval_status' => $t->approval_status->value,
                'status' => $t->status->value,
                'is_featured' => $t->is_featured,
            ]);

        return Inertia::render('admin/testimonials/index', [
            'testimonials' => $testimonials,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'projects' => PortfolioProject::query()->orderBy('title')->get(['id', 'title']),
            'filters' => ['search' => $search, 'approval_status' => $approval],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'portfolio_project_id' => ['nullable', 'integer', Rule::exists('portfolio_projects', 'id')->whereNull('deleted_at')],
            'author_name' => ['required', 'string', 'max:255'],
            'author_designation' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'testimonial' => ['required', 'string', 'max:5000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'source_url' => ['nullable', 'string', 'max:2048'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['source_url']) && ! SafeDestination::external((string) $data['source_url'])) {
            throw ValidationException::withMessages(['source_url' => 'Source URL must use HTTPS.']);
        }

        $testimonial = DB::transaction(function () use ($data, $admin): Testimonial {
            $testimonial = Testimonial::create([
                'client_id' => $data['client_id'] ?? null,
                'portfolio_project_id' => $data['portfolio_project_id'] ?? null,
                'author_name' => trim((string) $data['author_name']),
                'author_designation' => $data['author_designation'] ?? null,
                'organization_name' => $data['organization_name'] ?? null,
                'testimonial' => trim((string) $data['testimonial']),
                'rating' => $data['rating'] ?? null,
                'source_url' => $data['source_url'] ?? null,
                'approval_status' => ApprovalStatus::Pending,
                'publication_permission_at' => null,
                'status' => PublicationStatus::Draft,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
            ]);

            $this->graph->createRevision($testimonial, $admin, 'Created testimonial draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'testimonials', $admin, $testimonial, "Created testimonial from {$testimonial->author_name}");

            return $testimonial;
        }, 3);

        return to_route('admin.testimonials.show', $testimonial)->with('admin_status', 'Testimonial created (pending approval).');
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'portfolio_project_id' => ['nullable', 'integer', Rule::exists('portfolio_projects', 'id')->whereNull('deleted_at')],
            'author_name' => ['required', 'string', 'max:255'],
            'author_designation' => ['nullable', 'string', 'max:255'],
            'organization_name' => ['nullable', 'string', 'max:255'],
            'testimonial' => ['required', 'string', 'max:5000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'source_url' => ['nullable', 'string', 'max:2048'],
            'is_featured' => ['required', 'boolean'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
        ]);

        if (! empty($data['source_url']) && ! SafeDestination::external((string) $data['source_url'])) {
            throw ValidationException::withMessages(['source_url' => 'Source URL must use HTTPS.']);
        }

        $approvalReset = false;
        DB::transaction(function () use ($testimonial, $data, $admin, &$approvalReset): void {
            /** @var Testimonial $locked */
            $locked = Testimonial::query()->whereKey($testimonial->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $contentChanged = trim((string) $data['testimonial']) !== $locked->testimonial
                || trim((string) $data['author_name']) !== $locked->author_name
                || ($data['organization_name'] ?? null) !== $locked->organization_name;

            $updates = [
                'client_id' => $data['client_id'] ?? null,
                'portfolio_project_id' => $data['portfolio_project_id'] ?? null,
                'author_name' => trim((string) $data['author_name']),
                'author_designation' => $data['author_designation'] ?? null,
                'organization_name' => $data['organization_name'] ?? null,
                'testimonial' => trim((string) $data['testimonial']),
                'rating' => $data['rating'] ?? null,
                'source_url' => $data['source_url'] ?? null,
                'is_featured' => (bool) $data['is_featured'],
            ];

            // Security rule: editing testimonial quote/attribution MUST invalidate prior approval!
            if ($contentChanged && $locked->approval_status === ApprovalStatus::Approved) {
                $updates['approval_status'] = ApprovalStatus::Pending;
                $updates['publication_permission_at'] = null;
                $approvalReset = true;
            }

            $locked->update($updates);
            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated testimonial draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'testimonials', $admin, $locked, 'Updated testimonial content', null, ['approval_status' => $locked->approval_status->value]);
        }, 3);

        return to_route('admin.testimonials.show', $testimonial)->with(
            'admin_status',
            $approvalReset
                ? 'Testimonial updated. Previous approval was reset to pending because quote or attribution changed.'
                : 'Testimonial updated.'
        );
    }

    public function approve(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('testimonials.approve'), 403);

        $testimonial->update([
            'approval_status' => ApprovalStatus::Approved,
            'publication_permission_at' => now(),
        ]);

        Audit::recordModel(AuditEvent::ApprovalGranted, 'testimonials', $admin, $testimonial, 'Approved testimonial for publication', null, ['approval_status' => ApprovalStatus::Approved->value]);

        return to_route('admin.testimonials.show', $testimonial)->with('admin_status', 'Testimonial approved for publication.');
    }

    public function withdrawApproval(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('testimonials.approve'), 403);

        $testimonial->update([
            'approval_status' => ApprovalStatus::Rejected,
            'publication_permission_at' => null,
        ]);

        Audit::recordModel(AuditEvent::ApprovalWithdrawn, 'testimonials', $admin, $testimonial, 'Withdrew testimonial consent/approval', ['approval_status' => ApprovalStatus::Approved->value], ['approval_status' => ApprovalStatus::Rejected->value]);

        return to_route('admin.testimonials.show', $testimonial)->with('admin_status', 'Testimonial approval withdrawn immediately.');
    }
}
