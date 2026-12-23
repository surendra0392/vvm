<?php

use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\HandleConfiguredRedirects;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventAdminIndexing;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(
            at: static function (): array {
                $hosts = [];
                foreach ([config('app.url'), config('site.canonical_url')] as $url) {
                    if (is_string($url) && $url !== '') {
                        $host = parse_url($url, PHP_URL_HOST);
                        if (is_string($host) && $host !== '') {
                            $hosts[] = $host;
                        }
                    }
                }

                $extra = (string) config('site.trusted_hosts', '');
                foreach (explode(',', $extra) as $candidate) {
                    $clean = trim($candidate);
                    if ($clean !== '') {
                        $hosts[] = $clean;
                    }
                }

                return array_values(array_map(
                    static fn (string $h): string => '^'.preg_quote($h, '/').'$',
                    array_unique($hosts),
                ));
            },
            subdomains: false,
        );

        $middleware->prepend(HandleConfiguredRedirects::class);
        $middleware->append(PreventAdminIndexing::class);
        $middleware->append(ApplySecurityHeaders::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'recovery_code', 'token']);
        $exceptions->render(function (ValidationException $exception, Request $request): void {
            $destination = match ($request->route()?->getName()) {
                'admin.login.store' => 'admin.login',
                'admin.password.email' => 'admin.password.request',
                'admin.password.update' => 'admin.password.reset.form',
                'admin.password.confirm.store' => 'admin.password.confirm',
                'admin.two-factor.challenge.store' => 'admin.two-factor.challenge',
                'admin.two-factor.confirm' => 'admin.two-factor.enrollment',
                'admin.profile.update' => 'admin.profile',
                'admin.security.password' => 'admin.security',
                default => null,
            };

            if ($destination !== null) {
                $exception->redirectTo(route($destination));
            }
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419 && $request->is('admin', 'admin/*') && ! $request->expectsJson()) {
                return redirect()->route('admin.login')->with('admin_status', 'Your form expired. Please try again.');
            }

            if ($request->is('admin', 'admin/*') && $response->getStatusCode() >= 500 && $response->getStatusCode() !== 503) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Unable to complete the administrator request.'], $response->getStatusCode())
                    : response()->view('errors.500', [], $response->getStatusCode());
            }

            return $response;
        });
    })
    ->create();
