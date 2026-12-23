<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies defensive HTTP security headers across all web, public, admin, and error responses.
 * Preserves compatibility with Inertia SSR, bundled Vite assets, YouTube/Vimeo portfolio embeds,
 * Cloudflare R2/S3 media hosts, and consent-gated analytics while forbidding inline script execution.
 */
final class ApplySecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        $isAdmin = $request->is('admin', 'admin/*');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', $isAdmin ? 'DENY' : 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', $isAdmin ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()',
        );

        if (app()->isProduction()
            && $request->isSecure()
            && config('site.security_headers.hsts_enabled', true)) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config('site.security_headers.csp_enabled', true) && ! Vite::isRunningHot()) {
            $csp = $this->buildCsp($isAdmin);
            $headerName = config('site.security_headers.csp_report_only', false)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            if (! $response->headers->has('Content-Security-Policy')
                && ! $response->headers->has('Content-Security-Policy-Report-Only')) {
                $response->headers->set($headerName, $csp);
            }
        }

        return $response;
    }

    private function buildCsp(bool $isAdmin): string
    {
        $mediaHost = $this->externalMediaOrigin();

        $imgSources = ["'self'", 'data:', 'blob:'];
        $mediaSources = ["'self'", 'blob:'];
        if ($mediaHost !== null) {
            $imgSources[] = $mediaHost;
            $mediaSources[] = $mediaHost;
        }

        if ($isAdmin) {
            return implode('; ', [
                "default-src 'self'",
                "base-uri 'self'",
                "object-src 'none'",
                "form-action 'self'",
                "frame-ancestors 'none'",
                "script-src 'self'",
                "style-src 'self' 'unsafe-inline'",
                'img-src '.implode(' ', $imgSources),
                "font-src 'self' data:",
                'media-src '.implode(' ', $mediaSources),
                "connect-src 'self'",
                "frame-src 'none'",
            ]);
        }

        $publicImgSources = array_merge($imgSources, [
            'https://www.google-analytics.com',
            'https://www.facebook.com',
        ]);

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "script-src 'self' https://www.googletagmanager.com https://connect.facebook.net",
            "style-src 'self' 'unsafe-inline'",
            'img-src '.implode(' ', $publicImgSources),
            "font-src 'self' data:",
            'media-src '.implode(' ', $mediaSources),
            "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://analytics.google.com https://www.googletagmanager.com",
            "frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com",
        ]);
    }

    private function externalMediaOrigin(): ?string
    {
        $rawUrl = config('filesystems.disks.s3.url') ?: config('filesystems.disks.s3.endpoint');
        if (! is_string($rawUrl) || trim($rawUrl) === '') {
            return null;
        }

        $parts = parse_url(trim($rawUrl));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return strtolower((string) $parts['scheme']).'://'.strtolower((string) $parts['host']).$port;
    }
}
