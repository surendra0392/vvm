<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicHomepageResolver;
use Inertia\Inertia;
use Inertia\Response;

class HomeController
{
    public function __invoke(PublicHomepageResolver $homepageResolver): Response
    {
        $homepage = $homepageResolver->resolvePublic();

        return Inertia::render('public/home', [
            'tagline' => config()->string('site.tagline'),
            'email' => config()->string('site.email'),
            'seo' => $homepage['seo'],
            'headerVariant' => ($homepage['is_published'] && $homepage['has_hero']) ? 'transparent' : 'solid',
            'homepage' => $homepage,
        ]);
    }
}
