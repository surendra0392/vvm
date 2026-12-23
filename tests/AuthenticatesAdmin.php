<?php

namespace Tests;

use App\Enums\AdminStatus;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

trait AuthenticatesAdmin
{
    use TracksAdminBrowserSession;

    /** @var array<int, string> */
    protected array $adminTotpSecrets = [];

    protected function makeAdminWithRole(string $roleSlug, bool $withConfirmedTwoFactor = true, ?string $email = null): Admin
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $secret = $withConfirmedTwoFactor ? app(Google2FA::class)->generateSecretKey() : null;

        $admin = Admin::factory()->create([
            'email' => $email ?? Str::lower(Str::random(10)).'@vvm-test.local',
            'password' => Hash::make('vvm-testing-only-Strong!123'),
            'status' => AdminStatus::Active,
        ]);

        if ($secret !== null) {
            $admin->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => ['vvm-recovery-code-1', 'vvm-recovery-code-2'],
                'two_factor_confirmed_at' => now()->subHour(),
            ])->save();
            $this->adminTotpSecrets[$admin->id] = $secret;
        }

        $admin->roles()->syncWithoutDetaching([$role->id]);

        return $admin->fresh();
    }

    protected function signInAdmin(Admin $admin, bool $confirmRecentPassword = false): void
    {
        // Reset previous client session cleanly when switching admin accounts inside one test.
        session()->invalidate();
        Auth::forgetGuards();
        $this->flushSession();
        $this->forgetAdminBrowserSession();

        $loginResponse = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'vvm-testing-only-Strong!123',
        ]);

        if ($loginResponse->isRedirect(route('admin.two-factor.challenge', [], false))
            || str_contains((string) $loginResponse->headers->get('Location'), '/admin/two-factor-challenge')) {
            $secret = $this->adminTotpSecrets[$admin->id] ?? (string) $admin->two_factor_secret;
            $code = app(Google2FA::class)->getCurrentOtp($secret);
            $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect();
        }

        if ($confirmRecentPassword) {
            $this->post('/admin/confirm-password', [
                'password' => 'vvm-testing-only-Strong!123',
            ])->assertRedirect();
        }
    }
}
