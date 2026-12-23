<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminTwoFactorRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if (! $admin instanceof Admin || ! $admin->securityEligible()) {
            if ($request->expectsJson()) {
                abort(403, 'Complete two-factor enrollment first.');
            }

            return to_route('admin.two-factor.enrollment');
        }

        return $next($request);
    }
}
