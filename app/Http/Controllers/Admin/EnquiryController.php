<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\ContactMethod;
use App\Enums\EnquiryType;
use App\Enums\LeadStatus;
use App\Enums\Priority;
use App\Jobs\SendEnquiryAdminNotificationJob;
use App\Jobs\SendEnquiryCustomerAcknowledgementJob;
use App\Models\Admin;
use App\Models\Enquiry;
use App\Models\EnquiryNotification;
use App\Models\Industry;
use App\Models\Service;
use App\Services\Crm\EnquiryDomainService;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryController
{
    public function __construct(
        private readonly EnquiryDomainService $crm,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $priority = trim((string) $request->query('priority', ''));
        $type = trim((string) $request->query('enquiry_type', ''));
        $assignedTo = $request->query('assigned_admin_id');

        $enquiries = Enquiry::query()
            ->with(['service:id,name', 'industry:id,name', 'assignedAdmin:id,name'])
            ->withCount(['notes', 'followUps', 'proposals'])
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('enquiry_reference', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            }))
            ->when($status !== '' && LeadStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($priority !== '' && Priority::tryFrom($priority) !== null, fn (Builder $q) => $q->where('priority', $priority))
            ->when($type !== '' && EnquiryType::tryFrom($type) !== null, fn (Builder $q) => $q->where('enquiry_type', $type))
            ->when(is_numeric($assignedTo), fn (Builder $q) => $q->where('assigned_admin_id', (int) $assignedTo))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Enquiry $e): array => [
                'id' => $e->id,
                'enquiry_reference' => $e->enquiry_reference,
                'enquiry_type' => $e->enquiry_type->value,
                'full_name' => $e->full_name,
                'email' => $e->email ?? '',
                'phone' => $e->phone,
                'company_name' => $e->company_name,
                'subject' => $e->subject,
                'service_name' => $e->service?->name,
                'industry_name' => $e->industry?->name,
                'status' => $e->status->value,
                'priority' => $e->priority->value,
                'assigned_admin_id' => $e->assigned_admin_id,
                'assigned_admin_name' => $e->assignedAdmin?->name,
                'notes_count' => (int) ($e->getAttribute('notes_count') ?? 0),
                'follow_ups_count' => (int) ($e->getAttribute('follow_ups_count') ?? 0),
                'proposals_count' => (int) ($e->getAttribute('proposals_count') ?? 0),
                'created_at' => $e->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/enquiries/index', [
            'enquiries' => $enquiries,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'priority' => $priority,
                'enquiry_type' => $type,
                'assigned_admin_id' => is_numeric($assignedTo) ? (int) $assignedTo : null,
            ],
            'options' => [
                'statuses' => array_map(fn (LeadStatus $s): string => $s->value, LeadStatus::cases()),
                'priorities' => array_map(fn (Priority $p): string => $p->value, Priority::cases()),
                'types' => array_map(fn (EnquiryType $t): string => $t->value, EnquiryType::cases()),
                'services' => Service::query()->orderBy('sort_order')->get(['id', 'name']),
                'industries' => Industry::query()->orderBy('sort_order')->get(['id', 'name']),
                'admins' => Admin::query()->active()->whereHas('roles.permissions', fn ($q) => $q->where('key', 'enquiries.view'))->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'enquiry_type' => ['required', Rule::enum(EnquiryType::class)],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->whereNull('deleted_at')],
            'industry_id' => ['nullable', 'integer', Rule::exists('industries', 'id')->whereNull('deleted_at')],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'min:0', 'gte:budget_min'],
            'currency' => ['nullable', 'string', 'size:3'],
            'preferred_contact_method' => ['nullable', Rule::enum(ContactMethod::class)],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'assigned_admin_id' => ['nullable', 'integer', 'exists:admins,id'],
        ]);

        if (! empty($data['website_url']) && ! SafeDestination::external((string) $data['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Website URL must use HTTPS.']);
        }

        $enquiry = $this->crm->createManual($data, $admin);

        return to_route('admin.enquiries.show', $enquiry)->with('admin_status', "Enquiry {$enquiry->enquiry_reference} created.");
    }

    public function updateStatus(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'status' => ['required', Rule::enum(LeadStatus::class)],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = LeadStatus::from((string) $data['status']);
        if ($target === LeadStatus::Archived) {
            abort_unless($admin->hasPermission('enquiries.archive'), 403);
        }

        $this->crm->transitionStatus($enquiry, $target, $admin, $data['remarks'] ?? null);

        return back()->with('admin_status', "Lead status updated to {$target->value}.");
    }

    public function updatePriority(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate(['priority' => ['required', Rule::enum(Priority::class)]]);
        $enquiry->update(['priority' => $data['priority'], 'last_activity_at' => now()]);

        Audit::recordModel(AuditEvent::RecordUpdated, 'enquiries', $admin, $enquiry, "Updated priority to {$data['priority']}");

        return back()->with('admin_status', 'Lead priority updated.');
    }

    public function assign(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('enquiries.assign'), 403);

        $data = $request->validate([
            'assigned_admin_id' => ['nullable', 'integer', 'exists:admins,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->crm->assign(
            $enquiry,
            isset($data['assigned_admin_id']) ? (int) $data['assigned_admin_id'] : null,
            $admin,
            $data['reason'] ?? null,
        );

        return back()->with('admin_status', 'Lead assignment updated.');
    }

    public function export(Request $request): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('enquiries.export'), 403);

        $csv = $this->crm->exportCsv([
            'status' => $request->query('status'),
            'priority' => $request->query('priority'),
            'enquiry_type' => $request->query('enquiry_type'),
        ], $admin);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vvm-enquiries-'.now()->utc()->format('Ymd-His').'.csv"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function retryNotification(Request $request, Enquiry $enquiry, EnquiryNotification $notification): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('enquiries.update'), 403);
        abort_unless($notification->enquiry_id === $enquiry->id, 404);

        if (in_array($notification->status, [EnquiryNotification::STATUS_SENT, EnquiryNotification::STATUS_SKIPPED], true)) {
            return back()->with('admin_error', 'Only pending, queued, or failed email notifications can be retried.');
        }

        $notification->forceFill([
            'status' => EnquiryNotification::STATUS_QUEUED,
            'queued_at' => now(),
            'failed_at' => null,
            'last_error' => null,
        ])->save();

        if ($notification->notification_type === EnquiryNotification::TYPE_CUSTOMER_ACKNOWLEDGEMENT) {
            SendEnquiryCustomerAcknowledgementJob::dispatch($notification->id);
        } else {
            SendEnquiryAdminNotificationJob::dispatch($notification->id);
        }

        Audit::recordModel(
            AuditEvent::RecordUpdated,
            'enquiries',
            $admin,
            $enquiry,
            "Retried {$notification->notification_type} email notification #{$notification->id}"
        );

        return back()->with('admin_status', 'Email notification requeued for delivery.');
    }
}
