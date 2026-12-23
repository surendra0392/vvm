<?php

namespace App\Jobs;

use App\Mail\EnquiryCustomerAcknowledgementMail;
use App\Models\Enquiry;
use App\Models\EnquiryNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendEnquiryCustomerAcknowledgementJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $enquiryNotificationId,
    ) {}

    public function handle(): void
    {
        /** @var EnquiryNotification|null $record */
        $record = EnquiryNotification::query()
            ->with('enquiry')
            ->find($this->enquiryNotificationId);

        if ($record === null
            || $record->notification_type !== EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT
            || in_array($record->status, [EnquiryNotification::STATUS_SENT, EnquiryNotification::STATUS_SKIPPED], true)
            || ! $record->enquiry instanceof Enquiry
            || trim($record->recipient_email) === '') {
            return;
        }

        $record->forceFill([
            'attempts' => $record->attempts + 1,
        ])->save();

        Mail::to($record->recipient_email)
            ->send(new EnquiryCustomerAcknowledgementMail($record->enquiry));

        $record->forceFill([
            'status' => EnquiryNotification::STATUS_SENT,
            'sent_at' => now(),
            'failed_at' => null,
            'last_error' => null,
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        $record = EnquiryNotification::query()->find($this->enquiryNotificationId);
        if ($record === null) {
            return;
        }

        $message = $exception !== null ? Str::limit($exception->getMessage(), 500) : 'Email dispatch failed.';

        $record->forceFill([
            'status' => EnquiryNotification::STATUS_FAILED,
            'failed_at' => now(),
            'last_error' => $message,
        ])->save();

        Log::warning('Enquiry customer acknowledgement delivery failed', [
            'enquiry_notification_id' => $record->id,
            'enquiry_id' => $record->enquiry_id,
        ]);
    }
}
