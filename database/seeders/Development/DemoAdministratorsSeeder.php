<?php

namespace Database\Seeders\Development;

use App\Enums\AdminStatus;
use App\Models\Admin;
use App\Models\Role;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\RecoveryCode;

/**
 * Seeds 12 synthetic demonstration administrator accounts spanning all 8 roles.
 * Strictly guarded and uses ephemeral high-entropy per-execution passwords under example.test.
 */
class DemoAdministratorsSeeder extends Seeder
{
    /** @var list<array{email: string, name: string, role: string, status: AdminStatus}> */
    public const array ACCOUNTS = [
        ['email' => 'demo.superadmin.01@vvm-demo.example.test', 'name' => 'Demo Super Admin 01', 'role' => 'super-admin', 'status' => AdminStatus::Active],
        ['email' => 'demo.admin.01@vvm-demo.example.test', 'name' => 'Demo Administrator 01', 'role' => 'administrator', 'status' => AdminStatus::Active],
        ['email' => 'demo.admin.02@vvm-demo.example.test', 'name' => 'Demo Administrator 02', 'role' => 'administrator', 'status' => AdminStatus::Active],
        ['email' => 'demo.content.01@vvm-demo.example.test', 'name' => 'Demo Content Manager 01', 'role' => 'content-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.content.02@vvm-demo.example.test', 'name' => 'Demo Content Manager 02', 'role' => 'content-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.creative.01@vvm-demo.example.test', 'name' => 'Demo Creative Manager 01', 'role' => 'creative-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.film.01@vvm-demo.example.test', 'name' => 'Demo Film Manager 01', 'role' => 'film-campaign-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.film.02@vvm-demo.example.test', 'name' => 'Demo Film Manager 02', 'role' => 'film-campaign-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.leads.01@vvm-demo.example.test', 'name' => 'Demo Lead Manager 01', 'role' => 'lead-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.leads.02@vvm-demo.example.test', 'name' => 'Demo Lead Manager 02', 'role' => 'lead-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.seo.01@vvm-demo.example.test', 'name' => 'Demo SEO Manager 01', 'role' => 'seo-manager', 'status' => AdminStatus::Active],
        ['email' => 'demo.viewer.01@vvm-demo.example.test', 'name' => 'Demo Viewer 01', 'role' => 'viewer', 'status' => AdminStatus::Active],
    ];

    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $roles = Role::query()->get()->keyBy('slug');

            foreach (self::ACCOUNTS as $account) {
                $requires2fa = in_array($account['role'], ['super-admin', 'administrator'], true);

                $admin = Admin::query()->firstOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'status' => $account['status'],
                        'password' => Str::password(24),
                    ],
                );

                if ($admin->password_changed_at === null || ($requires2fa && ! $admin->hasConfirmedTwoFactor())) {
                    $admin->forceFill([
                        'password_changed_at' => $admin->password_changed_at ?? now(),
                        'two_factor_secret' => $requires2fa
                            ? app(TwoFactorAuthenticationProvider::class)->generateSecretKey()
                            : $admin->two_factor_secret,
                        'two_factor_confirmed_at' => $requires2fa ? now()->subDay() : $admin->two_factor_confirmed_at,
                        'two_factor_recovery_codes' => $requires2fa ? [RecoveryCode::generate()] : $admin->two_factor_recovery_codes,
                    ])->save();
                }

                $role = $roles->get($account['role']);
                if ($role !== null) {
                    $admin->roles()->syncWithoutDetaching([$role->getKey()]);
                }
            }
        });
    }
}
