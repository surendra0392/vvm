<?php

namespace App\Services\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Admin;
use App\Models\AdminNotification;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class AdminNotificationService
{
    /**
     * @param  Admin|Collection<int, Admin>|iterable<Admin>  $recipients
     */
    public function notify(
        Admin|iterable $recipients,
        NotificationCategory $category,
        string $eventKey,
        string $title,
        ?string $summary = null,
        ?string $actionUrl = null,
        ?Model $subject = null,
        ?string $dedupeKey = null,
    ): int {
        $admins = $recipients instanceof Admin ? collect([$recipients]) : collect($recipients);
        $subjectType = $subject !== null ? ContentTargets::aliasFor($subject) : null;
        $subjectId = $subject !== null && is_numeric($subject->getKey()) ? (int) $subject->getKey() : null;
        $created = 0;

        foreach ($admins->unique('id') as $admin) {
            if (! $admin->isEligible()) {
                continue;
            }

            if ($dedupeKey !== null && AdminNotification::query()
                ->where('admin_id', $admin->getKey())
                ->where('dedupe_key', $dedupeKey)
                ->where('created_at', '>=', now()->subDay())
                ->exists()) {
                continue;
            }

            AdminNotification::create([
                'admin_id' => $admin->getKey(),
                'category' => $category,
                'event_key' => substr($eventKey, 0, 80),
                'title' => substr($title, 0, 180),
                'summary' => $summary !== null ? substr($summary, 0, 500) : null,
                'action_url' => $actionUrl,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'dedupe_key' => $dedupeKey !== null ? substr($dedupeKey, 0, 120) : null,
            ]);
            $created++;
        }

        return $created;
    }

    public function notifyByPermission(
        string $permission,
        NotificationCategory $category,
        string $eventKey,
        string $title,
        ?string $summary = null,
        ?string $actionUrl = null,
        ?Model $subject = null,
        ?string $dedupeKey = null,
        ?int $excludeAdminId = null,
    ): int {
        $admins = Admin::query()
            ->active()
            ->whereHas('roles.permissions', fn ($q) => $q->where('key', $permission))
            ->when($excludeAdminId !== null, fn ($q) => $q->whereKeyNot($excludeAdminId))
            ->get()
            ->filter(fn (Admin $admin): bool => $admin->securityEligible());

        return $this->notify($admins, $category, $eventKey, $title, $summary, $actionUrl, $subject, $dedupeKey);
    }

    public function unreadCount(Admin $admin): int
    {
        return AdminNotification::query()
            ->where('admin_id', $admin->getKey())
            ->whereNull('read_at')
            ->count();
    }
}
