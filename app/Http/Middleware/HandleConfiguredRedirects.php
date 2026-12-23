<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Services\Seo\RedirectService;
use App\Support\SafeDestination;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Resolves active database-configured 301/302 redirects strictly on public GET/HEAD requests
 * outside protected admin, form-submission, media, and system namespaces.
 */
final class HandleConfiguredRedirects
{
    public function __construct(
        private readonly RedirectService $redirects,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = SafeDestination::path('/'.ltrim($request->path(), '/'));

        if ($this->redirects->isReservedSource($path)) {
            return $next($request);
        }

        try {
            $map = $this->redirects->cachedActiveMap();
        } catch (Throwable) {
            return $next($request);
        }

        $match = $map[$path] ?? null;
        if ($match === null) {
            return $next($request);
        }

        // Prevent infinite loop if destination somehow resolves back to request path.
        if (SafeDestination::internal($match['destination']) && SafeDestination::path($match['destination']) === $path) {
            return $next($request);
        }

        try {
            Redirect::query()->whereKey($match['id'])->update([
                'last_hit_at' => now(),
            ]);
            Redirect::query()->whereKey($match['id'])->increment('hit_count');
        } catch (Throwable) {
            // Never fail a public redirect due to hit counter telemetry.
        }

        $response = redirect()->to($match['destination'], $match['status_code']);
        $response->headers->set('Cache-Control', 'no-cache');

        return $response;
    }
}
