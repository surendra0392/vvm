<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\Client;
use App\Models\PortfolioProject;
use App\Models\Testimonial;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, Testimonial $testimonial): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $testimonial->load(['client:id,name,is_public', 'portfolioProject:id,title,status', 'mediaAssignments.mediaAsset.media']);

        return Inertia::render('admin/testimonials/show', [
            'testimonial' => [
                'id' => $testimonial->id,
                'client_id' => $testimonial->client_id,
                'portfolio_project_id' => $testimonial->portfolio_project_id,
                'author_name' => $testimonial->author_name,
                'author_designation' => $testimonial->author_designation,
                'organization_name' => $testimonial->organization_name,
                'testimonial' => $testimonial->testimonial,
                'rating' => $testimonial->rating,
                'source_url' => $testimonial->source_url,
                'approval_status' => $testimonial->approval_status->value,
                'publication_permission_at' => $testimonial->publication_permission_at?->toIso8601String(),
                'is_featured' => $testimonial->is_featured,
                'status' => $testimonial->status->value,
                'lock_version' => $testimonial->lock_version,
                'media_assignments' => $this->editorial->presentMediaAssignments($testimonial->mediaAssignments),
            ],
            'editorial' => $this->editorial->context($testimonial, $admin),
            'options' => [
                'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
                'projects' => PortfolioProject::query()->orderBy('title')->get(['id', 'title']),
            ],
        ]);
    }
}
