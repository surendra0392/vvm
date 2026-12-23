<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Models\Enquiry;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController
{
    /** @var list<string> */
    private const array PIPELINE_STAGES = [
        'new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost',
    ];

    public function index(): Response
    {
        $enquiries = Enquiry::query()
            ->with(['service:id,name', 'assignedAdmin:id,name'])
            ->whereIn('status', self::PIPELINE_STAGES)
            ->orderByDesc('last_activity_at')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(fn (Enquiry $e): array => [
                'id' => $e->id,
                'enquiry_reference' => $e->enquiry_reference,
                'full_name' => $e->full_name,
                'company_name' => $e->company_name,
                'enquiry_type' => $e->enquiry_type->value,
                'status' => $e->status->value,
                'priority' => $e->priority->value,
                'budget_max' => $e->budget_max,
                'currency' => $e->currency,
                'service_name' => $e->service?->name,
                'assigned_admin_name' => $e->assignedAdmin?->name,
            ])
            ->all();

        return Inertia::render('admin/pipeline/index', [
            'stages' => array_map(fn (string $s): array => [
                'key' => $s,
                'label' => LeadStatus::from($s)->name,
            ], self::PIPELINE_STAGES),
            'enquiries' => $enquiries,
        ]);
    }
}
