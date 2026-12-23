<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMethod;
use App\Enums\EnquiryNoteType;
use App\Enums\LeadStatus;
use App\Enums\Priority;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryDetailController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function show(Request $request, Enquiry $enquiry): Response
    {
        $enquiry->load([
            'service:id,name',
            'services:id,name,slug',
            'industry:id,name',
            'portfolioProject:id,title,slug',
            'filmCampaign:id,title,slug',
            'assignedAdmin:id,name',
            'filmDetails',
            'notes.admin:id,name',
            'communications.admin:id,name',
            'followUps.assignedAdmin:id,name',
            'statusHistory.changedByAdmin:id,name',
            'assignmentHistory.assignedAdmin:id,name',
            'assignmentHistory.assignedByAdmin:id,name',
            'proposals.mediaAsset',
            'conversion.client:id,name,slug,is_public',
            'conversion.filmCampaign:id,title,slug,publication_status',
            'mediaAssignments.mediaAsset.media',
            'emailNotifications.recipientAdmin:id,name',
        ]);

        return Inertia::render('admin/enquiries/show', [
            'enquiry' => [
                'id' => $enquiry->id,
                'enquiry_reference' => $enquiry->enquiry_reference,
                'enquiry_type' => $enquiry->enquiry_type->value,
                'full_name' => $enquiry->full_name,
                'email' => $enquiry->email ?? '',
                'phone' => $enquiry->phone,
                'company_name' => $enquiry->company_name,
                'designation' => $enquiry->designation,
                'website_url' => $enquiry->website_url,
                'city' => $enquiry->city,
                'subject' => $enquiry->subject,
                'project_name' => $enquiry->project_name,
                'collaboration_type' => $enquiry->collaboration_type,
                'message' => $enquiry->message,
                'budget_min' => $enquiry->budget_min,
                'budget_max' => $enquiry->budget_max,
                'budget_range_key' => $enquiry->budget_range_key,
                'currency' => $enquiry->currency,
                'preferred_contact_method' => $enquiry->preferred_contact_method?->value,
                'expected_start_date' => $enquiry->expected_start_date?->toDateString(),
                'project_timeline' => $enquiry->project_timeline,
                'project_objectives' => $enquiry->project_objectives ?? [],
                'status' => $enquiry->status->value,
                'priority' => $enquiry->priority->value,
                'service_name' => $enquiry->service?->name,
                'selected_services' => $enquiry->services->map(fn ($s): array => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'is_primary' => (bool) ($s->pivot->is_primary ?? false),
                ])->values()->all(),
                'industry_name' => $enquiry->industry?->name,
                'portfolio_project' => $enquiry->portfolioProject ? [
                    'id' => $enquiry->portfolioProject->id,
                    'title' => $enquiry->portfolioProject->title,
                    'slug' => $enquiry->portfolioProject->slug,
                ] : null,
                'film_campaign' => $enquiry->filmCampaign ? [
                    'id' => $enquiry->filmCampaign->id,
                    'title' => $enquiry->filmCampaign->title,
                    'slug' => $enquiry->filmCampaign->slug,
                ] : null,
                'assigned_admin_id' => $enquiry->assigned_admin_id,
                'assigned_admin_name' => $enquiry->assignedAdmin?->name,
                'source_channel' => $enquiry->source_channel,
                'source_page' => $enquiry->source_page,
                'utm_source' => $enquiry->utm_source,
                'utm_medium' => $enquiry->utm_medium,
                'utm_campaign' => $enquiry->utm_campaign,
                'initial_context' => $enquiry->initial_context,
                'privacy_consent_at' => $enquiry->privacy_consent_at?->toIso8601String(),
                'consent_version' => $enquiry->consent_version,
                'created_at' => $enquiry->created_at?->toIso8601String(),
                'film_details' => $enquiry->filmDetails ? [
                    'film_title' => $enquiry->filmDetails->film_title,
                    'production_house' => $enquiry->filmDetails->production_house,
                    'language' => $enquiry->filmDetails->language,
                    'genre' => $enquiry->filmDetails->genre,
                    'film_status' => $enquiry->filmDetails->film_status,
                    'release_type' => $enquiry->filmDetails->release_type,
                    'release_date' => $enquiry->filmDetails->release_date?->toDateString(),
                    'promotional_start_date' => $enquiry->filmDetails->promotional_start_date?->toDateString(),
                    'target_audience' => $enquiry->filmDetails->target_audience,
                    'current_campaign_stage' => $enquiry->filmDetails->current_campaign_stage?->value,
                    'selected_stages' => $enquiry->filmDetails->selected_stages ?? [],
                    'selected_requirements' => $enquiry->filmDetails->selected_requirements ?? [],
                    'promotional_requirements' => $enquiry->filmDetails->promotional_requirements,
                ] : null,
                'notes' => $enquiry->notes->sortByDesc('created_at')->values()->map(fn ($n): array => [
                    'id' => $n->id,
                    'note' => $n->note,
                    'note_type' => $n->note_type->value,
                    'author_name' => $n->admin->name ?? 'System',
                    'created_at' => $n->created_at?->toIso8601String(),
                ])->all(),
                'communications' => $enquiry->communications->sortByDesc('occurred_at')->values()->map(fn ($c): array => [
                    'id' => $c->id,
                    'channel' => $c->channel->value,
                    'direction' => $c->direction->value,
                    'summary' => $c->summary,
                    'author_name' => $c->admin->name ?? 'System',
                    'occurred_at' => $c->occurred_at->toIso8601String(),
                ])->all(),
                'follow_ups' => $enquiry->followUps->sortBy('due_at')->values()->map(fn ($f): array => [
                    'id' => $f->id,
                    'title' => $f->title,
                    'description' => $f->description,
                    'due_at' => $f->due_at->toIso8601String(),
                    'completed_at' => $f->completed_at?->toIso8601String(),
                    'status' => $f->status->value,
                    'assigned_admin_name' => $f->assignedAdmin?->name,
                ])->all(),
                'proposals' => $enquiry->proposals->map(fn ($p): array => [
                    'id' => $p->id,
                    'proposal_reference' => $p->proposal_reference,
                    'title' => $p->title,
                    'summary' => $p->summary,
                    'amount' => $p->amount,
                    'currency' => $p->currency,
                    'status' => $p->status->value,
                    'valid_until' => $p->valid_until?->toDateString(),
                    'media_asset_id' => $p->media_asset_id,
                    'attachment_filename' => $p->mediaAsset?->original_filename,
                ])->values()->all(),
                'conversion' => $enquiry->conversion ? [
                    'id' => $enquiry->conversion->id,
                    'converted_at' => $enquiry->conversion->converted_at->toIso8601String(),
                    'client' => $enquiry->conversion->client ? [
                        'id' => $enquiry->conversion->client->id,
                        'name' => $enquiry->conversion->client->name,
                        'is_public' => $enquiry->conversion->client->is_public,
                    ] : null,
                    'film_campaign' => $enquiry->conversion->filmCampaign ? [
                        'id' => $enquiry->conversion->filmCampaign->id,
                        'title' => $enquiry->conversion->filmCampaign->title,
                        'publication_status' => $enquiry->conversion->filmCampaign->publication_status->value,
                    ] : null,
                ] : null,
                'status_history' => $enquiry->statusHistory->sortByDesc('created_at')->values()->map(fn ($h): array => [
                    'id' => $h->id,
                    'previous_status' => $h->previous_status?->value,
                    'new_status' => $h->new_status->value,
                    'changed_by' => $h->changedByAdmin->name ?? 'System',
                    'remarks' => $h->remarks,
                    'created_at' => $h->created_at->toIso8601String(),
                ])->all(),
                'assignment_history' => $enquiry->assignmentHistory->sortByDesc('created_at')->values()->map(fn ($h): array => [
                    'id' => $h->id,
                    'assigned_admin' => $h->assignedAdmin->name ?? 'Unassigned',
                    'assigned_by' => $h->assignedByAdmin->name ?? 'System',
                    'reason' => $h->reason,
                    'created_at' => $h->created_at->toIso8601String(),
                ])->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($enquiry->mediaAssignments),
                'email_notifications' => $enquiry->emailNotifications->map(fn ($n): array => [
                    'id' => $n->id,
                    'notification_type' => $n->notification_type,
                    'status' => $n->status,
                    'recipient_label' => $n->recipientAdmin?->name
                        ? "{$n->recipientAdmin->name} (admin)"
                        : ($n->recipient_email !== '' ? 'Provided Email' : 'None'),
                    'attempts' => $n->attempts,
                    'queued_at' => $n->queued_at?->toIso8601String(),
                    'sent_at' => $n->sent_at?->toIso8601String(),
                    'failed_at' => $n->failed_at?->toIso8601String(),
                    'last_error' => $n->last_error,
                ])->values()->all(),
            ],
            'options' => [
                'statuses' => array_map(fn (LeadStatus $s): string => $s->value, LeadStatus::cases()),
                'priorities' => array_map(fn (Priority $p): string => $p->value, Priority::cases()),
                'noteTypes' => array_map(fn (EnquiryNoteType $t): string => $t->value, EnquiryNoteType::cases()),
                'channels' => array_map(fn (ContactMethod $m): string => $m->value, ContactMethod::cases()),
                'admins' => Admin::query()->active()->whereHas('roles.permissions', fn ($q) => $q->where('key', 'enquiries.view'))->orderBy('name')->get(['id', 'name']),
                'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }
}
