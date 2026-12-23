<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\RecoveryCode;

/** @extends Factory<Admin> */
class AdminFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Development Administrator',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'vvm-testing-only-Strong!123',
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => 'active']);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => 'suspended']);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => 'inactive']);
    }

    public function forRole(string $slug): static
    {
        return $this->afterCreating(fn (Admin $admin) => $admin->roles()->attach(Role::where('slug', $slug)->firstOrFail()));
    }

    public function pendingTwoFactor(): static
    {
        return $this->state(fn (): array => [
            'two_factor_secret' => app(TwoFactorAuthenticationProvider::class)->generateSecretKey(),
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
        ]);
    }

    public function confirmedTwoFactor(): static
    {
        return $this->pendingTwoFactor()->state(fn (): array => [
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => [RecoveryCode::generate()],
        ]);
    }

    public function withRevokedSession(): static
    {
        return $this->afterCreating(fn (Admin $admin) => $admin->adminSessions()->create([
            'session_digest' => hash('sha256', Str::random(40)),
            'authenticated_at' => now()->subHour(),
            'last_seen_at' => now()->subMinutes(30),
            'revoked_at' => now(),
            'device' => 'Revoked fixture',
        ]));
    }
}
