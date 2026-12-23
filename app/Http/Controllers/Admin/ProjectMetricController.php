<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\VerificationStatus;
use App\Models\Admin;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectMetricController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('verification_status', ''));

        $metrics = ProjectMetric::query()
            ->with(['portfolioProject:id,title,slug', 'verifiedByAdmin:id,name'])
            ->when($status !== '' && VerificationStatus::tryFrom($status) !== null, fn ($q) => $q->where('verification_status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ProjectMetric $m): array => [
                'id' => $m->id,
                'portfolio_project_id' => $m->portfolio_project_id,
                'project_title' => $m->portfolioProject->title ?? "#{$m->portfolio_project_id}",
                'label' => $m->label,
                'numeric_value' => $m->numeric_value,
                'display_value' => $m->display_value,
                'unit' => $m->unit,
                'measurement_period' => $m->measurement_period,
                'source_description' => $m->source_description,
                'verification_status' => $m->verification_status->value,
                'verified_at' => $m->verified_at?->toIso8601String(),
                'verified_by' => $m->verifiedByAdmin?->name,
                'is_public' => $m->is_public,
            ]);

        return Inertia::render('admin/metrics/index', [
            'metrics' => $metrics,
            'projects' => PortfolioProject::query()->orderBy('title')->get(['id', 'title']),
            'filters' => ['verification_status' => $status],
        ]);
    }

    public function store(Request $request, PortfolioProject $project): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('portfolio.update'), 403);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'numeric_value' => ['nullable', 'numeric'],
            'display_value' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
            'measurement_period' => ['nullable', 'string', 'max:120'],
            'source_description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        // New metrics always start unverified (pending); verification requires explicit authorized action.
        $metric = $project->metrics()->create([
            'label' => trim((string) $data['label']),
            'numeric_value' => $data['numeric_value'] ?? null,
            'display_value' => $data['display_value'] ?? null,
            'unit' => $data['unit'] ?? null,
            'measurement_period' => $data['measurement_period'] ?? null,
            'source_description' => $data['source_description'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
            'verification_status' => VerificationStatus::Pending,
            'verified_at' => null,
            'verified_by_admin_id' => null,
            'sort_order' => $project->metrics()->count() + 1,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'portfolio', $admin, $metric, "Added project metric {$metric->label}");

        return back()->with('admin_status', 'Project metric added (pending verification).');
    }

    public function verify(Request $request, PortfolioProject $project, ProjectMetric $metric): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('portfolio.verify-metrics'), 403);
        abort_unless($metric->portfolio_project_id === $project->id, 404);

        $metric->update([
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
            'verified_by_admin_id' => $admin->id,
        ]);

        Audit::recordModel(
            AuditEvent::ApprovalGranted,
            'portfolio',
            $admin,
            $metric,
            "Verified project metric {$metric->label}",
            null,
            ['verification_status' => VerificationStatus::Verified->value]
        );

        return back()->with('admin_status', 'Project metric verified.');
    }

    public function revoke(Request $request, PortfolioProject $project, ProjectMetric $metric): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('portfolio.verify-metrics'), 403);
        abort_unless($metric->portfolio_project_id === $project->id, 404);

        $metric->update([
            'verification_status' => VerificationStatus::Rejected,
            'verified_at' => null,
            'verified_by_admin_id' => $admin->id,
            'is_public' => false,
        ]);

        Audit::recordModel(
            AuditEvent::ApprovalWithdrawn,
            'portfolio',
            $admin,
            $metric,
            "Revoked verification for project metric {$metric->label}",
            ['verification_status' => VerificationStatus::Verified->value],
            ['verification_status' => VerificationStatus::Rejected->value, 'is_public' => false]
        );

        return back()->with('admin_status', 'Metric verification revoked and removed from public visibility.');
    }

    public function destroy(Request $request, PortfolioProject $project, ProjectMetric $metric): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('portfolio.update'), 403);
        abort_unless($metric->portfolio_project_id === $project->id, 404);

        $label = $metric->label;
        $metric->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'portfolio', $admin, $project, "Deleted metric {$label}");

        return back()->with('admin_status', 'Metric deleted.');
    }
}
