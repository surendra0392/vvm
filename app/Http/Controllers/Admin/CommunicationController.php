<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\CommunicationDirection;
use App\Enums\ContactMethod;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryCommunication;
use App\Support\Admin\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommunicationController
{
    public function index(Enquiry $enquiry): Response
    {
        $enquiry->load('communications.admin:id,name');

        return Inertia::render('admin/enquiries/communications', [
            'enquiry' => [
                'id' => $enquiry->id,
                'enquiry_reference' => $enquiry->enquiry_reference,
                'full_name' => $enquiry->full_name,
            ],
            'communications' => $enquiry->communications->sortByDesc('occurred_at')->values()->map(fn (EnquiryCommunication $c): array => [
                'id' => $c->id,
                'channel' => $c->channel->value,
                'direction' => $c->direction->value,
                'summary' => $c->summary,
                'author_name' => $c->admin->name ?? 'System',
                'occurred_at' => $c->occurred_at->toIso8601String(),
            ])->all(),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'channel' => ['required', Rule::enum(ContactMethod::class)],
            'direction' => ['required', Rule::enum(CommunicationDirection::class)],
            'summary' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['nullable', 'string'],
        ]);

        $occurredAt = ! empty($data['occurred_at'])
            ? CarbonImmutable::parse((string) $data['occurred_at'], config()->string('site.presentation_timezone', 'Asia/Kolkata'))->utc()
            : now();

        $enquiry->communications()->create([
            'admin_id' => $admin->id,
            'channel' => $data['channel'],
            'direction' => $data['direction'],
            'summary' => trim((string) $data['summary']),
            'occurred_at' => $occurredAt,
        ]);

        $enquiry->update([
            'last_activity_at' => now(),
            'contacted_at' => $enquiry->contacted_at ?? now(),
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'enquiries', $admin, $enquiry, "Recorded {$data['direction']} {$data['channel']} communication");

        return back()->with('admin_status', 'Communication logged.');
    }
}
