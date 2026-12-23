<?php

namespace App\Console\Commands;

use App\Enums\FollowUpStatus;
use App\Enums\NotificationCategory;
use App\Models\EnquiryFollowUp;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'crm:send-follow-up-reminders {--window-hours=24 : Hours ahead to send reminders}';

    protected $description = 'Dispatch deduplicated administration notifications for due and overdue CRM follow-ups';

    public function handle(AdminNotificationService $notifications): int
    {
        $windowHours = max(1, min(168, (int) $this->option('window-hours')));
        $cutoff = now()->addHours($windowHours);

        $followUps = EnquiryFollowUp::query()
            ->with(['assignedAdmin', 'enquiry:id,enquiry_reference'])
            ->where('status', FollowUpStatus::Pending)
            ->where('due_at', '<=', $cutoff)
            ->orderBy('due_at')
            ->limit(200)
            ->get();

        $sent = 0;
        $dateStamp = now()->utc()->format('Y-m-d');

        foreach ($followUps as $followUp) {
            $recipient = $followUp->assignedAdmin;
            if ($recipient === null || ! $recipient->isEligible() || ! $recipient->hasPermission('enquiries.view')) {
                continue;
            }

            $isOverdue = $followUp->due_at->isPast();
            $ref = $followUp->enquiry->enquiry_reference ?? "#{$followUp->enquiry_id}";
            $title = ($isOverdue ? 'Overdue follow-up: ' : 'Upcoming follow-up: ').$followUp->title;
            $summary = "Enquiry {$ref} — due ".$followUp->due_at->setTimezone(config()->string('site.presentation_timezone', 'Asia/Kolkata'))->format('d M Y, H:i').' IST.';

            $sent += $notifications->notify(
                $recipient,
                NotificationCategory::FollowUp,
                $isOverdue ? 'followup.overdue' : 'followup.upcoming',
                $title,
                $summary,
                "/admin/enquiries/{$followUp->enquiry_id}",
                $followUp,
                "followup-{$followUp->id}-{$dateStamp}"
            );
        }

        $this->info("Dispatched {$sent} follow-up reminder notification(s).");

        return self::SUCCESS;
    }
}
