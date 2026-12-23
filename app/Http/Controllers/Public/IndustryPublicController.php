<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicCatalogResolver;
use Inertia\Inertia;
use Inertia\Response;

class IndustryPublicController
{
    public function index(PublicCatalogResolver $catalog): Response
    {
        $industriesPage = $catalog->resolveIndustriesIndexPublic();

        return Inertia::render('public/industries/index', [
            'industriesPage' => $industriesPage,
            'seo' => $industriesPage['seo'],
            'headerVariant' => ($industriesPage['is_published'] && $industriesPage['has_hero']) ? 'transparent' : 'solid',
        ]);
    }

    public function show(string $slug, PublicCatalogResolver $catalog): Response
    {
        $industryDetail = $catalog->resolveIndustryShowPublic($slug);

        if ($industryDetail === null) {
            abort(404);
        }

        return Inertia::render('public/industries/show', [
            'industryDetail' => $industryDetail,
            'seo' => $industryDetail['seo'],
            'headerVariant' => 'transparent',
        ]);
    }
}
