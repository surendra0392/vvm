<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\AdminSession;
use App\Support\Admin\AdminFlow;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminGuest
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = AdminFlow::guard();
        $admin = $guard->forgetUser()->user();

        if ($admin instanceof Admin) {
            $session = AdminSession::where('session_digest', AdminFlow::digest($request))->first();
            if (! $guard->viaRemember() && $admin->isEligible() && $session !== null
                && $session->admin_id === $admin->getKey() && ! $session->expired()) {
                return $admin->securityEligible()
                    ? redirect(AdminFlow::intended(null, $admin))
                    : to_route('admin.two-factor.enrollment');
            }

            AdminFlow::terminate($request);
        }

        return $next($request);
    }
}
