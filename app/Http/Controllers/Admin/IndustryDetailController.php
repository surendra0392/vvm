<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IndustryDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, Industry $industry): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $industry->load([
            'services:id,name,slug,status',
            'faqAssignments.faq:id,question,status',
            'portfolioProjects:id,title,slug,status,confidentiality_level',
            'mediaAssignments.mediaAsset.media',
            'sections.items',
        ]);

        return Inertia::render('admin/industries/show', [
            'industry' => [
                'id' => $industry->id,
                'name' => $industry->name,
                'slug' => $industry->slug,
                'short_description' => $industry->short_description,
                'introduction' => $industry->introduction,
                'description' => $industry->description,
                'eyebrow' => $industry->eyebrow,
                'hero_heading' => $industry->hero_heading,
                'hero_description' => $industry->hero_description,
                'icon_key' => $industry->icon_key,
                'is_featured' => $industry->is_featured,
                'sort_order' => $industry->sort_order,
                'status' => $industry->status->value,
                'lock_version' => $industry->lock_version,
                'has_unpublished_changes' => $industry->has_unpublished_changes,
                'service_ids' => $industry->services->pluck('id')->all(),
                'faq_ids' => $industry->faqAssignments->pluck('faq_id')->all(),
                'portfolio_projects' => $industry->portfolioProjects->map(fn ($p): array => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'status' => $p->status->value,
                    'confidentiality_level' => $p->confidentiality_level->value,
                ])->values()->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($industry->mediaAssignments),
            ],
            'editorial' => $this->editorial->context($industry, $admin),
            'options' => [
                'services' => Service::query()->orderBy('sort_order')->get(['id', 'name']),
                'faqs' => Faq::query()->orderBy('sort_order')->get(['id', 'question', 'status']),
            ],
        ]);
    }
}
