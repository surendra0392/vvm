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

class ServiceDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, Service $service): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $service->load([
            'industries:id,name,slug,status',
            'relatedServices:id,name,slug',
            'faqAssignments.faq:id,question,status',
            'portfolioProjects:id,title,slug,status,confidentiality_level',
            'mediaAssignments.mediaAsset.media',
            'sections.items',
            'seo',
        ]);

        return Inertia::render('admin/services/show', [
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'short_description' => $service->short_description,
                'introduction' => $service->introduction,
                'description' => $service->description,
                'eyebrow' => $service->eyebrow,
                'hero_heading' => $service->hero_heading,
                'hero_description' => $service->hero_description,
                'icon_key' => $service->icon_key,
                'template_key' => $service->template_key,
                'destination_type' => $service->destination_type->value,
                'destination_url' => $service->destination_url,
                'is_featured' => $service->is_featured,
                'sort_order' => $service->sort_order,
                'status' => $service->status->value,
                'lock_version' => $service->lock_version,
                'has_unpublished_changes' => $service->has_unpublished_changes,
                'industry_ids' => $service->industries->pluck('id')->all(),
                'related_service_ids' => $service->relatedServices->pluck('id')->all(),
                'faq_ids' => $service->faqAssignments->pluck('faq_id')->all(),
                'portfolio_projects' => $service->portfolioProjects->map(fn ($p): array => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'status' => $p->status->value,
                    'confidentiality_level' => $p->confidentiality_level->value,
                ])->values()->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($service->mediaAssignments),
            ],
            'editorial' => $this->editorial->context($service, $admin),
            'options' => [
                'industries' => Industry::query()->orderBy('sort_order')->get(['id', 'name']),
                'services' => Service::query()->whereKeyNot($service->id)->orderBy('sort_order')->get(['id', 'name']),
                'faqs' => Faq::query()->orderBy('sort_order')->get(['id', 'question', 'status']),
            ],
        ]);
    }
}
