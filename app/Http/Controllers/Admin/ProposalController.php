<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\ProposalStatus;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryProposal;
use App\Models\MediaAsset;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProposalController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));

        $proposals = EnquiryProposal::query()
            ->with(['enquiry:id,enquiry_reference,status', 'mediaAsset:id,original_filename,visibility', 'createdByAdmin:id,name'])
            ->when($status !== '' && ProposalStatus::tryFrom($status) !== null, fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (EnquiryProposal $p): array => [
                'id' => $p->id,
                'enquiry_id' => $p->enquiry_id,
                'enquiry_reference' => $p->enquiry?->enquiry_reference,
                'proposal_reference' => $p->proposal_reference,
                'title' => $p->title,
                'summary' => $p->summary,
                'amount' => $p->amount,
                'currency' => $p->currency,
                'status' => $p->status->value,
                'valid_until' => $p->valid_until?->toDateString(),
                'sent_at' => $p->sent_at?->toIso8601String(),
                'media_asset_id' => $p->media_asset_id,
                'attachment_filename' => $p->mediaAsset?->original_filename,
                'created_by' => $p->createdByAdmin->name ?? 'System',
            ]);

        return Inertia::render('admin/proposals/index', [
            'proposals' => $proposals,
            'enquiries' => Enquiry::query()->latest('created_at')->limit(50)->get(['id', 'enquiry_reference']),
            'filters' => ['status' => $status],
            'statuses' => array_map(fn (ProposalStatus $s): string => $s->value, ProposalStatus::cases()),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('proposals.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['required', Rule::enum(ProposalStatus::class)],
            'valid_until' => ['nullable', 'date'],
            'media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
        ]);

        if (! empty($data['media_asset_id'])) {
            $asset = MediaAsset::query()->find((int) $data['media_asset_id']);
            if ($asset === null || $asset->visibility !== Visibility::Private) {
                throw ValidationException::withMessages(['media_asset_id' => 'Commercial proposals must attach private media files only.']);
            }
        }

        $status = ProposalStatus::from((string) $data['status']);
        $proposal = $enquiry->proposals()->create([
            'proposal_reference' => 'PROP-'.now()->utc()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'title' => trim((string) $data['title']),
            'summary' => $data['summary'] ?? null,
            'amount' => $data['amount'] ?? null,
            'currency' => strtoupper((string) ($data['currency'] ?? 'INR')),
            'status' => $status,
            'sent_at' => $status === ProposalStatus::Sent ? now() : null,
            'valid_until' => $data['valid_until'] ?? null,
            'media_asset_id' => $data['media_asset_id'] ?? null,
            'created_by_admin_id' => $admin->id,
        ]);

        $enquiry->update(['last_activity_at' => now()]);
        Audit::recordModel(AuditEvent::ProposalCreated, 'enquiries', $admin, $proposal, "Created proposal {$proposal->proposal_reference}", null, ['proposal_id' => $proposal->id, 'status' => $status->value]);

        return back()->with('admin_status', "Proposal {$proposal->proposal_reference} recorded.");
    }

    public function update(Request $request, Enquiry $enquiry, EnquiryProposal $proposal): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('proposals.manage'), 403);
        abort_unless($proposal->enquiry_id === $enquiry->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ProposalStatus::class)],
            'summary' => ['nullable', 'string', 'max:4000'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
        ]);

        $newStatus = ProposalStatus::from((string) $data['status']);
        $prevStatus = $proposal->status->value;

        $proposal->update([
            'status' => $newStatus,
            'summary' => array_key_exists('summary', $data) ? $data['summary'] : $proposal->summary,
            'amount' => array_key_exists('amount', $data) ? $data['amount'] : $proposal->amount,
            'valid_until' => array_key_exists('valid_until', $data) ? $data['valid_until'] : $proposal->valid_until,
            'sent_at' => ($newStatus === ProposalStatus::Sent && $proposal->sent_at === null) ? now() : $proposal->sent_at,
            'decided_at' => in_array($newStatus, [ProposalStatus::Accepted, ProposalStatus::Rejected], true) ? now() : $proposal->decided_at,
        ]);

        Audit::recordModel(AuditEvent::ProposalUpdated, 'enquiries', $admin, $proposal, "Updated proposal {$proposal->proposal_reference}", ['status' => $prevStatus], ['status' => $newStatus->value, 'proposal_id' => $proposal->id]);

        return back()->with('admin_status', 'Proposal updated.');
    }
}
