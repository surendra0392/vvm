<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicCatalogResolver;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServicePublicController
{
    public function index(PublicCatalogResolver $catalog): Response
    {
        $servicesPage = $catalog->resolveServicesIndexPublic();

        return Inertia::render('public/services/index', [
            'servicesPage' => $servicesPage,
            'seo' => $servicesPage['seo'],
            'headerVariant' => ($servicesPage['is_published'] && $servicesPage['has_hero']) ? 'transparent' : 'solid',
        ]);
    }

    public function show(string $slug, PublicCatalogResolver $catalog): Response|RedirectResponse
    {
        $serviceDetail = $catalog->resolveServiceShowPublic($slug);

        if ($serviceDetail === null) {
            abort(404);
        }

        if (isset($serviceDetail['redirect_to'])) {
            if ($serviceDetail['route_available']) {
                return redirect()->to((string) $serviceDetail['redirect_to'], 301);
            }

            abort(404);
        }

        return Inertia::render('public/services/show', [
            'serviceDetail' => $serviceDetail,
            'seo' => $serviceDetail['seo'],
            'headerVariant' => 'transparent',
        ]);
    }
}
