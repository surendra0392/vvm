<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScheduleStatus;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\PublicationSchedule;
use App\Services\Editorial\PublicationScheduleService;
use App\Services\Editorial\PublicationService;
use App\Support\ContentTargets;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicationScheduleController
{
    public function __construct(
        private readonly PublicationScheduleService $schedules,
        private readonly PublicationService $publication,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $adminId = $request->query('admin_id');

        $schedules = PublicationSchedule::query()
            ->with(['revision:id,version_number,snapshot', 'review:id,status', 'scheduledByAdmin:id,name', 'cancelledByAdmin:id,name'])
            ->when($status !== '' && ScheduleStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($type !== '' && in_array($type, ContentTargets::REVISIONABLE, true), fn (Builder $q) => $q->where('schedulable_type', $type))
            ->when(is_numeric($adminId), fn (Builder $q) => $q->where('scheduled_by_admin_id', (int) $adminId))
            ->orderByRaw("CASE status WHEN 'failed' THEN 0 WHEN 'pending' THEN 1 WHEN 'processing' THEN 2 WHEN 'published' THEN 3 ELSE 4 END")
            ->orderBy('scheduled_for')
            ->paginate(20)
            ->withQueryString()
            ->through(function (PublicationSchedule $schedule): array {
                $attrs = is_array($schedule->revision?->snapshot['attributes'] ?? null)
                    ? $schedule->revision->snapshot['attributes']
                    : [];

                return [
                    'id' => $schedule->id,
                    'schedulable_type' => $schedule->schedulable_type,
                    'schedulable_id' => $schedule->schedulable_id,
                    'content_title' => (string) ($attrs['title'] ?? $attrs['name'] ?? $attrs['question'] ?? $attrs['author_name'] ?? "#{$schedule->schedulable_id}"),
                    'content_revision_id' => $schedule->content_revision_id,
                    'version_number' => $schedule->revision?->version_number,
                    'review_status' => $schedule->review?->status?->value,
                    'scheduled_for' => $schedule->scheduled_for->utc()->toIso8601String(),
                    'timezone' => $schedule->timezone,
                    'status' => $schedule->status->value,
                    'attempts' => $schedule->attempts,
                    'executed_at' => $schedule->executed_at?->toIso8601String(),
                    'failed_at' => $schedule->failed_at?->toIso8601String(),
                    'failure_reason' => $schedule->failure_reason,
                    'cancelled_at' => $schedule->cancelled_at?->toIso8601String(),
                    'scheduled_by' => $schedule->scheduledByAdmin->name ?? 'System',
                    'preview_url' => $schedule->schedulable_type === 'page'
                        ? "/admin/pages/{$schedule->schedulable_id}/preview?revision={$schedule->content_revision_id}"
                        : "/admin/revisions/{$schedule->schedulable_type}/{$schedule->schedulable_id}",
                ];
            });

        $summary = [
            'upcoming' => PublicationSchedule::query()->where('status', ScheduleStatus::Pending)->count(),
            'failed' => PublicationSchedule::query()->where('status', ScheduleStatus::Failed)->count(),
            'published' => PublicationSchedule::query()->where('status', ScheduleStatus::Published)->count(),
            'cancelled' => PublicationSchedule::query()->where('status', ScheduleStatus::Cancelled)->count(),
        ];

        return Inertia::render('admin/publication-schedule/index', [
            'schedules' => $schedules,
            'summary' => $summary,
            'filters' => [
                'status' => $status,
                'type' => $type,
                'admin_id' => is_numeric($adminId) ? (int) $adminId : null,
            ],
            'types' => ContentTargets::REVISIONABLE,
            'admins' => Admin::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $entity = $this->resolveEntity($type, $id);
        $data = $request->validate([
            'content_revision_id' => ['required', 'integer', 'exists:content_revisions,id'],
            'scheduled_for' => ['required', 'string'],
            'timezone' => ['nullable', 'timezone'],
        ]);

        $timezone = (string) ($data['timezone'] ?? config()->string('site.presentation_timezone', 'Asia/Kolkata'));
        $scheduledUtc = CarbonImmutable::parse((string) $data['scheduled_for'], $timezone)->utc();
        $revision = ContentRevision::query()->findOrFail((int) $data['content_revision_id']);

        $this->schedules->schedule($entity, $revision, $scheduledUtc, $admin, $timezone);

        return back()->with('admin_status', "Scheduled revision v{$revision->version_number} for publication.");
    }

    public function update(Request $request, PublicationSchedule $schedule): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'scheduled_for' => ['required', 'string'],
            'timezone' => ['nullable', 'timezone'],
        ]);

        $timezone = (string) ($data['timezone'] ?? $schedule->timezone ?: 'Asia/Kolkata');
        $newUtc = CarbonImmutable::parse((string) $data['scheduled_for'], $timezone)->utc();

        $this->schedules->reschedule($schedule, $newUtc, $admin, $timezone);

        return back()->with('admin_status', 'Publication schedule updated.');
    }

    public function destroy(Request $request, PublicationSchedule $schedule): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->schedules->cancel($schedule, $admin);

        return back()->with('admin_status', 'Scheduled publication cancelled.');
    }

    public function publishNow(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $entity = $this->resolveEntity($type, $id);
        $data = $request->validate([
            'content_revision_id' => ['nullable', 'integer', 'exists:content_revisions,id'],
            'direct_publish' => ['sometimes', 'boolean'],
        ]);

        $revision = isset($data['content_revision_id'])
            ? ContentRevision::query()->findOrFail((int) $data['content_revision_id'])
            : null;

        $this->publication->publish($entity, $admin, $revision, (bool) ($data['direct_publish'] ?? false));

        return back()->with('admin_status', 'Content revision published live.');
    }

    public function unpublish(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->publication->unpublish($this->resolveEntity($type, $id), $admin);

        return back()->with('admin_status', 'Content unpublished to draft.');
    }

    public function archive(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->publication->archive($this->resolveEntity($type, $id), $admin);

        return back()->with('admin_status', 'Content archived.');
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $this->publication->restoreToDraft($this->resolveEntity($type, $id), $admin);

        return back()->with('admin_status', 'Content restored to draft.');
    }

    private function resolveEntity(string $type, int $id): Model
    {
        $class = ContentTargets::classFor($type, ContentTargets::REVISIONABLE);

        return $class::query()->findOrFail($id);
    }
}
