<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\AdminSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AdminSession> */
class AdminSessionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'admin_id' => Admin::factory(),
            'session_digest' => hash('sha256', Str::random(40)),
            'authenticated_at' => now()->subMinutes(10),
            'last_seen_at' => now()->subMinute(),
            'revoked_at' => null,
            'device' => 'Chrome Windows QA',
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['revoked_at' => now()]);
    }
}
