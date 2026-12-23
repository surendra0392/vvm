<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Support\Admin\AdminFlow;
use App\Support\Admin\Audit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\RecoveryCode;

class TwoFactorController
{
    public function __construct(private readonly TwoFactorAuthenticationProvider $totp) {}

    public function challenge(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'code' => ['required_without:recovery_code', 'nullable', 'regex:/^\d{6}$/D'],
            'recovery_code' => ['required_without:code', 'nullable', 'string', 'max:64'],
        ]);

        $response = DB::transaction(function () use ($request, $input): ?RedirectResponse {
            $pending = AdminFlow::pendingAdmin($request);
            if ($pending === null) {
                return to_route('admin.login');
            }

            $admin = Admin::query()->lockForUpdate()->whereKey($pending->getKey())->first();
            if ($admin === null || ! $admin->isEligible() || ! $admin->hasConfirmedTwoFactor()
                || ! hash_equals(AdminFlow::proof($pending), AdminFlow::proof($admin))
                || $pending->two_factor_secret !== $admin->two_factor_secret) {
                $request->session()->forget(AdminFlow::PENDING);

                return to_route('admin.login');
            }

            $recovery = $input['recovery_code'] ?? null;
            if (is_string($recovery) && $recovery !== '') {
                $remaining = [];
                $matched = false;
                foreach ($admin->two_factor_recovery_codes ?? [] as $code) {
                    if (is_string($code) && hash_equals($code, trim($recovery))) {
                        $matched = true;
                    } else {
                        $remaining[] = $code;
                    }
                }

                if ($matched) {
                    $admin->forceFill(['two_factor_recovery_codes' => $remaining])->save();
                    Audit::record(AuditEvent::AdminRecoveryUsed, $admin);

                    return AdminFlow::complete($request, $admin);
                }
            } elseif (is_string($admin->two_factor_secret) && $this->totp->verify($admin->two_factor_secret, $input['code'] ?? '')) {
                return AdminFlow::complete($request, $admin);
            }

            return null;
        }, 3);

        if ($response !== null) {
            return $response;
        }

        Audit::limited(AuditEvent::AdminMfaFailed, $request->ip());
        throw ValidationException::withMessages(['code' => 'The verification code could not be accepted.']);
    }

    public function start(Request $request): RedirectResponse
    {
        DB::transaction(function (): void {
            $admin = $this->locked();
            if ($admin->two_factor_secret === null) {
                $admin->forceFill(['two_factor_secret' => $this->totp->generateSecretKey()])->save();
                Audit::record(AuditEvent::AdminMfaStarted, $admin);
            }
        });

        return to_route('admin.two-factor.enrollment');
    }

    public function setup(Request $request): JsonResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && ! $admin->hasConfirmedTwoFactor() && is_string($admin->two_factor_secret), 404);
        $key = $admin->two_factor_secret;
        $uri = $this->totp->qrCodeUrl(config()->string('app.name'), $admin->email, $key);
        $writer = new Writer(new ImageRenderer(new RendererStyle(224, 4), new SvgImageBackEnd));

        return response()->json(['manual_key' => $key, 'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($uri))]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'regex:/^\d{6}$/D']])['code'];

        DB::transaction(function () use ($request, $code): void {
            $admin = $this->locked();
            abort_if($admin->hasConfirmedTwoFactor(), 409);
            if (! is_string($admin->two_factor_secret) || ! $this->totp->verify($admin->two_factor_secret, $code)) {
                throw ValidationException::withMessages(['code' => 'The verification code could not be accepted.']);
            }

            $admin->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $this->codes()])->save();
            $admin->adminSessions()->where('session_digest', '<>', AdminFlow::digest($request))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            Audit::record(AuditEvent::AdminMfaConfirmed, $admin);

            if ($request->session()->pull('admin.first_enrollment', false)) {
                $admin->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
                Audit::record(AuditEvent::AdminLogin, $admin);
            }
        });

        return to_route('admin.security')->with('admin_status', 'Two-factor authentication is enabled. Save your recovery codes.');
    }

    public function recovery(Request $request): JsonResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasConfirmedTwoFactor(), 404);
        Audit::record(AuditEvent::AdminRecoveryViewed, $admin);

        return response()->json(['codes' => $admin->two_factor_recovery_codes ?? []]);
    }

    public function rotate(Request $request): RedirectResponse
    {
        DB::transaction(function (): void {
            $admin = $this->locked();
            abort_unless($admin->hasConfirmedTwoFactor(), 404);
            $admin->forceFill(['two_factor_recovery_codes' => $this->codes()])->save();
            Audit::record(AuditEvent::AdminRecoveryRotated, $admin);
        });

        return to_route('admin.security')->with('admin_status', 'Recovery codes replaced. Save the new codes.');
    }

    public function disable(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $admin = $this->locked();
            abort_if($admin->requiresTwoFactor(), 403);
            abort_unless($admin->hasConfirmedTwoFactor(), 404);
            $admin->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            $admin->adminSessions()->where('session_digest', '<>', AdminFlow::digest($request))->whereNull('revoked_at')->update(['revoked_at' => now()]);
            Audit::record(AuditEvent::AdminMfaDisabled, $admin);
        });

        return to_route('admin.security')->with('admin_status', 'Two-factor authentication disabled.');
    }

    private function locked(): Admin
    {
        $admin = Admin::query()->lockForUpdate()->whereKey(AdminFlow::admin()->getKey())->firstOrFail();
        abort_unless($admin->isEligible(), 403);

        return $admin;
    }

    /** @return list<string> */
    private function codes(): array
    {
        return array_map(fn () => RecoveryCode::generate(), range(1, 8));
    }
}
