<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicFilmPromotionsResolver;
use Inertia\Inertia;
use Inertia\Response;

class FilmPromotionsPublicController
{
    public function __invoke(PublicFilmPromotionsResolver $resolver): Response
    {
        $filmPromotions = $resolver->resolvePublic();

        return Inertia::render('public/film-promotions/index', [
            'filmPromotions' => $filmPromotions,
            'seo' => $filmPromotions['seo'],
            'headerVariant' => ($filmPromotions['is_published'] && $filmPromotions['has_hero']) ? 'transparent' : 'solid',
        ]);
    }
}
