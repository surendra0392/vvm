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
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordRecoveryController
{
    public function send(Request $request): RedirectResponse
    {
        $email = Str::lower(trim($request->validate(['email' => ['required', 'email', 'max:255']])['email']));

        try {
            Password::broker('admins')->sendResetLink(['email' => $email, 'status' => 'active']);
        } catch (TransportExceptionInterface) {
            // Transport diagnostics may contain a reset URL. Keep the response generic.
        }

        Audit::limited(AuditEvent::AdminResetRequested, $request->ip());

        return back()->with('admin_status', 'If the account is eligible, a password reset link will be sent.');
    }

    public function form(Request $request, string $token): RedirectResponse
    {
        $email = Str::lower(trim($request->query->getString('email')));
        $admin = Admin::active()->where('email', $email)->first();
        $valid = $admin !== null && Password::broker('admins')->tokenExists($admin, $token);
        // Keep the token out of serialized data and history props.
        if ($valid) {
            $request->session()->put('admin.reset', ['email' => $email, 'token' => $token]);
        } else {
            $request->session()->forget('admin.reset');
        }

        return to_route('admin.password.reset.form');
    }

    public function show(Request $request): Response
    {
        return Inertia::render('admin/auth/reset', ['valid' => $request->session()->has('admin.reset')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $input = $request->validate(['password' => PasswordRules::newPassword()]);
        $state = $request->session()->get('admin.reset');
        if (! is_array($state) || ! is_string($state['email'] ?? null) || ! is_string($state['token'] ?? null)) {
            throw ValidationException::withMessages(['password' => 'This reset link is invalid or has expired.']);
        }

        $status = DB::transaction(function () use ($input, $state) {
            $admin = Admin::active()->where('email', $state['email'])->lockForUpdate()->first();
            if ($admin === null) {
                return Password::INVALID_USER;
            }

            return Password::broker('admins')->reset([
                'email' => $state['email'], 'token' => $state['token'], 'password' => $input['password'],
                'password_confirmation' => $input['password'], 'status' => 'active',
            ], function (Admin $admin, string $password): void {
                $admin->forceFill(['password' => $password, 'password_changed_at' => now(), 'remember_token' => Str::random(60)])->save();
                $admin->adminSessions()->whereNull('revoked_at')->update(['revoked_at' => now()]);
                Audit::record(AuditEvent::AdminResetCompleted, $admin);
            });
        }, 3);

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'This reset link is invalid or has expired.']);
        }

        AdminFlow::terminate($request);

        return to_route('admin.login')->with('admin_status', 'Password reset. Sign in with your new password.');
    }
}
