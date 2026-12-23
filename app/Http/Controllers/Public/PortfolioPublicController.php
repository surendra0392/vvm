<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicPortfolioResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioPublicController
{
    public function index(Request $request, PublicPortfolioResolver $portfolio): Response
    {
        $data = $portfolio->resolveIndexPublic($request);

        return Inertia::render('public/portfolio/index', [
            'portfolioIndex' => $data,
            'seo' => $data['seo'],
            'headerVariant' => ($data['is_published'] && $data['has_hero']) ? 'transparent' : 'solid',
        ]);
    }

    public function show(string $slug, PublicPortfolioResolver $portfolio): Response
    {
        $detail = $portfolio->resolveShowPublic($slug);

        abort_if($detail === null, 404);

        return Inertia::render('public/portfolio/show', [
            'projectDetail' => $detail,
            'seo' => $detail['seo'],
            'headerVariant' => ($detail['has_hero'] ?? false) ? 'transparent' : 'solid',
        ]);
    }
}
