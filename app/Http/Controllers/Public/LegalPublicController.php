<?php

namespace App\Http\Controllers\Public;

use App\Services\PublicContent\PublicLegalResolver;
use Inertia\Inertia;
use Inertia\Response;

final class LegalPublicController
{
    public function __construct(
        private readonly PublicLegalResolver $legal,
    ) {}

    public function privacyPolicy(): Response
    {
        $payload = $this->legal->resolvePublicLegal('privacy-policy');
        abort_if($payload === null, 404);

        return Inertia::render('public/legal/show', [
            'legal' => $payload,
            'headerVariant' => 'solid',
        ]);
    }

    public function termsAndConditions(): Response
    {
        $payload = $this->legal->resolvePublicLegal('terms-and-conditions');
        abort_if($payload === null, 404);

        return Inertia::render('public/legal/show', [
            'legal' => $payload,
            'headerVariant' => 'solid',
        ]);
    }
}
