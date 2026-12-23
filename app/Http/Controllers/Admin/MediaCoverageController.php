<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityType;
use App\Models\FilmCampaign;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MediaCoverageController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function index(Request $request, FilmCampaign $campaign): Response
    {
        $coverage = $campaign->activities()
            ->with('stage:id,title')
            ->whereIn('activity_type', [
                ActivityType::PressMeet->value,
                ActivityType::MediaInterview->value,
                ActivityType::PremiereEvent->value,
            ])
            ->get()
            ->map(fn ($a): array => [
                'id' => $a->id,
                'stage_id' => $a->film_campaign_stage_id,
                'stage_title' => $a->stage?->title,
                'activity_type' => $a->activity_type->value,
                'title' => $a->title,
                'description' => $a->description,
                'scheduled_at' => $a->scheduled_at?->toIso8601String(),
                'status' => $a->status->value,
                'external_url' => $a->external_url,
                'is_public' => $a->is_public,
            ])
            ->values()
            ->all();

        $pressMedia = $campaign->mediaAssignments()
            ->where('collection_key', 'press')
            ->with('mediaAsset.media')
            ->get();

        return Inertia::render('admin/film-campaigns/coverage', [
            'campaign' => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'film_title' => $campaign->film_title,
            ],
            'stages' => $campaign->stages()->get(['id', 'title']),
            'coverage' => $coverage,
            'pressMedia' => $this->editorial->presentMediaAssignments($pressMedia),
        ]);
    }
}
