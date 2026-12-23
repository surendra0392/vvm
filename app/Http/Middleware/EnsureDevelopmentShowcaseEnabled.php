<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts the development-only public design system showcase strictly to
 * local and testing environments and marks all responses noindex/no-store.
 */
final class EnsureDevelopmentShowcaseEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment(['local', 'testing']) || ! config('site.enable_design_showcase', false)) {
            abort(404);
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
