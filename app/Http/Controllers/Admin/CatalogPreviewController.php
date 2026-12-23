<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\PublicContent\PublicCatalogResolver;
use App\Services\PublicContent\PublicFilmPromotionsResolver;
use App\Services\PublicContent\PublicPortfolioResolver;
use App\Services\PublicContent\PublicSiteDataService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CatalogPreviewController
{
    public function __construct(
        private readonly PublicCatalogResolver $catalogResolver,
        private readonly PublicPortfolioResolver $portfolioResolver,
        private readonly PublicFilmPromotionsResolver $filmPromotionsResolver,
        private readonly PublicSiteDataService $publicSiteData,
    ) {}

    public function service(Request $request, Service $service): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $revision = $this->resolveRevision($request, 'service', $service->id);
        $previewMode = $revision === null
            ? 'working_draft'
            : ($service->published_revision_id === $revision->id ? 'published_revision' : 'historical_revision');

        return $this->previewResponse($request, [
            'catalogType' => 'service',
            'entity' => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'status' => $service->status->value,
                'destination_type' => $service->destination_type->value,
                'destination_url' => $service->destination_url,
            ],
            'previewMode' => $previewMode,
            'revisionNumber' => $revision?->version_number,
            'serviceDetail' => $this->catalogResolver->resolveServiceAdminPreview($service, $admin, $revision),
            'industryDetail' => null,
            'portfolioDetail' => null,
            'filmCampaignPreview' => null,
            'publicSite' => $this->publicSiteData->resolve($request),
        ]);
    }

    public function industry(Request $request, Industry $industry): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $revision = $this->resolveRevision($request, 'industry', $industry->id);
        $previewMode = $revision === null
            ? 'working_draft'
            : ($industry->published_revision_id === $revision->id ? 'published_revision' : 'historical_revision');

        return $this->previewResponse($request, [
            'catalogType' => 'industry',
            'entity' => [
                'id' => $industry->id,
                'name' => $industry->name,
                'slug' => $industry->slug,
                'status' => $industry->status->value,
            ],
            'previewMode' => $previewMode,
            'revisionNumber' => $revision?->version_number,
            'serviceDetail' => null,
            'industryDetail' => $this->catalogResolver->resolveIndustryAdminPreview($industry, $admin, $revision),
            'portfolioDetail' => null,
            'filmCampaignPreview' => null,
            'publicSite' => $this->publicSiteData->resolve($request),
        ]);
    }

    public function portfolio(Request $request, PortfolioProject $project): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $revision = $this->resolveRevision($request, 'portfolio-project', $project->id);
        $previewMode = $revision === null
            ? 'working_draft'
            : ($project->published_revision_id === $revision->id ? 'published_revision' : 'historical_revision');

        return $this->previewResponse($request, [
            'catalogType' => 'portfolio',
            'entity' => [
                'id' => $project->id,
                'name' => $project->title,
                'slug' => $project->slug,
                'status' => $project->status->value,
            ],
            'previewMode' => $previewMode,
            'revisionNumber' => $revision?->version_number,
            'serviceDetail' => null,
            'industryDetail' => null,
            'portfolioDetail' => $this->portfolioResolver->resolveProjectAdminPreview($project, $admin, $revision),
            'filmCampaignPreview' => null,
            'publicSite' => $this->publicSiteData->resolve($request),
        ]);
    }

    public function filmCampaign(Request $request, FilmCampaign $campaign): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $revision = $this->resolveRevision($request, 'film-campaign', $campaign->id);
        $previewMode = $revision === null
            ? 'working_draft'
            : ($campaign->published_revision_id === $revision->id ? 'published_revision' : 'historical_revision');

        return $this->previewResponse($request, [
            'catalogType' => 'film-campaign',
            'entity' => [
                'id' => $campaign->id,
                'name' => $campaign->title,
                'slug' => $campaign->slug,
                'status' => $campaign->publication_status->value,
            ],
            'previewMode' => $previewMode,
            'revisionNumber' => $revision?->version_number,
            'serviceDetail' => null,
            'industryDetail' => null,
            'portfolioDetail' => null,
            'filmCampaignPreview' => $this->filmPromotionsResolver->resolveCampaignAdminPreview($campaign, $admin, $revision),
            'publicSite' => $this->publicSiteData->resolve($request),
        ]);
    }

    private function resolveRevision(Request $request, string $type, int $entityId): ?ContentRevision
    {
        $revisionId = $request->query('revision');
        if (! is_numeric($revisionId)) {
            return null;
        }

        return ContentRevision::query()
            ->where('revisionable_type', $type)
            ->where('revisionable_id', $entityId)
            ->findOrFail((int) $revisionId);
    }

    /** @param array<string, mixed> $props */
    private function previewResponse(Request $request, array $props): HttpResponse
    {
        $response = Inertia::render('admin/catalog/preview', $props)->toResponse($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
