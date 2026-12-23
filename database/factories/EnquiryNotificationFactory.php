<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\EnquiryNotification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<EnquiryNotification> */
class EnquiryNotificationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'enquiry_id' => Enquiry::factory(),
            'notification_type' => EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT,
            'recipient_email' => 'contact-'.Str::lower(Str::random(6)).'@example.test',
            'status' => EnquiryNotification::STATUS_QUEUED,
            'dedupe_key' => 'enq-notif-'.Str::lower(Str::random(12)),
            'attempts' => 0,
            'queued_at' => now(),
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (): array => [
            'status' => EnquiryNotification::STATUS_SENT,
            'attempts' => 1,
            'sent_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => EnquiryNotification::STATUS_FAILED,
            'attempts' => 3,
            'failed_at' => now(),
            'last_error' => 'Simulated SMTP transport failure.',
        ]);
    }
}
