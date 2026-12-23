<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicCatalogResolver;
use Inertia\Inertia;
use Inertia\Response;

class AboutController
{
    public function __invoke(PublicCatalogResolver $catalog): Response
    {
        $about = $catalog->resolveAboutPublic();

        return Inertia::render('public/about', [
            'about' => $about,
            'seo' => $about['seo'],
            'headerVariant' => ($about['is_published'] && $about['has_hero']) ? 'transparent' : 'solid',
        ]);
    }
}
