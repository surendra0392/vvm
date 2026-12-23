<?php

namespace App\Http\Controllers\Public;

use App\Services\Seo\SitemapGeneratorService;
use Illuminate\Http\Response;

final class SitemapController
{
    public function __construct(
        private readonly SitemapGeneratorService $sitemap,
    ) {}

    public function __invoke(): Response
    {
        return response($this->sitemap->xml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }
}
