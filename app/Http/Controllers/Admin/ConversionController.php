<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\EnquiryConversion;
use App\Services\Crm\EnquiryDomainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ConversionController
{
    public function __construct(
        private readonly EnquiryDomainService $crm,
    ) {}

    public function index(Request $request): Response
    {
        $conversions = EnquiryConversion::query()
            ->with(['enquiry:id,enquiry_reference,status', 'client:id,name,is_public', 'filmCampaign:id,title,publication_status', 'convertedByAdmin:id,name'])
            ->latest('converted_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (EnquiryConversion $c): array => [
                'id' => $c->id,
                'enquiry_id' => $c->enquiry_id,
                'enquiry_reference' => $c->enquiry?->enquiry_reference,
                'client_id' => $c->client_id,
                'client_name' => $c->client?->name,
                'client_is_public' => $c->client->is_public ?? false,
                'film_campaign_id' => $c->film_campaign_id,
                'film_campaign_title' => $c->filmCampaign?->title,
                'film_campaign_publication_status' => $c->filmCampaign?->publication_status?->value,
                'converted_by' => $c->convertedByAdmin->name ?? 'System',
                'converted_at' => $c->converted_at->toIso8601String(),
            ]);

        $convertible = Enquiry::query()
            ->doesntHave('conversion')
            ->whereIn('status', [LeadStatus::Qualified->value, LeadStatus::ProposalSent->value, LeadStatus::Negotiation->value, LeadStatus::Won->value])
            ->latest('created_at')
            ->limit(30)
            ->get()
            ->map(fn (Enquiry $e): array => [
                'id' => $e->id,
                'enquiry_reference' => $e->enquiry_reference,
                'full_name' => $e->full_name,
                'company_name' => $e->company_name,
                'enquiry_type' => $e->enquiry_type->value,
                'status' => $e->status->value,
            ])
            ->all();

        return Inertia::render('admin/conversions/index', [
            'conversions' => $conversions,
            'convertible' => $convertible,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('enquiries.convert'), 403);

        $data = $request->validate([
            'existing_client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'client_name' => ['nullable', 'string', 'max:255'],
            'create_film_campaign' => ['sometimes', 'boolean'],
            'film_title' => ['nullable', 'string', 'max:255'],
            'campaign_title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $conversion = $this->crm->convert($enquiry, $data, $admin);

        return to_route('admin.enquiries.show', $enquiry)->with(
            'admin_status',
            'Enquiry converted cleanly. Created records remain private and draft until explicitly approved.'
            .($conversion->filmCampaign ? " Draft campaign '{$conversion->filmCampaign->title}' created." : '')
        );
    }
}
