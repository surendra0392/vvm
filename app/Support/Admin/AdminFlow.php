<?php

namespace App\Support\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\AdminSession;
use App\Support\SafeDestination;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

final class AdminFlow
{
    public const string PENDING = 'admin.challenge';

    public static function guard(): SessionGuard
    {
        return Auth::guard('admin');
    }

    public static function admin(): Admin
    {
        $admin = self::guard()->user();
        abort_unless($admin instanceof Admin, 401);

        return $admin;
    }

    public static function digest(Request $request): string
    {
        return hash_hmac('sha256', $request->session()->getId(), config()->string('app.key'));
    }

    public static function proof(Admin $admin): string
    {
        return hash_hmac('sha256', $admin->getAuthPassword().'|'.$admin->getRememberToken(), config()->string('app.key'));
    }

    public static function passwordMatches(Admin $admin, string $password): bool
    {
        return strlen($password) <= PasswordRules::maximumBytes() && ! str_contains($password, chr(0))
            && Hash::check($password, $admin->getAuthPassword());
    }

    public static function pendingAdmin(Request $request): ?Admin
    {
        $state = $request->session()->get(self::PENDING);

        if (! is_array($state) || ! is_int($state['id'] ?? null) || ! is_int($state['expires'] ?? null)
            || $state['expires'] <= now()->getTimestamp() || ! is_string($state['proof'] ?? null)) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        $admin = Admin::find($state['id']);
        if ($admin === null || ! $admin->isEligible() || ! $admin->hasConfirmedTwoFactor()
            || ! hash_equals($state['proof'], self::proof($admin))) {
            $request->session()->forget(self::PENDING);

            return null;
        }

        return $admin;
    }

    public static function complete(Request $request, Admin $admin): RedirectResponse
    {
        $request->session()->forget([self::PENDING, 'admin.confirmed_at', 'admin.confirm_return']);
        self::guard()->login($admin, false);
        $request->session()->regenerateToken();

        $needsEnrollment = $admin->requiresTwoFactor() && ! $admin->hasConfirmedTwoFactor();
        DB::transaction(function () use ($request, $admin, $needsEnrollment): void {
            AdminSession::create([
                'admin_id' => $admin->getKey(),
                'session_digest' => self::digest($request),
                'authenticated_at' => now(),
                'last_seen_at' => now(),
                'device' => self::device($request->userAgent() ?? ''),
            ]);
            if (! $needsEnrollment) {
                $admin->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
                Audit::record(AuditEvent::AdminLogin, $admin);
            }
        });

        $intended = $request->session()->pull('url.intended');

        if ($needsEnrollment) {
            $request->session()->put('admin.first_enrollment', true);

            return to_route('admin.two-factor.enrollment');
        }

        return redirect(self::intended(is_string($intended) ? $intended : null, $admin));
    }

    public static function terminate(Request $request): void
    {
        AdminSession::query()->where('session_digest', self::digest($request))->whereNull('revoked_at')->update(['revoked_at' => now()]);
        self::guard()->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();
    }

    public static function intended(?string $candidate, Admin $admin): string
    {
        if ($candidate !== null && ! str_starts_with($candidate, '/') && SafeDestination::canonical($candidate)) {
            $candidate = parse_url($candidate, PHP_URL_PATH);
        } elseif ($candidate !== null && ! str_starts_with($candidate, '/')) {
            // Local HTTP installations still require the exact configured origin.
            $origin = rtrim(config()->string('app.url'), '/');
            $candidate = str_starts_with($candidate, $origin.'/') ? substr($candidate, strlen($origin)) : null;
        }

        if (is_string($candidate) && SafeDestination::internal($candidate)
            && in_array($candidate, ['/admin/profile', '/admin/security'], true)) {
            return $candidate;
        }

        return $admin->hasPermission('dashboard.view') ? '/admin/dashboard' : '/admin/profile';
    }

    private static function device(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Unknown browser',
        };

        return $browser.(str_contains($agent, 'Mobile') || str_contains($agent, 'Android') ? ' · Mobile' : ' · Desktop or unknown');
    }
}
