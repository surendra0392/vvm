<?php

namespace App\Http\Middleware;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Support\Admin\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPermission
{
    public function handle(Request $request, Closure $next, string $mode, string ...$permissions): Response
    {
        $admin = $request->user('admin');
        $allowed = $admin instanceof Admin && match ($mode) {
            'any' => $admin->hasAnyPermission(array_values($permissions)),
            'all' => $admin->hasAllPermissions(array_values($permissions)),
            'role' => $admin->securityEligible() && count($permissions) === 1 && $admin->hasRole(array_values($permissions)[0]),
            default => false,
        };

        if (! $allowed) {
            Audit::limited(AuditEvent::AdminAccessDenied, $request->ip(), $admin instanceof Admin ? $admin : null);
            abort(403);
        }

        return $next($request);
    }
}
