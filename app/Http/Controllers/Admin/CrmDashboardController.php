<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryType;
use App\Enums\FollowUpStatus;
use App\Enums\LeadStatus;
use App\Enums\ProposalStatus;
use App\Models\Enquiry;
use App\Models\EnquiryConversion;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryProposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CrmDashboardController
{
    public function index(Request $request): Response
    {
        $total = Enquiry::count();
        $won = Enquiry::where('status', LeadStatus::Won)->count();
        $newCount = Enquiry::where('status', LeadStatus::New)->count();
        $unassigned = Enquiry::whereNull('assigned_admin_id')->count();
        $filmCount = Enquiry::where('enquiry_type', EnquiryType::FilmPromotion)->count();
        $open = Enquiry::whereIn('status', [
            LeadStatus::New->value,
            LeadStatus::Contacted->value,
            LeadStatus::Qualified->value,
            LeadStatus::ProposalSent->value,
            LeadStatus::Negotiation->value,
        ])->count();

        $byStatus = [];
        foreach (LeadStatus::cases() as $status) {
            $byStatus[$status->value] = Enquiry::where('status', $status)->count();
        }

        $byType = [];
        foreach (EnquiryType::cases() as $type) {
            $byType[$type->value] = Enquiry::where('enquiry_type', $type)->count();
        }

        $byService = Enquiry::query()
            ->leftJoin('services', 'enquiries.service_id', '=', 'services.id')
            ->whereNull('enquiries.deleted_at')
            ->selectRaw("COALESCE(services.name, 'General / Unspecified') as label, COUNT(*) as total")
            ->groupBy('services.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($r): array => ['label' => (string) $r->getAttribute('label'), 'total' => (int) $r->getAttribute('total')])
            ->values()
            ->all();

        $bySource = Enquiry::query()
            ->select('source_channel', DB::raw('COUNT(*) as total'))
            ->groupBy('source_channel')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($r): array => [
                'label' => (string) ($r->getAttribute('source_channel') ?: 'website'),
                'total' => (int) $r->getAttribute('total'),
            ])
            ->values()
            ->all();

        $overdueFollowUps = EnquiryFollowUp::query()
            ->where('status', FollowUpStatus::Pending)
            ->where('due_at', '<', now())
            ->count();

        $activeProposals = EnquiryProposal::query()
            ->whereIn('status', [ProposalStatus::Draft->value, ProposalStatus::Sent->value, ProposalStatus::Revised->value])
            ->count();

        $conversionsCount = EnquiryConversion::count();

        $recent = Enquiry::query()
            ->with(['service:id,name', 'assignedAdmin:id,name'])
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn (Enquiry $e): array => [
                'id' => $e->id,
                'enquiry_reference' => $e->enquiry_reference,
                'full_name' => $e->full_name,
                'company_name' => $e->company_name,
                'enquiry_type' => $e->enquiry_type->value,
                'status' => $e->status->value,
                'priority' => $e->priority->value,
                'service_name' => $e->service?->name,
                'assigned_admin' => $e->assignedAdmin?->name,
                'created_at' => $e->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('admin/crm/dashboard', [
            'analytics' => [
                'total_enquiries' => $total,
                'new_enquiries' => $newCount,
                'unassigned_enquiries' => $unassigned,
                'film_enquiries' => $filmCount,
                'open_leads' => $open,
                'won_leads' => $won,
                'conversion_rate' => $total > 0 ? round(($won / $total) * 100, 1) : 0.0,
                'overdue_follow_ups' => $overdueFollowUps,
                'active_proposals' => $activeProposals,
                'conversions_count' => $conversionsCount,
                'by_status' => $byStatus,
                'by_type' => $byType,
                'by_service' => $byService,
                'by_source' => $bySource,
            ],
            'recentEnquiries' => $recent,
        ]);
    }
}
