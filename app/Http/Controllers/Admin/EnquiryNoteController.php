<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\EnquiryNoteType;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryNote;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryNoteController
{
    public function index(Enquiry $enquiry): Response
    {
        $enquiry->load('notes.admin:id,name');

        return Inertia::render('admin/enquiries/notes', [
            'enquiry' => [
                'id' => $enquiry->id,
                'enquiry_reference' => $enquiry->enquiry_reference,
                'full_name' => $enquiry->full_name,
            ],
            'notes' => $enquiry->notes->sortByDesc('created_at')->values()->map(fn (EnquiryNote $n): array => [
                'id' => $n->id,
                'note' => $n->note,
                'note_type' => $n->note_type->value,
                'author_name' => $n->admin->name ?? 'System',
                'created_at' => $n->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
            'note_type' => ['required', Rule::enum(EnquiryNoteType::class)],
        ]);

        $enquiry->notes()->create([
            'admin_id' => $admin->id,
            'note' => trim((string) $data['note']),
            'note_type' => $data['note_type'],
        ]);
        $enquiry->update(['last_activity_at' => now()]);

        Audit::recordModel(AuditEvent::RecordCreated, 'enquiries', $admin, $enquiry, "Added internal note to {$enquiry->enquiry_reference}");

        return back()->with('admin_status', 'Internal note recorded.');
    }

    public function destroy(Request $request, Enquiry $enquiry, EnquiryNote $note): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($note->enquiry_id === $enquiry->id, 404);

        $note->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'enquiries', $admin, $enquiry, "Removed internal note from {$enquiry->enquiry_reference}");

        return back()->with('admin_status', 'Note removed.');
    }
}
