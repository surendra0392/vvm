<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Industry;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioProjectDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, PortfolioProject $project): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $project->load([
            'categories:id,name,slug',
            'services:id,name,slug',
            'industries:id,name,slug',
            'client:id,name,is_public,logo_publication_approved_at',
            'caseStudy',
            'metrics',
            'mediaAssignments.mediaAsset.media',
        ]);

        return Inertia::render('admin/portfolio/show', [
            'project' => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'client_id' => $project->client_id,
                'display_client_name' => $project->display_client_name,
                'project_type' => $project->project_type,
                'short_description' => $project->short_description,
                'overview' => $project->overview,
                'location' => $project->location,
                'project_date' => $project->project_date?->toDateString(),
                'external_project_url' => $project->external_project_url,
                'confidentiality_level' => $project->confidentiality_level->value,
                'is_featured' => $project->is_featured,
                'is_demo' => $project->is_demo,
                'status' => $project->status->value,
                'lock_version' => $project->lock_version,
                'has_unpublished_changes' => $project->has_unpublished_changes,
                'category_ids' => $project->categories->pluck('id')->all(),
                'service_ids' => $project->services->pluck('id')->all(),
                'industry_ids' => $project->industries->pluck('id')->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($project->mediaAssignments),
                'case_study' => $project->caseStudy ? [
                    'id' => $project->caseStudy->id,
                    'challenge' => $project->caseStudy->challenge,
                    'objectives' => $project->caseStudy->objectives,
                    'strategy' => $project->caseStudy->strategy,
                    'execution' => $project->caseStudy->execution,
                    'outcomes' => $project->caseStudy->outcomes,
                    'conclusion' => $project->caseStudy->conclusion,
                    'status' => $project->caseStudy->status->value,
                    'lock_version' => $project->caseStudy->lock_version,
                ] : null,
                'metrics' => $project->metrics->map(fn ($m): array => [
                    'id' => $m->id,
                    'label' => $m->label,
                    'numeric_value' => $m->numeric_value,
                    'display_value' => $m->display_value,
                    'unit' => $m->unit,
                    'measurement_period' => $m->measurement_period,
                    'source_description' => $m->source_description,
                    'verification_status' => $m->verification_status->value,
                    'verified_at' => $m->verified_at?->toIso8601String(),
                    'is_public' => $m->is_public,
                ])->values()->all(),
            ],
            'editorial' => $this->editorial->context($project, $admin),
            'caseStudyEditorial' => $project->caseStudy ? $this->editorial->context($project->caseStudy, $admin) : null,
            'options' => [
                'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
                'categories' => PortfolioCategory::query()->orderBy('sort_order')->get(['id', 'name']),
                'services' => Service::query()->orderBy('sort_order')->get(['id', 'name']),
                'industries' => Industry::query()->orderBy('sort_order')->get(['id', 'name']),
            ],
        ]);
    }
}
