<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPasswordConfirmed
{
    public static function recent(Request $request): bool
    {
        $confirmed = $request->session()->get('admin.confirmed_at');

        return is_int($confirmed) && $confirmed > now()->getTimestamp() - config()->integer('admin.confirmation_seconds');
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::recent($request)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Confirm your password to continue.'], 423);
        }

        $return = match (true) {
            $request->routeIs('admin.profile.update') => 'admin.profile',
            $request->routeIs('admin.two-factor.*') => 'admin.two-factor.enrollment',
            $request->routeIs('admin.administrators.*') => 'admin.administrators.index',
            $request->routeIs('admin.roles.*') => 'admin.roles.index',
            $request->routeIs('admin.seo.*') => 'admin.seo.sitemap-robots',
            $request->routeIs('admin.settings.email.*') => 'admin.settings.email',
            $request->routeIs('admin.settings.analytics.*') => 'admin.settings.analytics',
            default => 'admin.security',
        };

        $request->session()->put('admin.confirm_return', $return);

        return to_route('admin.password.confirm');
    }
}
