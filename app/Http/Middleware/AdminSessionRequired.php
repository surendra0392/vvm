<?php

namespace App\Http\Middleware;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\AdminSession;
use App\Support\Admin\AdminFlow;
use App\Support\Admin\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminSessionRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = AdminFlow::guard();
        $guard->forgetUser();
        $admin = $guard->user();
        $session = $admin !== null || $request->session()->has($guard->getName())
            ? AdminSession::where('session_digest', AdminFlow::digest($request))->first() : null;

        if (! $admin instanceof Admin || $guard->viaRemember() || ! $admin->isEligible() || $session === null
            || $session->admin_id !== $admin->getKey() || $session->expired()) {
            if ($admin instanceof Admin && ! $admin->isEligible()) {
                Audit::limited(AuditEvent::AdminStatusDenied, $request->ip(), $admin);
            }

            if ($session !== null || $admin !== null) {
                AdminFlow::terminate($request);
            }

            if ($request->expectsJson()) {
                abort(401);
            }

            if ($request->isMethod('GET') && $session === null) {
                $request->session()->put('url.intended', '/'.$request->path());
            }

            return to_route('admin.login');
        }

        if ($session->last_seen_at->lt(now()->subMinute())) {
            AdminSession::whereKey($session->id)->whereNull('revoked_at')->update(['last_seen_at' => now()]);
        }

        $request->attributes->set(AdminSession::class, $session);
        app('auth')->shouldUse('admin');

        return $next($request);
    }
}
