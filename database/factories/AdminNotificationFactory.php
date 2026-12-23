<?php

namespace Database\Factories;

use App\Enums\NotificationCategory;
use App\Models\Admin;
use App\Models\AdminNotification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AdminNotification> */
class AdminNotificationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'admin_id' => Admin::factory(),
            'category' => NotificationCategory::Review,
            'event_key' => 'review.notice',
            'title' => 'Editorial system notice',
            'summary' => 'Automated notification fixture.',
            'action_url' => '/admin/dashboard',
            'dedupe_key' => 'notif-'.Str::lower(Str::random(12)),
            'read_at' => null,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (): array => ['read_at' => now()]);
    }
}
