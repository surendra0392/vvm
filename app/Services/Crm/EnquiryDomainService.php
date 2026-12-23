<?php

namespace App\Services\Crm;

use App\Enums\AuditEvent;
use App\Enums\CampaignStage;
use App\Enums\CampaignStatus;
use App\Enums\LeadStatus;
use App\Enums\NotificationCategory;
use App\Enums\Priority;
use App\Enums\PublicationStatus;
use App\Enums\RecordStatus;
use App\Enums\WorkStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\EnquiryConversion;
use App\Models\FilmCampaign;
use App\Services\Notifications\AdminNotificationService;
use App\Support\Admin\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EnquiryDomainService
{
    public function __construct(
        private readonly PublicEnquirySubmissionService $submission,
        private readonly AdminNotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function createManual(array $data, Admin $actor): Enquiry
    {
        return DB::transaction(function () use ($data, $actor): Enquiry {
            $enquiry = Enquiry::create([
                'enquiry_reference' => $this->submission->generateUniqueReference(),
                'enquiry_type' => $data['enquiry_type'] ?? 'general',
                'full_name' => trim((string) $data['full_name']),
                'email' => Str::lower(trim((string) $data['email'])),
                'phone' => $data['phone'] ?? null,
                'company_name' => $data['company_name'] ?? null,
                'designation' => $data['designation'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'industry_id' => $data['industry_id'] ?? null,
                'subject' => $data['subject'] ?? null,
                'message' => trim((string) $data['message']),
                'budget_min' => $data['budget_min'] ?? null,
                'budget_max' => $data['budget_max'] ?? null,
                'currency' => strtoupper((string) ($data['currency'] ?? 'INR')),
                'preferred_contact_method' => $data['preferred_contact_method'] ?? null,
                'expected_start_date' => $data['expected_start_date'] ?? null,
                'project_timeline' => $data['project_timeline'] ?? null,
                'status' => LeadStatus::New,
                'priority' => $data['priority'] ?? Priority::Normal->value,
                'assigned_admin_id' => $data['assigned_admin_id'] ?? null,
                'source_channel' => $data['source_channel'] ?? 'manual',
                'last_activity_at' => now(),
            ]);

            $enquiry->statusHistory()->create([
                'previous_status' => null,
                'new_status' => LeadStatus::New,
                'changed_by_admin_id' => $actor->getKey(),
                'remarks' => 'Manually entered by administrator',
            ]);

            if ($enquiry->assigned_admin_id !== null) {
                $enquiry->assignmentHistory()->create([
                    'previous_admin_id' => null,
                    'assigned_admin_id' => $enquiry->assigned_admin_id,
                    'assigned_by_admin_id' => $actor->getKey(),
                    'reason' => 'Initial assignment on creation',
                ]);
            }

            Audit::recordModel(
                AuditEvent::RecordCreated,
                'enquiries',
                $actor,
                $enquiry,
                "Manually created enquiry {$enquiry->enquiry_reference}",
                null,
                ['status' => LeadStatus::New->value, 'assigned_admin_id' => $enquiry->assigned_admin_id]
            );

            return $enquiry;
        }, 3);
    }

    public function transitionStatus(Enquiry $enquiry, LeadStatus $newStatus, Admin $actor, ?string $remarks = null): Enquiry
    {
        return DB::transaction(function () use ($enquiry, $newStatus, $actor, $remarks): Enquiry {
            /** @var Enquiry $locked */
            $locked = Enquiry::query()->whereKey($enquiry->getKey())->lockForUpdate()->firstOrFail();
            $previous = $locked->status;

            if ($previous === $newStatus && ($remarks === null || trim($remarks) === '')) {
                return $locked;
            }

            $updates = [
                'status' => $newStatus,
                'last_activity_at' => now(),
            ];

            if ($newStatus === LeadStatus::Contacted && $locked->contacted_at === null) {
                $updates['contacted_at'] = now();
            }
            if ($newStatus === LeadStatus::Qualified && $locked->qualified_at === null) {
                $updates['qualified_at'] = now();
            }
            if (in_array($newStatus, [LeadStatus::Won, LeadStatus::Lost, LeadStatus::Spam, LeadStatus::Archived], true)) {
                $updates['closed_at'] = now();
            }

            $locked->update($updates);

            $locked->statusHistory()->create([
                'previous_status' => $previous,
                'new_status' => $newStatus,
                'changed_by_admin_id' => $actor->getKey(),
                'remarks' => $remarks,
            ]);

            Audit::recordModel(
                AuditEvent::LeadStatusChanged,
                'enquiries',
                $actor,
                $locked,
                "Status changed from {$previous->value} to {$newStatus->value}",
                ['status' => $previous->value],
                ['status' => $newStatus->value]
            );

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    public function assign(Enquiry $enquiry, ?int $assignedAdminId, Admin $actor, ?string $reason = null): Enquiry
    {
        if ($assignedAdminId !== null) {
            $assignee = Admin::query()->active()->find($assignedAdminId);
            if ($assignee === null || ! $assignee->hasPermission('enquiries.view')) {
                throw ValidationException::withMessages(['assigned_admin_id' => 'Assignee must be an active administrator authorized for enquiries.']);
            }
        }

        return DB::transaction(function () use ($enquiry, $assignedAdminId, $actor, $reason): Enquiry {
            /** @var Enquiry $locked */
            $locked = Enquiry::query()->whereKey($enquiry->getKey())->lockForUpdate()->firstOrFail();
            $previousAdminId = $locked->assigned_admin_id;

            $locked->update([
                'assigned_admin_id' => $assignedAdminId,
                'last_activity_at' => now(),
            ]);

            $locked->assignmentHistory()->create([
                'previous_admin_id' => $previousAdminId,
                'assigned_admin_id' => $assignedAdminId,
                'assigned_by_admin_id' => $actor->getKey(),
                'reason' => $reason,
            ]);

            Audit::recordModel(
                AuditEvent::EnquiryAssigned,
                'enquiries',
                $actor,
                $locked,
                "Updated lead assignment for {$locked->enquiry_reference}",
                ['previous_admin_id' => $previousAdminId],
                ['assigned_admin_id' => $assignedAdminId]
            );

            if ($assignedAdminId !== null && $assignedAdminId !== $actor->getKey()) {
                DB::afterCommit(function () use ($locked, $assignedAdminId, $actor): void {
                    $assignee = Admin::query()->find($assignedAdminId);
                    if ($assignee !== null) {
                        $this->notifications->notify(
                            $assignee,
                            NotificationCategory::LeadAssignment,
                            'enquiry.assigned',
                            "Lead assigned: {$locked->enquiry_reference}",
                            "{$actor->name} assigned enquiry {$locked->enquiry_reference} to you.",
                            "/admin/enquiries/{$locked->id}",
                            $locked,
                            "enq-assign-{$locked->id}-{$assignedAdminId}"
                        );
                    }
                });
            }

            return $locked->fresh() ?? $locked;
        }, 3);
    }

    /**
     * Idempotent conversion of a won/qualified enquiry into a private Client and optional draft FilmCampaign.
     * Never automatically publishes either record.
     *
     * @param  array<string, mixed>  $options
     */
    public function convert(Enquiry $enquiry, array $options, Admin $actor): EnquiryConversion
    {
        abort_unless($actor->hasPermission('enquiries.convert'), 403);

        return DB::transaction(function () use ($enquiry, $options, $actor): EnquiryConversion {
            /** @var Enquiry $locked */
            $locked = Enquiry::query()->whereKey($enquiry->getKey())->lockForUpdate()->firstOrFail();

            $existing = EnquiryConversion::query()->where('enquiry_id', $locked->id)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing->load(['client', 'filmCampaign']);
            }

            // Ensure lead is marked Won if not already.
            if ($locked->status !== LeadStatus::Won) {
                $previousStatus = $locked->status;
                $locked->update([
                    'status' => LeadStatus::Won,
                    'closed_at' => $locked->closed_at ?? now(),
                    'last_activity_at' => now(),
                ]);
                $locked->statusHistory()->create([
                    'previous_status' => $previousStatus,
                    'new_status' => LeadStatus::Won,
                    'changed_by_admin_id' => $actor->getKey(),
                    'remarks' => 'Marked won during lead conversion',
                ]);
            }

            // Link existing client or create new private-by-default client!
            $client = null;
            if (! empty($options['existing_client_id'])) {
                $client = Client::query()->findOrFail((int) $options['existing_client_id']);
            } else {
                $clientName = trim((string) ($options['client_name'] ?? $locked->company_name ?? $locked->full_name));
                $baseSlug = Str::slug($clientName) ?: 'client';
                $slug = $baseSlug;
                $suffix = 1;
                while (Client::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                $client = Client::create([
                    'name' => $clientName,
                    'slug' => $slug,
                    'industry_id' => $locked->industry_id,
                    'website_url' => $locked->website_url,
                    'is_featured' => false,
                    'is_public' => false,
                    'logo_publication_approved_at' => null,
                    'status' => RecordStatus::Active,
                ]);
            }

            $campaign = null;
            if (! empty($options['create_film_campaign'])) {
                $filmTitle = trim((string) ($options['film_title'] ?? $locked->filmDetails->film_title ?? $locked->subject ?? $client->name.' Film Campaign'));
                $campaignTitle = trim((string) ($options['campaign_title'] ?? $filmTitle.' Promotions'));
                $baseSlug = Str::slug($campaignTitle) ?: 'film-campaign';
                $slug = $baseSlug;
                $suffix = 1;
                while (FilmCampaign::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                $campaign = FilmCampaign::create([
                    'title' => $campaignTitle,
                    'slug' => $slug,
                    'film_title' => $filmTitle,
                    'production_house' => $locked->filmDetails->production_house ?? $locked->company_name,
                    'client_id' => $client->id,
                    'language' => $locked->filmDetails?->language,
                    'genre' => $locked->filmDetails?->genre,
                    'release_date' => $locked->filmDetails?->release_date,
                    'campaign_status' => CampaignStatus::Planned,
                    'publication_status' => PublicationStatus::Draft,
                    'published_at' => null,
                    'is_featured' => false,
                    'is_demo' => false,
                    'created_by_admin_id' => $actor->getKey(),
                    'updated_by_admin_id' => $actor->getKey(),
                ]);

                // Provision the three approved standard film campaign stages automatically.
                $standardStages = [
                    [CampaignStage::PreRelease, 'Pre-Release Marketing', 1],
                    [CampaignStage::TheatricalRelease, 'Theatrical Release Promotions', 2],
                    [CampaignStage::PostRelease, 'Post-Release Marketing', 3],
                ];
                foreach ($standardStages as [$stageType, $stageTitle, $order]) {
                    $campaign->stages()->create([
                        'stage_type' => $stageType,
                        'title' => $stageTitle,
                        'status' => WorkStatus::Planned,
                        'sort_order' => $order,
                    ]);
                }

                if ($locked->service_id !== null) {
                    $campaign->services()->syncWithoutDetaching([$locked->service_id => ['sort_order' => 1]]);
                }
            }

            $conversion = EnquiryConversion::create([
                'enquiry_id' => $locked->id,
                'client_id' => $client->id,
                'film_campaign_id' => $campaign?->id,
                'converted_by_admin_id' => $actor->getKey(),
                'notes' => isset($options['notes']) ? (string) $options['notes'] : null,
                'converted_at' => now(),
            ]);

            Audit::recordModel(
                AuditEvent::EnquiryConverted,
                'enquiries',
                $actor,
                $locked,
                "Converted enquiry {$locked->enquiry_reference} to private client #{$client->id}",
                null,
                ['client_id' => $client->id, 'film_campaign_id' => $campaign?->id]
            );

            return $conversion->load(['client', 'filmCampaign']);
        }, 3);
    }

    /** @param array<string, mixed> $filters */
    public function exportCsv(array $filters, Admin $actor): string
    {
        abort_unless($actor->hasPermission('enquiries.export'), 403);

        $query = Enquiry::query()
            ->with(['service:id,name', 'industry:id,name', 'assignedAdmin:id,name'])
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', (string) $filters['status']))
            ->when(! empty($filters['priority']), fn (Builder $q) => $q->where('priority', (string) $filters['priority']))
            ->when(! empty($filters['enquiry_type']), fn (Builder $q) => $q->where('enquiry_type', (string) $filters['enquiry_type']))
            ->orderByDesc('created_at')
            ->limit(5000);

        $rows = $query->get();

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Could not open temporary CSV stream.');
        }

        fputcsv($stream, [
            'Reference', 'Type', 'Status', 'Priority', 'Full Name', 'Email', 'Phone',
            'Company', 'Service', 'Industry', 'Budget Min', 'Budget Max', 'Currency',
            'Assigned To', 'Created At (UTC)',
        ]);

        foreach ($rows as $row) {
            fputcsv($stream, array_map($this->neutralizeCsvCell(...), [
                $row->enquiry_reference,
                $row->enquiry_type->value,
                $row->status->value,
                $row->priority->value,
                $row->full_name,
                (string) ($row->email ?? ''),
                (string) ($row->phone ?? ''),
                (string) ($row->company_name ?? ''),
                (string) ($row->service->name ?? ''),
                (string) ($row->industry->name ?? ''),
                (string) ($row->budget_min ?? ''),
                (string) ($row->budget_max ?? ''),
                $row->currency,
                (string) ($row->assignedAdmin->name ?? 'Unassigned'),
                $row->created_at?->utc()->toIso8601String() ?? '',
            ]));
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        Audit::recordModel(
            AuditEvent::EnquiryExported,
            'enquiries',
            $actor,
            null,
            'Exported enquiries CSV',
            null,
            ['count' => $rows->count()]
        );

        return $csv;
    }

    public function neutralizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value, " \t\r\n");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }
        if ($value !== '' && in_array($value[0], ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
