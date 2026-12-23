<?php

namespace App\Support\Admin;

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Support\ContentTargets;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;

final class Audit
{
    public static function record(AuditEvent $event, ?Admin $actor = null, ?Admin $subject = null): void
    {
        ActivityLog::create([
            'event' => $event,
            'module' => 'admin-auth',
            'actor_type' => $actor ? 'admin' : null,
            'actor_id' => $actor?->getKey(),
            'subject_type' => $subject ? 'admin' : null,
            'subject_id' => $subject?->getKey(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function recordModel(
        AuditEvent $event,
        string $module,
        ?Admin $actor = null,
        ?Model $subject = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        $subjectType = null;
        $subjectId = null;

        if ($subject !== null) {
            $subjectType = ContentTargets::aliasFor($subject);
            $key = $subject->getKey();
            $subjectId = is_int($key) ? $key : (is_numeric($key) ? (int) $key : null);
        }

        ActivityLog::create([
            'event' => $event,
            'module' => substr($module, 0, 80),
            'actor_type' => $actor ? 'admin' : null,
            'actor_id' => $actor?->getKey(),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description !== null ? substr($description, 0, 500) : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }

    public static function limited(AuditEvent $event, ?string $ip, ?Admin $actor = null): void
    {
        // A global ceiling also bounds storage when source addresses vary.
        if (RateLimiter::tooManyAttempts('admin-audit:'.$event->value, 60)) {
            return;
        }

        $source = 'admin-audit:'.$event->value.':'.hash('sha256', $ip ?? '');
        if (RateLimiter::tooManyAttempts($source, 3)) {
            return;
        }

        RateLimiter::hit('admin-audit:'.$event->value, 60);
        RateLimiter::hit($source, 60);
        self::record($event, $actor);
    }
}
