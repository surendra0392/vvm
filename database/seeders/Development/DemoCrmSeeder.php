<?php

namespace Database\Seeders\Development;

use App\Enums\CommunicationDirection;
use App\Enums\ContactMethod;
use App\Enums\EnquiryNoteType;
use App\Enums\EnquiryType;
use App\Enums\FollowUpStatus;
use App\Enums\LeadStatus;
use App\Enums\Priority;
use App\Enums\ProposalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Enquiry;
use App\Models\EnquiryAssignmentHistory;
use App\Models\EnquiryCommunication;
use App\Models\EnquiryConversion;
use App\Models\EnquiryFollowUp;
use App\Models\EnquiryNote;
use App\Models\EnquiryProposal;
use App\Models\EnquiryStatusHistory;
use App\Models\FilmCampaign;
use App\Models\FilmEnquiryDetail;
use App\Models\Industry;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Database\DemoSeedingGuard;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds 120 realistic synthetic CRM enquiries across all types, pipeline statuses,
 * priorities, 30 FilmEnquiryDetail records, 240 notes, 90 follow-ups, chronological
 * status histories, assignments, communications, proposals, and client conversions.
 */
class DemoCrmSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoSeedingGuard::class)->assertSafeToSeed();

        DB::transaction(function (): void {
            $leadManagers = Admin::query()
                ->whereIn('email', ['demo.leads.01@vvm-demo.example.test', 'demo.leads.02@vvm-demo.example.test', 'demo.superadmin.01@vvm-demo.example.test'])
                ->orderBy('id')
                ->get()
                ->values();
            if ($leadManagers->isEmpty()) {
                $leadManagers = Admin::query()->limit(2)->get()->values();
            }

            $services = Service::query()->orderBy('sort_order')->get()->values();
            $industries = Industry::query()->orderBy('sort_order')->get()->values();
            $projects = PortfolioProject::query()->where('slug', 'like', 'demo-project-%')->orderBy('id')->get()->values();
            $campaigns = FilmCampaign::query()->where('slug', 'like', 'demo-film-campaign-%')->orderBy('id')->get()->values();
            $clients = Client::query()->where('slug', 'like', 'demo-client-%')->orderBy('id')->get()->values();

            // Exact 120 distribution: 25 General, 50 Service, 30 FilmPromotion, 15 Partnership
            $typePool = array_merge(
                array_fill(0, 25, EnquiryType::General),
                array_fill(0, 50, EnquiryType::Service),
                array_fill(0, 30, EnquiryType::FilmPromotion),
                array_fill(0, 15, EnquiryType::BusinessPartnership),
            );

            // Exact 120 status distribution
            $statusPool = array_merge(
                array_fill(0, 25, LeadStatus::New),
                array_fill(0, 20, LeadStatus::Contacted),
                array_fill(0, 20, LeadStatus::Qualified),
                array_fill(0, 15, LeadStatus::ProposalSent),
                array_fill(0, 10, LeadStatus::Negotiation),
                array_fill(0, 12, LeadStatus::Won),
                array_fill(0, 8, LeadStatus::Lost),
                array_fill(0, 5, LeadStatus::Spam),
                array_fill(0, 5, LeadStatus::Archived),
            );

            $priorities = [Priority::Low, Priority::Normal, Priority::High, Priority::Urgent];
            $budgets = ['under_1l', '1l_to_3l', '3l_to_10l', 'above_10l', 'undecided', null];
            $timelines = ['immediate', 'within_1_month', '1_to_3_months', '3_to_6_months', 'flexible', null];
            $sources = ['/contact', '/', '/services/digital-marketing', '/industries/real-estate', '/film-promotions', '/portfolio', '/about'];

            for ($i = 1; $i <= 120; $i++) {
                $num = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
                $ref = "DEMO-2026-{$num}";
                if (Enquiry::withTrashed()->where('enquiry_reference', $ref)->exists()) {
                    continue;
                }

                $type = $typePool[$i - 1];
                $status = $statusPool[$i - 1];
                $priority = $priorities[($i - 1) % count($priorities)];
                $assignee = $i % 5 === 0 ? null : ($leadManagers->isNotEmpty() ? $leadManagers->get($i % $leadManagers->count()) : null);
                $service = $services->isNotEmpty() ? $services->get(($i - 1) % $services->count()) : null;
                $industry = $i % 7 === 0 || $industries->isEmpty() ? null : $industries->get(($i - 1) % $industries->count());

                $createdAt = now()->subDays(90 - (int) floor($i * 0.7));

                $enquiry = Enquiry::create([
                    'enquiry_reference' => $ref,
                    'enquiry_type' => $type,
                    'full_name' => "Demo Contact {$num}",
                    'email' => "demo.contact.{$num}@vvm-demo.example.test",
                    'phone' => '+91-00000-'.str_pad((string) (10000 + $i), 5, '0', STR_PAD_LEFT),
                    'company_name' => "Demo Organization {$num}",
                    'designation' => ['Brand Head', 'Marketing Manager', 'Producer', 'Partner'][($i - 1) % 4],
                    'website_url' => "https://demo-enquiry-{$num}.example.test",
                    'service_id' => $type === EnquiryType::Service ? $service?->getKey() : null,
                    'industry_id' => $industry?->getKey(),
                    'portfolio_project_id' => ($i % 6 === 0 && $projects->isNotEmpty()) ? $projects->get($i % $projects->count())?->getKey() : null,
                    'film_campaign_id' => ($type === EnquiryType::FilmPromotion && $i % 3 === 0 && $campaigns->isNotEmpty()) ? $campaigns->get($i % $campaigns->count())?->getKey() : null,
                    'subject' => "Demo {$type->value} Enquiry #{$num}",
                    'project_name' => $type === EnquiryType::FilmPromotion ? "Demo Feature Project {$num}" : "Demo Brand Initiative {$num}",
                    'collaboration_type' => $type === EnquiryType::BusinessPartnership ? 'Agency / Creator Co-Production' : null,
                    'message' => "Synthetic CRM demonstration enquiry {$num} preserving realistic validation & pipeline states.",
                    'budget_range_key' => $budgets[($i - 1) % count($budgets)],
                    'currency' => 'INR',
                    'preferred_contact_method' => ContactMethod::Email,
                    'city' => ['Mumbai', 'Bengaluru', 'Hyderabad', 'Chennai', 'Delhi'][($i - 1) % 5],
                    'project_timeline' => $timelines[($i - 1) % count($timelines)],
                    'status' => $status,
                    'priority' => $priority,
                    'assigned_admin_id' => $assignee?->getKey(),
                    'source_page' => $sources[($i - 1) % count($sources)],
                    'source_channel' => $i % 2 === 0 ? 'organic_navigation' : 'contextual_cta',
                    'utm_source' => $i % 4 === 0 ? 'demo_referral' : null,
                    'utm_medium' => $i % 4 === 0 ? 'fixture' : null,
                    'privacy_consent_at' => $createdAt,
                    'consent_version' => 'demo-2026-v1',
                    'contacted_at' => in_array($status, [LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::ProposalSent, LeadStatus::Negotiation, LeadStatus::Won, LeadStatus::Lost], true) ? $createdAt->addHours(4) : null,
                    'qualified_at' => in_array($status, [LeadStatus::Qualified, LeadStatus::ProposalSent, LeadStatus::Negotiation, LeadStatus::Won], true) ? $createdAt->addDays(2) : null,
                    'closed_at' => in_array($status, [LeadStatus::Won, LeadStatus::Lost, LeadStatus::Spam, LeadStatus::Archived], true) ? $createdAt->addDays(10) : null,
                    'last_activity_at' => $createdAt->addDays(3),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt->addDays(3),
                ]);

                if ($type === EnquiryType::Service && $services->isNotEmpty()) {
                    $svc2 = $services->get($i % $services->count());
                    $enquiryServices = [$service->getKey() => ['is_primary' => true, 'sort_order' => 1]];
                    if ($svc2 !== null && $svc2->getKey() !== $service->getKey()) {
                        $enquiryServices[$svc2->getKey()] = ['is_primary' => false, 'sort_order' => 2];
                    }
                    $enquiry->services()->syncWithoutDetaching($enquiryServices);
                }

                // 30 FilmEnquiryDetail rows strictly matched to FilmPromotion enquiries
                if ($type === EnquiryType::FilmPromotion) {
                    $filmIdx = ($i - 75);
                    $stageChoices = [
                        ['pre_release'],
                        ['theatrical_release'],
                        ['post_release'],
                        ['pre_release', 'theatrical_release', 'post_release'],
                    ];
                    $selectedStages = $stageChoices[($filmIdx - 1) % count($stageChoices)];

                    FilmEnquiryDetail::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'film_title' => "Demo Film Brief {$num}",
                        'production_house' => "Demo Productions {$num}",
                        'language' => ['Hindi', 'Telugu', 'Tamil', 'Marathi'][($filmIdx - 1) % 4],
                        'genre' => ['Drama', 'Action', 'Thriller', 'Comedy'][($filmIdx - 1) % 4],
                        'film_status' => ['in_production', 'post_production', 'ready_for_release'][($filmIdx - 1) % 3],
                        'release_type' => $filmIdx % 3 === 0 ? 'ott_and_theatrical' : 'theatrical',
                        'release_date' => $filmIdx % 5 === 0 ? null : now()->addDays(45 + $filmIdx)->toDateString(),
                        'promotional_start_date' => now()->addDays(15)->toDateString(),
                        'target_audience' => 'Synthetic audience persona brief for theatrical visibility testing.',
                        'current_campaign_stage' => $selectedStages[0],
                        'selected_stages' => $selectedStages,
                        'selected_requirements' => ['trailer_launch', 'influencer_coordination', 'press_publicity'],
                        'promotional_requirements' => 'Synthetic requirements block validating FilmEnquiryDetail storage.',
                    ]);
                }

                // Chronological status histories
                $chain = match ($status) {
                    LeadStatus::New => [LeadStatus::New],
                    LeadStatus::Contacted => [LeadStatus::New, LeadStatus::Contacted],
                    LeadStatus::Qualified => [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Qualified],
                    LeadStatus::ProposalSent => [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::ProposalSent],
                    LeadStatus::Negotiation => [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::ProposalSent, LeadStatus::Negotiation],
                    LeadStatus::Won => [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Qualified, LeadStatus::ProposalSent, LeadStatus::Negotiation, LeadStatus::Won],
                    LeadStatus::Lost => [LeadStatus::New, LeadStatus::Contacted, LeadStatus::Lost],
                    LeadStatus::Spam => [LeadStatus::New, LeadStatus::Spam],
                    LeadStatus::Archived => [LeadStatus::New, LeadStatus::Archived],
                };

                $actorId = $assignee?->getKey() ?? $leadManagers->first()?->getKey();
                $prev = null;
                foreach ($chain as $stepIdx => $stepStatus) {
                    EnquiryStatusHistory::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'previous_status' => $prev,
                        'new_status' => $stepStatus,
                        'changed_by_admin_id' => $stepIdx === 0 ? null : $actorId,
                        'remarks' => $stepIdx === 0 ? 'Public fixture captured' : "Demo progression to {$stepStatus->value}",
                        'created_at' => $createdAt->addHours($stepIdx * 6),
                    ]);
                    $prev = $stepStatus;
                }

                if ($assignee !== null) {
                    EnquiryAssignmentHistory::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'previous_admin_id' => null,
                        'assigned_admin_id' => $assignee->getKey(),
                        'assigned_by_admin_id' => $actorId,
                        'reason' => 'Initial synthetic lead routing assignment',
                        'created_at' => $createdAt->addHours(2),
                    ]);
                }

                // 240 notes (2 per enquiry = 240)
                if ($actorId !== null) {
                    EnquiryNote::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'admin_id' => $actorId,
                        'note' => "Demo qualification review note for {$ref}.",
                        'note_type' => EnquiryNoteType::Internal,
                    ]);
                    EnquiryNote::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'admin_id' => $actorId,
                        'note' => "Demo requirements alignment follow-up note for {$ref}.",
                        'note_type' => EnquiryNoteType::Sales,
                    ]);
                }

                // 90 follow-ups across first 90 non-closed/mixed enquiries
                if ($i <= 90 && $actorId !== null) {
                    $fStatus = match (true) {
                        $i <= 20 => FollowUpStatus::Pending, // includes due today & overdue
                        $i <= 55 => FollowUpStatus::Pending, // upcoming
                        $i <= 80 => FollowUpStatus::Completed,
                        default => FollowUpStatus::Cancelled,
                    };
                    $dueAt = match (true) {
                        $i <= 10 => now()->subDays(2), // overdue
                        $i <= 20 => now()->addHours(2), // due today
                        default => now()->addDays(($i % 14) + 1), // upcoming
                    };

                    EnquiryFollowUp::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'assigned_admin_id' => $actorId,
                        'created_by_admin_id' => $actorId,
                        'title' => "Demo follow-up check-in #{$i}",
                        'description' => 'Synthetic scheduled CRM follow-up record.',
                        'due_at' => $dueAt,
                        'completed_at' => $fStatus === FollowUpStatus::Completed ? now()->subHour() : null,
                        'status' => $fStatus,
                    ]);
                }

                if ($i <= 25 && $actorId !== null) {
                    EnquiryCommunication::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'admin_id' => $actorId,
                        'channel' => 'email',
                        'direction' => CommunicationDirection::Outbound,
                        'summary' => "Simulated outreach summary logged locally for {$ref} (no external delivery).",
                        'occurred_at' => $createdAt->addHours(5),
                    ]);
                }

                if (in_array($status, [LeadStatus::ProposalSent, LeadStatus::Negotiation, LeadStatus::Won], true) && $actorId !== null) {
                    EnquiryProposal::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'proposal_reference' => "DEMO-PROP-{$num}",
                        'title' => "Synthetic Scope Proposal {$num}",
                        'summary' => 'Synthetic proposal fixture validating proposal persistence.',
                        'amount' => (string) (100000 + ($i * 2500)),
                        'currency' => 'INR',
                        'status' => $status === LeadStatus::Won ? ProposalStatus::Accepted : ProposalStatus::Sent,
                        'sent_at' => $createdAt->addDays(4),
                        'valid_until' => $createdAt->addDays(34)->toDateString(),
                        'decided_at' => $status === LeadStatus::Won ? $createdAt->addDays(9) : null,
                        'created_by_admin_id' => $actorId,
                    ]);
                }

                if ($status === LeadStatus::Won && $clients->isNotEmpty() && $actorId !== null) {
                    EnquiryConversion::create([
                        'enquiry_id' => $enquiry->getKey(),
                        'client_id' => $clients->get($i % $clients->count())?->getKey(),
                        'film_campaign_id' => ($type === EnquiryType::FilmPromotion && $campaigns->isNotEmpty()) ? $campaigns->get($i % $campaigns->count())?->getKey() : null,
                        'converted_by_admin_id' => $actorId,
                        'notes' => "Synthetic client conversion milestone {$num}.",
                        'converted_at' => $createdAt->addDays(10),
                    ]);
                }
            }
        });
    }
}
