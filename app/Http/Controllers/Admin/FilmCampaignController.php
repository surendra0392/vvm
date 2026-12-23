<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityType;
use App\Enums\AuditEvent;
use App\Enums\CampaignStage;
use App\Enums\CampaignStatus;
use App\Enums\PublicationStatus;
use App\Enums\VerificationStatus;
use App\Enums\WorkStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\FilmCampaignStage;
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

class FilmCampaignController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $campaignStatus = trim((string) $request->query('campaign_status', ''));
        $publicationStatus = trim((string) $request->query('publication_status', ''));

        $campaigns = FilmCampaign::query()
            ->with('client:id,name')
            ->withCount(['stages', 'activities', 'metrics'])
            ->when($search !== '', fn (Builder $q) => $q->where('title', 'like', "%{$search}%")->orWhere('film_title', 'like', "%{$search}%"))
            ->when($campaignStatus !== '' && CampaignStatus::tryFrom($campaignStatus) !== null, fn (Builder $q) => $q->where('campaign_status', $campaignStatus))
            ->when($publicationStatus !== '' && PublicationStatus::tryFrom($publicationStatus) !== null, fn (Builder $q) => $q->where('publication_status', $publicationStatus))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (FilmCampaign $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'film_title' => $c->film_title,
                'production_house' => $c->production_house,
                'client_name' => $c->client?->name,
                'release_date' => $c->release_date?->toDateString(),
                'campaign_status' => $c->campaign_status->value,
                'publication_status' => $c->publication_status->value,
                'is_demo' => $c->is_demo,
                'stages_count' => (int) ($c->getAttribute('stages_count') ?? 0),
                'activities_count' => (int) ($c->getAttribute('activities_count') ?? 0),
                'metrics_count' => (int) ($c->getAttribute('metrics_count') ?? 0),
            ]);

        return Inertia::render('admin/film-campaigns/index', [
            'campaigns' => $campaigns,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => $search,
                'campaign_status' => $campaignStatus,
                'publication_status' => $publicationStatus,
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
            'film_title' => ['required', 'string', 'max:255'],
            'production_house' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'portfolio_project_id' => ['nullable', 'integer', Rule::exists('portfolio_projects', 'id')->whereNull('deleted_at')],
            'language' => ['nullable', 'string', 'max:80'],
            'genre' => ['nullable', 'string', 'max:80'],
            'release_date' => ['nullable', 'date'],
            'campaign_start_date' => ['nullable', 'date'],
            'campaign_end_date' => ['nullable', 'date', 'after_or_equal:campaign_start_date'],
            'campaign_overview' => ['nullable', 'string', 'max:100000'],
            'campaign_objectives' => ['nullable', 'string', 'max:5000'],
            'distribution_notes' => ['nullable', 'string', 'max:5000'],
            'campaign_status' => ['required', Rule::enum(CampaignStatus::class)],
            'is_demo' => ['sometimes', 'boolean'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        if ($slug === '' || FilmCampaign::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A film campaign with this slug already exists.']);
        }

        $campaign = DB::transaction(function () use ($data, $slug, $admin): FilmCampaign {
            $campaign = FilmCampaign::create([
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'film_title' => trim((string) $data['film_title']),
                'production_house' => $data['production_house'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'portfolio_project_id' => $data['portfolio_project_id'] ?? null,
                'language' => $data['language'] ?? null,
                'genre' => $data['genre'] ?? null,
                'release_date' => $data['release_date'] ?? null,
                'campaign_start_date' => $data['campaign_start_date'] ?? null,
                'campaign_end_date' => $data['campaign_end_date'] ?? null,
                'campaign_overview' => $this->richText->sanitize($data['campaign_overview'] ?? null),
                'campaign_objectives' => $data['campaign_objectives'] ?? null,
                'distribution_notes' => $data['distribution_notes'] ?? null,
                'campaign_status' => $data['campaign_status'],
                'publication_status' => PublicationStatus::Draft,
                'is_demo' => (bool) ($data['is_demo'] ?? false),
                'created_by_admin_id' => $admin->id,
                'updated_by_admin_id' => $admin->id,
            ]);

            foreach ([
                [CampaignStage::PreRelease, 'Pre-Release Marketing', 1],
                [CampaignStage::TheatricalRelease, 'Theatrical Release Promotions', 2],
                [CampaignStage::PostRelease, 'Post-Release Marketing', 3],
            ] as [$stageType, $stageTitle, $order]) {
                $campaign->stages()->create([
                    'stage_type' => $stageType,
                    'title' => $stageTitle,
                    'status' => WorkStatus::Planned,
                    'sort_order' => $order,
                ]);
            }

            $this->graph->createRevision($campaign, $admin, 'Created film campaign draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'film-campaigns', $admin, $campaign, "Created film campaign {$campaign->slug}");

            return $campaign;
        }, 3);

        return to_route('admin.film-campaigns.show', $campaign)->with('admin_status', "Film campaign '{$campaign->title}' created with standard stages.");
    }

    public function update(Request $request, FilmCampaign $campaign): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'film_title' => ['required', 'string', 'max:255'],
            'production_house' => ['nullable', 'string', 'max:255'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'portfolio_project_id' => ['nullable', 'integer', Rule::exists('portfolio_projects', 'id')->whereNull('deleted_at')],
            'language' => ['nullable', 'string', 'max:80'],
            'genre' => ['nullable', 'string', 'max:80'],
            'release_date' => ['nullable', 'date'],
            'campaign_start_date' => ['nullable', 'date'],
            'campaign_end_date' => ['nullable', 'date', 'after_or_equal:campaign_start_date'],
            'campaign_overview' => ['nullable', 'string', 'max:100000'],
            'campaign_objectives' => ['nullable', 'string', 'max:5000'],
            'distribution_notes' => ['nullable', 'string', 'max:5000'],
            'campaign_status' => ['required', Rule::enum(CampaignStatus::class)],
            'is_featured' => ['required', 'boolean'],
            'is_demo' => ['required', 'boolean'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'service_ids' => ['sometimes', 'array'],
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($campaign, $data, $admin): void {
            /** @var FilmCampaign $locked */
            $locked = FilmCampaign::query()->whereKey($campaign->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $prevOpStatus = $locked->campaign_status->value;
            $locked->update([
                'title' => trim((string) $data['title']),
                'film_title' => trim((string) $data['film_title']),
                'production_house' => $data['production_house'] ?? null,
                'client_id' => $data['client_id'] ?? null,
                'portfolio_project_id' => $data['portfolio_project_id'] ?? null,
                'language' => $data['language'] ?? null,
                'genre' => $data['genre'] ?? null,
                'release_date' => $data['release_date'] ?? null,
                'campaign_start_date' => $data['campaign_start_date'] ?? null,
                'campaign_end_date' => $data['campaign_end_date'] ?? null,
                'campaign_overview' => $this->richText->sanitize($data['campaign_overview'] ?? null),
                'campaign_objectives' => $data['campaign_objectives'] ?? null,
                'distribution_notes' => $data['distribution_notes'] ?? null,
                'campaign_status' => $data['campaign_status'],
                'is_featured' => (bool) $data['is_featured'],
                'is_demo' => (bool) $data['is_demo'],
            ]);

            if (array_key_exists('service_ids', $data)) {
                $sync = [];
                foreach (array_values($data['service_ids']) as $idx => $sid) {
                    $sync[(int) $sid] = ['sort_order' => $idx];
                }
                $locked->services()->sync($sync);
            }

            // Operational status stays decoupled from publication_status!
            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated film campaign');
            Audit::recordModel(
                AuditEvent::RecordUpdated,
                'film-campaigns',
                $admin,
                $locked,
                "Updated film campaign {$locked->slug}",
                ['campaign_status' => $prevOpStatus],
                ['campaign_status' => $locked->campaign_status->value]
            );
        }, 3);

        return to_route('admin.film-campaigns.show', $campaign)->with('admin_status', 'Film campaign saved.');
    }

    public function updateStage(Request $request, FilmCampaign $campaign, FilmCampaignStage $stage): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($stage->film_campaign_id === $campaign->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(WorkStatus::class)],
        ]);

        $stage->update($data);
        Audit::recordModel(AuditEvent::RecordUpdated, 'film-campaigns', $admin, $stage, "Updated stage {$stage->title}");

        return back()->with('admin_status', 'Campaign stage updated.');
    }

    public function storeActivity(Request $request, FilmCampaign $campaign): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'film_campaign_stage_id' => ['required', 'integer'],
            'activity_type' => ['required', Rule::enum(ActivityType::class)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'scheduled_at' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(WorkStatus::class)],
            'external_url' => ['nullable', 'string', 'max:2048'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        // Strict parent-child ownership check (anti-IDOR)!
        $stage = $campaign->stages()->whereKey((int) $data['film_campaign_stage_id'])->firstOrFail();

        if (! empty($data['external_url']) && ! SafeDestination::external((string) $data['external_url'])) {
            throw ValidationException::withMessages(['external_url' => 'External URL must use HTTPS.']);
        }

        $activity = $campaign->activities()->create([
            'film_campaign_stage_id' => $stage->id,
            'activity_type' => $data['activity_type'],
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'status' => $data['status'],
            'external_url' => $data['external_url'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
            'sort_order' => $campaign->activities()->count() + 1,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'film-campaigns', $admin, $activity, "Added activity {$activity->title}");

        return back()->with('admin_status', 'Campaign activity added.');
    }

    public function destroyActivity(Request $request, FilmCampaign $campaign, FilmCampaignActivity $activity): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($activity->film_campaign_id === $campaign->id, 404);

        $title = $activity->title;
        $activity->mediaAssignments()->delete();
        $activity->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'film-campaigns', $admin, $campaign, "Removed campaign activity {$title}");

        return back()->with('admin_status', 'Campaign activity removed.');
    }

    public function storeMetric(Request $request, FilmCampaign $campaign): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'numeric_value' => ['nullable', 'numeric'],
            'display_value' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
            'measurement_period' => ['nullable', 'string', 'max:120'],
            'source_description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $metric = $campaign->metrics()->create([
            'label' => trim((string) $data['label']),
            'numeric_value' => $data['numeric_value'] ?? null,
            'display_value' => $data['display_value'] ?? null,
            'unit' => $data['unit'] ?? null,
            'measurement_period' => $data['measurement_period'] ?? null,
            'source_description' => $data['source_description'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
            'verification_status' => VerificationStatus::Pending,
            'sort_order' => $campaign->metrics()->count() + 1,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'film-campaigns', $admin, $metric, "Added campaign metric {$metric->label}");

        return back()->with('admin_status', 'Campaign metric added (pending verification).');
    }

    public function verifyMetric(Request $request, FilmCampaign $campaign, FilmCampaignMetric $metric): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('film-campaigns.verify-metrics'), 403);
        abort_unless($metric->film_campaign_id === $campaign->id, 404);

        $metric->update([
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
            'verified_by_admin_id' => $admin->id,
        ]);

        Audit::recordModel(AuditEvent::ApprovalGranted, 'film-campaigns', $admin, $metric, "Verified campaign metric {$metric->label}");

        return back()->with('admin_status', 'Campaign metric verified.');
    }
}
