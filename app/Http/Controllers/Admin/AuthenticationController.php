<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Support\Admin\AdminFlow;
use App\Support\Admin\Audit;
use App\Support\Admin\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticationController
{
    public function login(Request $request): RedirectResponse
    {
        $request->session()->forget(AdminFlow::PENDING);
        $input = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string']]);
        $email = Str::lower(trim($input['email']));
        $key = 'admin-login:'.hash('sha256', $email.'|'.$request->ip());
        $ip = 'admin-login-ip:'.hash('sha256', $request->ip() ?? '');
        $this->checkLimit($key, 'login', $request);
        $this->checkLimit($ip, 'login_ip', $request);

        $guard = AdminFlow::guard();
        $credentials = ['email' => $email, 'password' => $input['password'], 'status' => 'active'];
        $candidate = null;
        if (strlen($input['password']) <= PasswordRules::maximumBytes() && ! str_contains($input['password'], chr(0))) {
            // Laravel's guard timeboxes provider lookup and password verification.
            if ($guard->validate($credentials)) {
                $candidate = $guard->getLastAttempted();
            }
        }

        if ($candidate instanceof Admin) {
            $response = DB::transaction(function () use ($candidate, $request): ?RedirectResponse {
                $admin = Admin::query()->lockForUpdate()->whereKey($candidate->getKey())->first();

                if ($admin === null || ! $admin->isEligible() || ! hash_equals(AdminFlow::proof($admin), AdminFlow::proof($candidate))) {
                    return null;
                }

                if ($admin->hasConfirmedTwoFactor()) {
                    $request->session()->regenerate(true);
                    $request->session()->put(AdminFlow::PENDING, [
                        'id' => $admin->getKey(),
                        'proof' => AdminFlow::proof($admin),
                        'expires' => now()->getTimestamp() + config()->integer('admin.challenge_seconds'),
                    ]);

                    return to_route('admin.two-factor.challenge');
                }

                return AdminFlow::complete($request, $admin);
            }, 3);
            if ($response !== null) {
                RateLimiter::clear($key);

                return $response;
            }
        }

        RateLimiter::hit($key, 60);
        RateLimiter::hit($ip, 60);
        Audit::limited(AuditEvent::AdminLoginFailed, $request->ip());

        throw ValidationException::withMessages(['email' => 'The sign-in details could not be verified.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        if ($admin instanceof Admin) {
            Audit::record(AuditEvent::AdminLogout, $admin);
        }

        AdminFlow::terminate($request);

        return to_route('admin.login');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        $password = $request->validate(['password' => ['required', 'string']])['password'];
        $key = 'admin-password-confirm:'.$admin->getKey().'|'.$request->ip();
        $this->checkLimit($key, 'confirmation', $request);
        if (! AdminFlow::passwordMatches($admin, $password)) {
            RateLimiter::hit($key, 60);
            Audit::limited(AuditEvent::AdminConfirmFailed, $request->ip(), $admin);
            throw ValidationException::withMessages(['password' => 'The password could not be verified.']);
        }

        RateLimiter::clear($key);
        $request->session()->put('admin.confirmed_at', now()->getTimestamp());
        $return = $request->session()->pull('admin.confirm_return');

        return to_route(in_array($return, ['admin.security', 'admin.profile', 'admin.two-factor.enrollment', 'admin.administrators.index', 'admin.roles.index'], true)
            ? $return : ($admin->securityEligible() ? 'admin.security' : 'admin.two-factor.enrollment'));
    }

    public function confirmation(Request $request): Response
    {
        if ($request->query('flow') === 'enrollment') {
            $request->session()->put('admin.confirm_return', 'admin.two-factor.enrollment');
        }

        return Inertia::render('admin/auth/confirm');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        return AdminFlow::pendingAdmin($request) === null
            ? to_route('admin.login') : Inertia::render('admin/auth/challenge');
    }

    private function checkLimit(string $key, string $limit, Request $request): void
    {
        if (RateLimiter::tooManyAttempts($key, config()->integer('admin.limits.'.$limit))) {
            Audit::limited(AuditEvent::AdminThrottled, $request->ip());
            abort(429, 'Too many attempts. Please wait before trying again.', ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }
    }
}
