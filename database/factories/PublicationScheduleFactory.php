<?php

namespace Database\Factories;

use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Models\PublicationSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PublicationSchedule> */
class PublicationScheduleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'schedulable_type' => (new Page)->getMorphClass(),
            'schedulable_id' => Page::factory(),
            'content_revision_id' => ContentRevision::factory(),
            'scheduled_for' => now()->addHour(),
            'timezone' => 'Asia/Kolkata',
            'scheduled_by_admin_id' => Admin::factory(),
            'status' => ScheduleStatus::Pending,
            'attempts' => 0,
        ];
    }

    public function due(): static
    {
        return $this->state(fn (): array => [
            'scheduled_for' => now()->subMinute(),
            'status' => ScheduleStatus::Pending,
        ]);
    }
}
