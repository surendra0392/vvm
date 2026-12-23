<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityType;
use App\Enums\CampaignStatus;
use App\Enums\WorkStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\FilmCampaign;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FilmCampaignDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, FilmCampaign $campaign): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $campaign->load([
            'stages',
            'activities.stage:id,title,stage_type',
            'metrics',
            'services:id,name',
            'mediaAssignments.mediaAsset.media',
        ]);

        return Inertia::render('admin/film-campaigns/show', [
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'slug' => $campaign->slug,
                'film_title' => $campaign->film_title,
                'production_house' => $campaign->production_house,
                'client_id' => $campaign->client_id,
                'portfolio_project_id' => $campaign->portfolio_project_id,
                'language' => $campaign->language,
                'genre' => $campaign->genre,
                'release_date' => $campaign->release_date?->toDateString(),
                'campaign_start_date' => $campaign->campaign_start_date?->toDateString(),
                'campaign_end_date' => $campaign->campaign_end_date?->toDateString(),
                'campaign_overview' => $campaign->campaign_overview,
                'campaign_objectives' => $campaign->campaign_objectives,
                'distribution_notes' => $campaign->distribution_notes,
                'campaign_status' => $campaign->campaign_status->value,
                'publication_status' => $campaign->publication_status->value,
                'is_featured' => $campaign->is_featured,
                'is_demo' => $campaign->is_demo,
                'lock_version' => $campaign->lock_version,
                'has_unpublished_changes' => $campaign->has_unpublished_changes,
                'service_ids' => $campaign->services->pluck('id')->all(),
                'stages' => $campaign->stages->map(fn ($s): array => [
                    'id' => $s->id,
                    'stage_type' => $s->stage_type->value,
                    'title' => $s->title,
                    'description' => $s->description,
                    'start_date' => $s->start_date?->toDateString(),
                    'end_date' => $s->end_date?->toDateString(),
                    'status' => $s->status->value,
                    'sort_order' => $s->sort_order,
                ])->values()->all(),
                'activities' => $campaign->activities->map(fn ($a): array => [
                    'id' => $a->id,
                    'film_campaign_stage_id' => $a->film_campaign_stage_id,
                    'stage_title' => $a->stage?->title,
                    'activity_type' => $a->activity_type->value,
                    'title' => $a->title,
                    'description' => $a->description,
                    'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                    'status' => $a->status->value,
                    'external_url' => $a->external_url,
                    'is_public' => $a->is_public,
                ])->values()->all(),
                'metrics' => $campaign->metrics->map(fn ($m): array => [
                    'id' => $m->id,
                    'label' => $m->label,
                    'numeric_value' => $m->numeric_value,
                    'display_value' => $m->display_value,
                    'unit' => $m->unit,
                    'verification_status' => $m->verification_status->value,
                    'is_public' => $m->is_public,
                ])->values()->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($campaign->mediaAssignments),
            ],
            'editorial' => $this->editorial->context($campaign, $admin),
            'options' => [
                'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
                'projects' => PortfolioProject::query()->orderBy('title')->get(['id', 'title']),
                'services' => Service::query()->orderBy('sort_order')->get(['id', 'name']),
                'campaignStatuses' => array_map(fn (CampaignStatus $s): string => $s->value, CampaignStatus::cases()),
                'workStatuses' => array_map(fn (WorkStatus $s): string => $s->value, WorkStatus::cases()),
                'activityTypes' => array_map(fn (ActivityType $t): string => $t->value, ActivityType::cases()),
            ],
        ]);
    }
}
