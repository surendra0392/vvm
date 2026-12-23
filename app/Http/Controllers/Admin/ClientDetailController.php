<?php

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\Industry;
use App\Support\Admin\EditorialPresenter;
use Inertia\Inertia;
use Inertia\Response;

class ClientDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Client $client): Response
    {
        $client->load([
            'industry:id,name',
            'portfolioProjects:id,client_id,title,slug,status,confidentiality_level',
            'filmCampaigns:id,client_id,title,slug,campaign_status,publication_status',
            'testimonials:id,client_id,author_name,approval_status,status',
            'mediaAssignments.mediaAsset.media',
        ]);

        return Inertia::render('admin/clients/show', [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'slug' => $client->slug,
                'short_description' => $client->short_description,
                'industry_id' => $client->industry_id,
                'website_url' => $client->website_url,
                'location' => $client->location,
                'is_featured' => $client->is_featured,
                'is_public' => $client->is_public,
                'logo_publication_approved_at' => $client->logo_publication_approved_at?->toIso8601String(),
                'status' => $client->status->value,
                'projects' => $client->portfolioProjects->map(fn ($p): array => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'status' => $p->status->value,
                    'confidentiality_level' => $p->confidentiality_level->value,
                ])->values()->all(),
                'campaigns' => $client->filmCampaigns->map(fn ($c): array => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'campaign_status' => $c->campaign_status->value,
                    'publication_status' => $c->publication_status->value,
                ])->values()->all(),
                'testimonials' => $client->testimonials->map(fn ($t): array => [
                    'id' => $t->id,
                    'author_name' => $t->author_name,
                    'approval_status' => $t->approval_status->value,
                    'status' => $t->status->value,
                ])->values()->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($client->mediaAssignments),
            ],
            'industries' => Industry::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }
}
