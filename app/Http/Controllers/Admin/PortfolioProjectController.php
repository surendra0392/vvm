<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioProjectController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $confidentiality = trim((string) $request->query('confidentiality', ''));

        $projects = PortfolioProject::query()
            ->with(['client:id,name', 'categories:id,name', 'caseStudy:id,portfolio_project_id,status'])
            ->withCount('metrics')
            ->when($search !== '', fn (Builder $q) => $q->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($confidentiality !== '' && Confidentiality::tryFrom($confidentiality) !== null, fn (Builder $q) => $q->where('confidentiality_level', $confidentiality))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (PortfolioProject $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'project_type' => $p->project_type,
                'client_name' => $p->client->name ?? $p->display_client_name,
                'confidentiality_level' => $p->confidentiality_level->value,
                'is_demo' => $p->is_demo,
                'is_featured' => $p->is_featured,
                'status' => $p->status->value,
                'has_case_study' => $p->caseStudy !== null,
                'metrics_count' => (int) ($p->getAttribute('metrics_count') ?? 0),
                'categories' => $p->categories->pluck('name')->values()->all(),
            ]);

        return Inertia::render('admin/portfolio/index', [
            'projects' => $projects,
            'categories' => PortfolioCategory::query()->withCount('projects')->orderBy('sort_order')->get(),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'confidentiality' => $confidentiality,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'display_client_name' => ['nullable', 'string', 'max:255'],
            'project_type' => ['required', 'string', 'max:80'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'overview' => ['nullable', 'string', 'max:100000'],
            'location' => ['nullable', 'string', 'max:255'],
            'project_date' => ['nullable', 'date'],
            'external_project_url' => ['nullable', 'string', 'max:2048'],
            'confidentiality_level' => ['required', Rule::enum(Confidentiality::class)],
            'is_featured' => ['sometimes', 'boolean'],
            'is_demo' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['external_project_url']) && ! SafeDestination::external((string) $data['external_project_url'])) {
            throw ValidationException::withMessages(['external_project_url' => 'External project URL must use HTTPS.']);
        }

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        if ($slug === '' || PortfolioProject::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A portfolio project with this slug already exists.']);
        }

        $project = DB::transaction(function () use ($data, $slug, $admin): PortfolioProject {
            $project = PortfolioProject::create([
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'client_id' => $data['client_id'] ?? null,
                'display_client_name' => $data['display_client_name'] ?? null,
                'project_type' => trim((string) $data['project_type']),
                'short_description' => $data['short_description'] ?? null,
                'overview' => $this->richText->sanitize($data['overview'] ?? null),
                'location' => $data['location'] ?? null,
                'project_date' => $data['project_date'] ?? null,
                'external_project_url' => $data['external_project_url'] ?? null,
                'confidentiality_level' => $data['confidentiality_level'],
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_demo' => (bool) ($data['is_demo'] ?? false),
                'status' => PublicationStatus::Draft,
                'created_by_admin_id' => $admin->id,
                'updated_by_admin_id' => $admin->id,
            ]);

            $this->graph->createRevision($project, $admin, 'Created portfolio project draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'portfolio', $admin, $project, "Created portfolio project {$project->slug}");

            return $project;
        }, 3);

        return to_route('admin.portfolio.show', $project)->with('admin_status', "Portfolio project '{$project->title}' created.");
    }

    public function update(Request $request, PortfolioProject $project): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'display_client_name' => ['nullable', 'string', 'max:255'],
            'project_type' => ['required', 'string', 'max:80'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'overview' => ['nullable', 'string', 'max:100000'],
            'location' => ['nullable', 'string', 'max:255'],
            'project_date' => ['nullable', 'date'],
            'external_project_url' => ['nullable', 'string', 'max:2048'],
            'confidentiality_level' => ['required', Rule::enum(Confidentiality::class)],
            'is_featured' => ['required', 'boolean'],
            'is_demo' => ['required', 'boolean'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:portfolio_categories,id'],
            'service_ids' => ['sometimes', 'array'],
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->whereNull('deleted_at')],
            'industry_ids' => ['sometimes', 'array'],
            'industry_ids.*' => ['integer', 'distinct', Rule::exists('industries', 'id')->whereNull('deleted_at')],
        ]);

        if (! empty($data['external_project_url']) && ! SafeDestination::external((string) $data['external_project_url'])) {
            throw ValidationException::withMessages(['external_project_url' => 'External project URL must use HTTPS.']);
        }

        DB::transaction(function () use ($project, $data, $admin): void {
            /** @var PortfolioProject $locked */
            $locked = PortfolioProject::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);
            $prevConf = $locked->confidentiality_level->value;

            $locked->update([
                'title' => trim((string) $data['title']),
                'client_id' => $data['client_id'] ?? null,
                'display_client_name' => $data['display_client_name'] ?? null,
                'project_type' => trim((string) $data['project_type']),
                'short_description' => $data['short_description'] ?? null,
                'overview' => $this->richText->sanitize($data['overview'] ?? null),
                'location' => $data['location'] ?? null,
                'project_date' => $data['project_date'] ?? null,
                'external_project_url' => $data['external_project_url'] ?? null,
                'confidentiality_level' => $data['confidentiality_level'],
                'is_featured' => (bool) $data['is_featured'],
                'is_demo' => (bool) $data['is_demo'],
            ]);

            if (array_key_exists('category_ids', $data)) {
                $locked->categories()->sync($this->orderedSync($data['category_ids']));
            }
            if (array_key_exists('service_ids', $data)) {
                $locked->services()->sync($this->orderedSync($data['service_ids']));
            }
            if (array_key_exists('industry_ids', $data)) {
                $locked->industries()->sync($this->orderedSync($data['industry_ids']));
            }

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated portfolio project draft');
            Audit::recordModel(
                AuditEvent::RecordUpdated,
                'portfolio',
                $admin,
                $locked,
                "Updated portfolio project {$locked->slug}",
                ['confidentiality_level' => $prevConf],
                ['confidentiality_level' => $locked->confidentiality_level->value, 'is_demo' => $locked->is_demo]
            );
        }, 3);

        return to_route('admin.portfolio.show', $project)->with('admin_status', 'Portfolio project saved.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || PortfolioCategory::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Category slug already exists.']);
        }

        $cat = PortfolioCategory::create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort_order' => PortfolioCategory::count() + 1,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'portfolio', $admin, $cat, "Created portfolio category {$cat->slug}");

        return back()->with('admin_status', 'Portfolio category created.');
    }

    public function upsertCaseStudy(Request $request, PortfolioProject $project): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('case-studies.update'), 403);

        $data = $request->validate([
            'challenge' => ['nullable', 'string', 'max:50000'],
            'objectives' => ['nullable', 'string', 'max:50000'],
            'strategy' => ['nullable', 'string', 'max:50000'],
            'execution' => ['nullable', 'string', 'max:50000'],
            'outcomes' => ['nullable', 'string', 'max:50000'],
            'conclusion' => ['nullable', 'string', 'max:50000'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($project, $data, $admin): void {
            $caseStudy = $project->caseStudy()->lockForUpdate()->first();
            if ($caseStudy !== null) {
                $this->graph->assertLockVersion($caseStudy, isset($data['lock_version']) ? (int) $data['lock_version'] : null);
            }

            $payload = [
                'challenge' => $this->richText->sanitize($data['challenge'] ?? null),
                'objectives' => $this->richText->sanitize($data['objectives'] ?? null),
                'strategy' => $this->richText->sanitize($data['strategy'] ?? null),
                'execution' => $this->richText->sanitize($data['execution'] ?? null),
                'outcomes' => $this->richText->sanitize($data['outcomes'] ?? null),
                'conclusion' => $this->richText->sanitize($data['conclusion'] ?? null),
            ];

            if ($caseStudy === null) {
                $caseStudy = $project->caseStudy()->create($payload + ['status' => PublicationStatus::Draft]);
            } else {
                $caseStudy->update($payload);
                $this->graph->touchWorkingDraft($caseStudy, $admin);
            }

            $this->graph->createRevision($caseStudy->fresh() ?? $caseStudy, $admin, 'Saved case study draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'case-studies', $admin, $caseStudy, "Saved case study for project {$project->slug}");
        }, 3);

        return to_route('admin.portfolio.show', $project)->with('admin_status', 'Case study draft saved.');
    }

    /**
     * @param  list<mixed>  $ids
     * @return array<int, array{sort_order: int}>
     */
    private function orderedSync(array $ids): array
    {
        $sync = [];
        foreach ($ids as $idx => $id) {
            $sync[(int) $id] = ['sort_order' => $idx];
        }

        return $sync;
    }
}
