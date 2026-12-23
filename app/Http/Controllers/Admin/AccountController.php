<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Middleware\AdminPasswordConfirmed;
use App\Http\Requests\Admin\ProfileRequest;
use App\Models\Admin;
use App\Models\AdminSession;
use App\Support\Admin\AdminFlow;
use App\Support\Admin\Audit;
use App\Support\Admin\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountController
{
    public function profile(Request $request): Response
    {
        $admin = $this->admin($request);

        return Inertia::render('admin/account/profile', ['profile' => [
            'name' => $admin->name, 'email' => $admin->email, 'phone' => $admin->phone,
            'job_title' => $admin->job_title, 'status' => $admin->status->value,
            'last_login_at' => $admin->last_login_at?->toIso8601String(),
        ]]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $admin = $this->admin($request);
        $input = $request->validated();
        $emailChanged = $admin->email !== $input['email'];

        if ($emailChanged && ! AdminPasswordConfirmed::recent($request)) {
            $request->session()->put('admin.confirm_return', 'admin.profile');

            return to_route('admin.password.confirm');
        }

        DB::transaction(function () use ($admin, $input, $request): void {
            $admin = Admin::query()->whereKey($admin->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($admin->isEligible(), 403);
            if ($admin->email !== $input['email']) {
                abort_unless(AdminPasswordConfirmed::recent($request), 409);
                DB::table('admin_password_reset_tokens')->whereIn('email', [$admin->email, $input['email']])->delete();
                $admin->forceFill(['email_verified_at' => null]);
            }

            $admin->fill($input)->save();
            Audit::recordModel(AuditEvent::AdministratorUpdated, 'admin-auth', $admin, $admin, 'Updated administrator profile');
        }, 3);

        return to_route('admin.profile')->with('admin_status', 'Profile updated.');
    }

    public function security(Request $request): Response
    {
        $admin = $this->admin($request);

        return Inertia::render('admin/account/security', [
            'passwordChanged' => $admin->password_changed_at?->toIso8601String(),
            'sessions' => $admin->adminSessions()->whereNull('revoked_at')
                ->where('last_seen_at', '>', now()->subMinutes(config()->integer('admin.idle_minutes')))
                ->where('authenticated_at', '>', now()->subMinutes(config()->integer('admin.absolute_minutes')))
                ->latest('last_seen_at')->get()->map(fn (AdminSession $session) => [
                    'reference' => $session->id, 'device' => $session->device,
                    'last_seen_at' => $session->last_seen_at->toIso8601String(),
                    'current' => hash_equals($session->session_digest, AdminFlow::digest($request)),
                ]),
            'recentlyConfirmed' => AdminPasswordConfirmed::recent($request),
        ]);
    }

    public function enrollment(Request $request): Response
    {
        $admin = $this->admin($request);

        return Inertia::render('admin/auth/enrollment', [
            'configured' => $admin->two_factor_secret !== null,
            'confirmed' => $admin->hasConfirmedTwoFactor(),
            'recentlyConfirmed' => AdminPasswordConfirmed::recent($request),
        ]);
    }

    public function password(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => PasswordRules::newPassword(),
        ]);

        DB::transaction(function () use ($request, $input): void {
            $admin = Admin::query()->lockForUpdate()->whereKey($this->admin($request)->getKey())->firstOrFail();
            abort_unless($admin->isEligible(), 403);
            if (! AdminFlow::passwordMatches($admin, $input['current_password'])) {
                throw ValidationException::withMessages(['current_password' => 'The current password could not be verified.']);
            }

            $admin->forceFill(['password' => $input['password'], 'password_changed_at' => now(), 'remember_token' => Str::random(60)])->save();
            $admin->adminSessions()->where('session_digest', '<>', AdminFlow::digest($request))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('admin_password_reset_tokens')->where('email', $admin->email)->delete();
            Audit::record(AuditEvent::AdminPasswordChanged, $admin);
        });

        $request->session()->forget('admin.confirmed_at');

        return to_route('admin.security')->with('admin_status', 'Password changed. Other sessions were signed out.');
    }

    public function revoke(Request $request, string $reference): RedirectResponse
    {
        $admin = $this->admin($request);
        $session = $admin->adminSessions()->whereKey($reference)->whereNull('revoked_at')->firstOrFail();
        if (hash_equals($session->session_digest, AdminFlow::digest($request))) {
            return app(AuthenticationController::class)->logout($request);
        }

        DB::transaction(function () use ($session, $admin): void {
            $session->update(['revoked_at' => now()]);
            Audit::record(AuditEvent::AdminSessionRevoked, $admin);
        });

        return to_route('admin.security')->with('admin_status', 'Session signed out.');
    }

    public function revokeOthers(Request $request): RedirectResponse
    {
        $admin = $this->admin($request);
        DB::transaction(function () use ($request, $admin): void {
            $admin->adminSessions()->where('session_digest', '<>', AdminFlow::digest($request))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            Audit::record(AuditEvent::AdminOtherSessionsRevoked, $admin);
        });

        return to_route('admin.security')->with('admin_status', 'Other sessions signed out.');
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        return $admin;
    }
}
