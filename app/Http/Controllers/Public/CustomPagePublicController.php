<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicLegalResolver;
use Inertia\Inertia;
use Inertia\Response;

final class CustomPagePublicController
{
    public function __construct(
        private readonly PublicLegalResolver $legal,
    ) {}

    public function show(string $slug): Response
    {
        $payload = $this->legal->resolvePublicCustomPage($slug);
        abort_if($payload === null, 404);

        return Inertia::render('public/custom/show', [
            'customPage' => $payload,
            'headerVariant' => 'solid',
        ]);
    }
}
