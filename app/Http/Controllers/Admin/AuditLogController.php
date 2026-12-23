<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController
{
    public function index(Request $request): Response
    {
        $event = trim((string) $request->query('event', ''));
        $module = trim((string) $request->query('module', ''));
        $actorId = $request->query('actor_id');
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $logs = ActivityLog::query()
            ->with('actor:id,name,email')
            ->when($event !== '' && AuditEvent::tryFrom($event) !== null, fn (Builder $q) => $q->where('event', $event))
            ->when($module !== '', fn (Builder $q) => $q->where('module', $module))
            ->when(is_numeric($actorId), fn (Builder $q) => $q->where('actor_id', (int) $actorId))
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'event' => $log->event->value,
                'module' => $log->module,
                'actor_name' => $log->actor->name ?? ($log->actor_type ?? 'System'),
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'created_at' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('admin/audit-logs/index', [
            'logs' => $logs,
            'filters' => [
                'event' => $event,
                'module' => $module,
                'actor_id' => is_numeric($actorId) ? (int) $actorId : null,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'events' => array_map(fn (AuditEvent $e): string => $e->value, AuditEvent::cases()),
            'modules' => ActivityLog::query()->distinct()->orderBy('module')->pluck('module')->values()->all(),
            'actors' => Admin::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
