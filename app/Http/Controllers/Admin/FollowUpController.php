<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\FollowUpStatus;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Support\Admin\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FollowUpController
{
    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $status = trim((string) $request->query('status', ''));
        $scope = trim((string) $request->query('scope', 'all'));

        $followUps = EnquiryFollowUp::query()
            ->with(['enquiry:id,enquiry_reference,status', 'assignedAdmin:id,name'])
            ->when($status !== '' && FollowUpStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($scope === 'mine', fn (Builder $q) => $q->where('assigned_admin_id', $admin->id))
            ->when($scope === 'overdue', fn (Builder $q) => $q->where('status', FollowUpStatus::Pending)->where('due_at', '<', now()))
            ->orderBy('due_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (EnquiryFollowUp $f): array => [
                'id' => $f->id,
                'enquiry_id' => $f->enquiry_id,
                'enquiry_reference' => $f->enquiry?->enquiry_reference,
                'title' => $f->title,
                'description' => $f->description,
                'due_at' => $f->due_at->toIso8601String(),
                'completed_at' => $f->completed_at?->toIso8601String(),
                'status' => $f->status->value,
                'is_overdue' => $f->status === FollowUpStatus::Pending && $f->due_at->isPast(),
                'assigned_admin_name' => $f->assignedAdmin?->name,
            ]);

        return Inertia::render('admin/follow-ups/index', [
            'followUps' => $followUps,
            'filters' => ['status' => $status, 'scope' => $scope],
            'enquiries' => Enquiry::query()->latest('created_at')->limit(50)->get(['id', 'enquiry_reference']),
            'admins' => Admin::query()->active()->whereHas('roles.permissions', fn ($q) => $q->where('key', 'enquiries.view'))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_at' => ['required', 'string'],
            'assigned_admin_id' => ['nullable', 'integer', 'exists:admins,id'],
        ]);

        $dueUtc = CarbonImmutable::parse((string) $data['due_at'], config()->string('site.presentation_timezone', 'Asia/Kolkata'))->utc();

        $followUp = $enquiry->followUps()->create([
            'assigned_admin_id' => $data['assigned_admin_id'] ?? $enquiry->assigned_admin_id ?? $admin->id,
            'created_by_admin_id' => $admin->id,
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'due_at' => $dueUtc,
            'status' => FollowUpStatus::Pending,
        ]);

        $enquiry->update(['last_activity_at' => now()]);
        Audit::recordModel(AuditEvent::RecordCreated, 'enquiries', $admin, $followUp, "Scheduled follow-up for {$enquiry->enquiry_reference}");

        return back()->with('admin_status', 'Follow-up scheduled.');
    }

    public function update(Request $request, Enquiry $enquiry, EnquiryFollowUp $followUp): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($followUp->enquiry_id === $enquiry->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::enum(FollowUpStatus::class)],
            'due_at' => ['nullable', 'string'],
        ]);

        $newStatus = FollowUpStatus::from((string) $data['status']);
        $updates = [
            'status' => $newStatus,
            'completed_at' => $newStatus === FollowUpStatus::Completed ? now() : null,
        ];

        if (! empty($data['due_at'])) {
            $updates['due_at'] = CarbonImmutable::parse((string) $data['due_at'], config()->string('site.presentation_timezone', 'Asia/Kolkata'))->utc();
        }

        $followUp->update($updates);
        Audit::recordModel(AuditEvent::RecordUpdated, 'enquiries', $admin, $followUp, "Updated follow-up status to {$newStatus->value}");

        return back()->with('admin_status', 'Follow-up updated.');
    }
}
