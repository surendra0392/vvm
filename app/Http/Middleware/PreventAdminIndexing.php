<?php

namespace App\Http\Middleware;

use App\Enums\SettingGroup;
use App\Services\Settings\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PreventAdminIndexing
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'DENY');
            $response->headers->set('Referrer-Policy', 'no-referrer');

            return $response;
        }

        // Non-production or gated environments emit an HTTP X-Robots-Tag safeguard cleanly on public documents.
        if (! app()->isProduction() || ! $this->isProductionIndexingAllowed()) {
            $contentType = (string) $response->headers->get('Content-Type', '');
            if ($contentType === '' || str_contains($contentType, 'text/html') || str_contains($contentType, 'xml') || str_contains($contentType, 'text/plain')) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        return $response;
    }

    private function isProductionIndexingAllowed(): bool
    {
        try {
            if (! Schema::hasTable('settings')) {
                return false;
            }

            return (bool) app(SettingsService::class)->get(SettingGroup::Seo->value, 'allow_indexing', false);
        } catch (Throwable) {
            return false;
        }
    }
}
