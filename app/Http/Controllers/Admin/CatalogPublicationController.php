<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Editorial\PublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CatalogPublicationController
{
    public function __construct(
        private readonly PublicationService $publication,
    ) {}

    public function publishService(Request $request, Service $service): RedirectResponse
    {
        $admin = $this->admin($request);
        $this->publication->publish($service, $admin, null, allowDirectPublish: $request->boolean('direct_publish', true));

        return to_route('admin.services.show', $service)->with('admin_status', 'Service published.');
    }

    public function unpublishService(Request $request, Service $service): RedirectResponse
    {
        $this->publication->unpublish($service, $this->admin($request));

        return to_route('admin.services.show', $service)->with('admin_status', 'Service unpublished.');
    }

    public function publishIndustry(Request $request, Industry $industry): RedirectResponse
    {
        $admin = $this->admin($request);
        $this->publication->publish($industry, $admin, null, allowDirectPublish: $request->boolean('direct_publish', true));

        return to_route('admin.industries.show', $industry)->with('admin_status', 'Industry published.');
    }

    public function unpublishIndustry(Request $request, Industry $industry): RedirectResponse
    {
        $this->publication->unpublish($industry, $this->admin($request));

        return to_route('admin.industries.show', $industry)->with('admin_status', 'Industry unpublished.');
    }

    public function publishProject(Request $request, PortfolioProject $project): RedirectResponse
    {
        $admin = $this->admin($request);
        $this->publication->publish($project, $admin, null, allowDirectPublish: $request->boolean('direct_publish', true));

        return to_route('admin.portfolio.show', $project)->with('admin_status', 'Portfolio project published.');
    }

    public function unpublishProject(Request $request, PortfolioProject $project): RedirectResponse
    {
        $this->publication->unpublish($project, $this->admin($request));

        return to_route('admin.portfolio.show', $project)->with('admin_status', 'Portfolio project unpublished.');
    }

    public function publishCampaign(Request $request, FilmCampaign $campaign): RedirectResponse
    {
        $admin = $this->admin($request);
        $this->publication->publish($campaign, $admin, null, allowDirectPublish: $request->boolean('direct_publish', true));

        return to_route('admin.film-campaigns.show', $campaign)->with('admin_status', 'Film campaign public presentation published.');
    }

    public function unpublishCampaign(Request $request, FilmCampaign $campaign): RedirectResponse
    {
        $this->publication->unpublish($campaign, $this->admin($request));

        return to_route('admin.film-campaigns.show', $campaign)->with('admin_status', 'Film campaign public presentation unpublished.');
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        return $admin;
    }
}
