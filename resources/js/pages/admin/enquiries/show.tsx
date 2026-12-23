import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssignmentView } from '@/types/admin';

type EnquiryDetail = {
    id: number;
    enquiry_reference: string;
    enquiry_type: string;
    full_name: string;
    email: string;
    phone: string | null;
    company_name: string | null;
    designation?: string | null;
    website_url?: string | null;
    city?: string | null;
    subject: string | null;
    project_name?: string | null;
    collaboration_type?: string | null;
    message: string;
    budget_min?: string | null;
    budget_max?: string | null;
    budget_range_key?: string | null;
    currency?: string;
    preferred_contact_method?: string | null;
    expected_start_date?: string | null;
    project_timeline?: string | null;
    project_objectives?: string[];
    status: string;
    priority: string;
    service_name: string | null;
    selected_services?: Array<{
        id: number;
        name: string;
        is_primary: boolean;
    }>;
    industry_name: string | null;
    portfolio_project?: { id: number; title: string; slug: string } | null;
    film_campaign?: { id: number; title: string; slug: string } | null;
    source_channel?: string | null;
    source_page?: string | null;
    utm_source?: string | null;
    utm_medium?: string | null;
    utm_campaign?: string | null;
    privacy_consent_at?: string | null;
    consent_version?: string | null;
    assigned_admin_id: number | null;
    assigned_admin_name: string | null;
    created_at: string | null;
    film_details?: {
        film_title: string | null;
        production_house: string | null;
        language: string | null;
        genre: string | null;
        film_status: string | null;
        release_type: string | null;
        release_date: string | null;
        promotional_start_date: string | null;
        target_audience: string | null;
        current_campaign_stage: string | null;
        selected_stages: string[];
        selected_requirements: string[];
        promotional_requirements: string | null;
    } | null;
    notes: Array<{
        id: number;
        note: string;
        note_type: string;
        author_name: string;
        created_at: string | null;
    }>;
    communications: Array<{
        id: number;
        channel: string;
        direction: string;
        summary: string;
        author_name: string;
        occurred_at: string;
    }>;
    follow_ups: Array<{
        id: number;
        title: string;
        due_at: string;
        status: string;
        assigned_admin_name: string | null;
    }>;
    proposals: Array<{
        id: number;
        proposal_reference: string;
        title: string;
        amount: string | null;
        currency: string;
        status: string;
        attachment_filename: string | null;
    }>;
    conversion: {
        id: number;
        converted_at: string;
        client: { id: number; name: string; is_public: boolean } | null;
        film_campaign: {
            id: number;
            title: string;
            publication_status: string;
        } | null;
    } | null;
    status_history: Array<{
        id: number;
        previous_status: string | null;
        new_status: string;
        changed_by: string;
        remarks: string | null;
        created_at: string;
    }>;
    assignment_history?: Array<{
        id: number;
        assigned_admin: string;
        assigned_by: string;
        reason: string | null;
        created_at: string;
    }>;
    email_notifications?: Array<{
        id: number;
        notification_type: string;
        status: string;
        recipient_label: string;
        attempts: number;
        queued_at: string | null;
        sent_at: string | null;
        failed_at: string | null;
        last_error: string | null;
    }>;
    media_assignments: MediaAssignmentView[];
};

export default function EnquiryShow({
    enquiry,
    options,
}: {
    enquiry: EnquiryDetail;
    options: {
        statuses: string[];
        priorities: string[];
        noteTypes: string[];
        channels: string[];
        admins: Array<{ id: number; name: string }>;
        clients: Array<{ id: number; name: string }>;
    };
}) {
    const canEdit = useAdminPermissions().has('enquiries.update');
    const [nextStatus, setNextStatus] = useState(enquiry.status);
    const [statusRemarks, setStatusRemarks] = useState('');
    const [assigneeId, setAssigneeId] = useState(
        enquiry.assigned_admin_id ? String(enquiry.assigned_admin_id) : '',
    );

    const noteForm = useForm({ note: '', note_type: 'general' });
    const commForm = useForm({
        channel: 'email',
        direction: 'outbound',
        summary: '',
    });
    const fuForm = useForm({
        title: '',
        due_at: '',
        assigned_admin_id: enquiry.assigned_admin_id
            ? String(enquiry.assigned_admin_id)
            : '',
    });
    const propForm = useForm({
        title: '',
        summary: '',
        amount: '',
        currency: 'INR',
        status: 'draft',
    });
    const convertForm = useForm({
        client_id: '',
        client_name: enquiry.company_name || enquiry.full_name,
        create_film_campaign: enquiry.enquiry_type === 'film_promotion',
        film_title: '',
    });

    return (
        <AdminShell
            title={`${enquiry.enquiry_reference} — ${enquiry.full_name}`}
            subtitle={`${enquiry.email}${enquiry.company_name ? ` • ${enquiry.company_name}` : ''} • ${enquiry.enquiry_type}`}
            breadcrumbs={[
                { label: 'Enquiries', href: '/admin/enquiries' },
                { label: enquiry.enquiry_reference },
            ]}
        >
            <div className="space-y-6">
                <section className="grid gap-4 rounded-xl border border-border bg-card p-5 lg:grid-cols-3">
                    <div className="space-y-2">
                        <p className="text-xs font-semibold text-muted-foreground uppercase">
                            Lead Stage Transition
                        </p>
                        <div className="flex gap-2">
                            <select
                                disabled={!canEdit}
                                value={nextStatus}
                                onChange={(e) => setNextStatus(e.target.value)}
                                className="h-9 flex-1 rounded-md border border-input bg-background px-2 text-xs"
                            >
                                {options.statuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                            {canEdit ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() =>
                                        router.patch(
                                            `/admin/enquiries/${enquiry.id}/status`,
                                            {
                                                status: nextStatus,
                                                remarks: statusRemarks,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Update
                                </Button>
                            ) : null}
                        </div>
                        <Input
                            placeholder="Status change remarks (optional)"
                            value={statusRemarks}
                            onChange={(e) => setStatusRemarks(e.target.value)}
                            className="h-8 bg-background text-xs"
                        />
                    </div>

                    <div className="space-y-2">
                        <p className="text-xs font-semibold text-muted-foreground uppercase">
                            Priority
                        </p>
                        <div className="flex items-center gap-2">
                            <StatusBadge value={enquiry.priority} />
                            {canEdit ? (
                                <select
                                    aria-label="Change priority"
                                    value={enquiry.priority}
                                    onChange={(e) =>
                                        router.patch(
                                            `/admin/enquiries/${enquiry.id}/priority`,
                                            { priority: e.target.value },
                                            { preserveScroll: true },
                                        )
                                    }
                                    className="h-9 flex-1 rounded-md border border-input bg-background px-2 text-xs"
                                >
                                    {options.priorities.map((p) => (
                                        <option key={p} value={p}>
                                            {p}
                                        </option>
                                    ))}
                                </select>
                            ) : null}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <p className="text-xs font-semibold text-muted-foreground uppercase">
                            Assigned Owner
                        </p>
                        <Can permission="enquiries.assign">
                            <div className="flex gap-2">
                                <select
                                    value={assigneeId}
                                    onChange={(e) =>
                                        setAssigneeId(e.target.value)
                                    }
                                    className="h-9 flex-1 rounded-md border border-input bg-background px-2 text-xs"
                                >
                                    <option value="">Unassigned</option>
                                    {options.admins.map((a) => (
                                        <option key={a.id} value={a.id}>
                                            {a.name}
                                        </option>
                                    ))}
                                </select>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="secondary"
                                    onClick={() =>
                                        router.patch(
                                            `/admin/enquiries/${enquiry.id}/assign`,
                                            {
                                                assigned_admin_id: assigneeId
                                                    ? Number(assigneeId)
                                                    : null,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Assign
                                </Button>
                            </div>
                        </Can>
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Enquiry Brief &amp; Lead Qualification
                        </h2>
                        <span className="text-xs text-muted-foreground">
                            {enquiry.source_channel ?? 'website'}
                            {enquiry.source_page
                                ? ` • ${enquiry.source_page}`
                                : ''}
                        </span>
                    </div>
                    {enquiry.subject ? (
                        <p className="text-sm font-medium text-obsidian">
                            {enquiry.subject}
                        </p>
                    ) : null}
                    <p className="whitespace-pre-wrap text-sm text-foreground">
                        {enquiry.message}
                    </p>

                    <div className="grid gap-3 border-t border-border pt-4 text-xs sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p className="font-semibold text-muted-foreground uppercase">
                                Contact Method
                            </p>
                            <p className="mt-0.5 text-obsidian">
                                {enquiry.phone || '—'}{' '}
                                {enquiry.preferred_contact_method
                                    ? `(prefers ${enquiry.preferred_contact_method})`
                                    : ''}
                            </p>
                        </div>
                        <div>
                            <p className="font-semibold text-muted-foreground uppercase">
                                Industry &amp; City
                            </p>
                            <p className="mt-0.5 text-obsidian">
                                {enquiry.industry_name || 'Unspecified'}
                                {enquiry.city ? ` • ${enquiry.city}` : ''}
                            </p>
                        </div>
                        <div>
                            <p className="font-semibold text-muted-foreground uppercase">
                                Indicative Budget
                            </p>
                            <p className="mt-0.5 text-obsidian">
                                {enquiry.budget_min || enquiry.budget_max
                                    ? `${enquiry.currency ?? 'INR'} ${enquiry.budget_min ?? 0}${enquiry.budget_max ? ` – ${enquiry.budget_max}` : '+'}`
                                    : enquiry.budget_range_key || 'Not decided'}
                            </p>
                        </div>
                        <div>
                            <p className="font-semibold text-muted-foreground uppercase">
                                Timeline / Privacy
                            </p>
                            <p className="mt-0.5 text-obsidian">
                                {enquiry.project_timeline ||
                                    enquiry.expected_start_date ||
                                    'Flexible'}{' '}
                                • Consent{' '}
                                {enquiry.consent_version ?? 'recorded'}
                            </p>
                        </div>
                    </div>

                    {enquiry.selected_services &&
                    enquiry.selected_services.length > 0 ? (
                        <div className="flex flex-wrap items-center gap-1.5 text-xs">
                            <span className="font-semibold text-muted-foreground">
                                Services:
                            </span>
                            {enquiry.selected_services.map((s) => (
                                <span
                                    key={s.id}
                                    className="rounded-md border border-border bg-background px-2 py-0.5 font-medium text-obsidian"
                                >
                                    {s.name}
                                    {s.is_primary ? ' (Primary)' : ''}
                                </span>
                            ))}
                        </div>
                    ) : null}

                    {enquiry.project_objectives &&
                    enquiry.project_objectives.length > 0 ? (
                        <p className="text-xs text-muted-foreground">
                            <span className="font-semibold text-obsidian">
                                Objectives:
                            </span>{' '}
                            {enquiry.project_objectives.join(', ')}
                        </p>
                    ) : null}

                    {enquiry.portfolio_project ? (
                        <p className="text-xs text-muted-foreground">
                            <span className="font-semibold text-obsidian">
                                Context Portfolio Project:
                            </span>{' '}
                            <Link
                                href={`/admin/portfolio/${enquiry.portfolio_project.id}`}
                                className="text-[#71511d] underline"
                            >
                                {enquiry.portfolio_project.title}
                            </Link>
                        </p>
                    ) : null}

                    {enquiry.utm_source ||
                    enquiry.utm_medium ||
                    enquiry.utm_campaign ? (
                        <p className="text-xs text-muted-foreground">
                            Attribution UTM: source={enquiry.utm_source ?? '—'}{' '}
                            • medium={enquiry.utm_medium ?? '—'} • campaign=
                            {enquiry.utm_campaign ?? '—'}
                        </p>
                    ) : null}
                </section>

                {enquiry.film_details ? (
                    <section className="space-y-3 rounded-xl border border-gold/50 bg-[#faf8f3] p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Film Promotion Specifications (Private CRM Lead)
                        </h2>
                        <div className="grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Film / Working Title
                                </p>
                                <p className="mt-0.5 font-medium text-obsidian">
                                    {enquiry.film_details.film_title ||
                                        'Undisclosed'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Production House
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {enquiry.film_details.production_house ||
                                        '—'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Language / Genre
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {[
                                        enquiry.film_details.language,
                                        enquiry.film_details.genre,
                                    ]
                                        .filter(Boolean)
                                        .join(' • ') || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Status / Release Type
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {[
                                        enquiry.film_details.film_status,
                                        enquiry.film_details.release_type,
                                    ]
                                        .filter(Boolean)
                                        .join(' • ') || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Release Date
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {enquiry.film_details.release_date ||
                                        'Undecided'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Promo Start Date
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {enquiry.film_details
                                        .promotional_start_date || '—'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Target Audience
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {enquiry.film_details.target_audience ||
                                        '—'}
                                </p>
                            </div>
                            <div>
                                <p className="font-semibold text-muted-foreground uppercase">
                                    Promotional Stages
                                </p>
                                <p className="mt-0.5 text-obsidian">
                                    {enquiry.film_details.selected_stages
                                        ?.length
                                        ? enquiry.film_details.selected_stages.join(
                                              ', ',
                                          )
                                        : enquiry.film_details
                                              .current_campaign_stage || '—'}
                                </p>
                            </div>
                        </div>
                        {enquiry.film_details.selected_requirements.length >
                        0 ? (
                            <div className="pt-1 text-xs">
                                <span className="font-semibold text-obsidian">
                                    Selected Deliverables:{' '}
                                </span>
                                <span className="text-muted-foreground">
                                    {enquiry.film_details.selected_requirements.join(
                                        ', ',
                                    )}
                                </span>
                            </div>
                        ) : null}
                    </section>
                ) : null}

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Internal Notes ({enquiry.notes.length})
                        </h2>
                        {canEdit ? (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    noteForm.post(
                                        `/admin/enquiries/${enquiry.id}/notes`,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => noteForm.reset(),
                                        },
                                    );
                                }}
                                className="space-y-2"
                            >
                                <textarea
                                    rows={2}
                                    required
                                    placeholder="Record internal CRM note..."
                                    value={noteForm.data.note}
                                    onChange={(e) =>
                                        noteForm.setData('note', e.target.value)
                                    }
                                    className="w-full rounded-md border border-input bg-background p-2.5 text-xs"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={noteForm.processing}
                                >
                                    Add Note
                                </Button>
                            </form>
                        ) : null}
                        <div className="space-y-2">
                            {enquiry.notes.map((n) => (
                                <div
                                    key={n.id}
                                    className="rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold text-obsidian">
                                            {n.author_name}
                                        </span>
                                        {canEdit ? (
                                            <ConfirmAction
                                                label="Delete"
                                                message="Remove this internal note?"
                                                onConfirm={() =>
                                                    router.delete(
                                                        `/admin/enquiries/${enquiry.id}/notes/${n.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        ) : null}
                                    </div>
                                    <p className="mt-1 text-foreground">
                                        {n.note}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Communication Log ({enquiry.communications.length})
                        </h2>
                        {canEdit ? (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    commForm.post(
                                        `/admin/enquiries/${enquiry.id}/communications`,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => commForm.reset(),
                                        },
                                    );
                                }}
                                className="space-y-2"
                            >
                                <div className="flex gap-2">
                                    <select
                                        value={commForm.data.channel}
                                        onChange={(e) =>
                                            commForm.setData(
                                                'channel',
                                                e.target.value,
                                            )
                                        }
                                        className="h-8 rounded border border-input bg-background px-2 text-xs"
                                    >
                                        {options.channels.map((c) => (
                                            <option key={c} value={c}>
                                                {c}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        value={commForm.data.direction}
                                        onChange={(e) =>
                                            commForm.setData(
                                                'direction',
                                                e.target.value,
                                            )
                                        }
                                        className="h-8 rounded border border-input bg-background px-2 text-xs"
                                    >
                                        <option value="outbound">
                                            Outbound
                                        </option>
                                        <option value="inbound">Inbound</option>
                                    </select>
                                </div>
                                <Input
                                    required
                                    placeholder="Summary of call, email, or meeting..."
                                    value={commForm.data.summary}
                                    onChange={(e) =>
                                        commForm.setData(
                                            'summary',
                                            e.target.value,
                                        )
                                    }
                                    className="bg-background text-xs"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={commForm.processing}
                                >
                                    Log Communication
                                </Button>
                            </form>
                        ) : null}
                        <div className="space-y-2">
                            {enquiry.communications.map((c) => (
                                <div
                                    key={c.id}
                                    className="rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <p className="font-semibold text-obsidian capitalize">
                                        {c.direction} {c.channel} •{' '}
                                        {c.author_name}
                                    </p>
                                    <p className="mt-1 text-foreground">
                                        {c.summary}
                                    </p>
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        <AdminDate value={c.occurred_at} />
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Follow-ups ({enquiry.follow_ups.length})
                        </h2>
                        {canEdit ? (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    fuForm.post(
                                        `/admin/enquiries/${enquiry.id}/follow-ups`,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => fuForm.reset(),
                                        },
                                    );
                                }}
                                className="grid gap-2 sm:grid-cols-2"
                            >
                                <Input
                                    required
                                    placeholder="Follow-up action title"
                                    value={fuForm.data.title}
                                    onChange={(e) =>
                                        fuForm.setData('title', e.target.value)
                                    }
                                    className="bg-background text-xs"
                                />
                                <Input
                                    type="datetime-local"
                                    required
                                    value={fuForm.data.due_at}
                                    onChange={(e) =>
                                        fuForm.setData('due_at', e.target.value)
                                    }
                                    className="bg-background text-xs"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={fuForm.processing}
                                    className="sm:col-span-2"
                                >
                                    Schedule Follow-up (IST)
                                </Button>
                            </form>
                        ) : null}
                        <div className="space-y-2">
                            {enquiry.follow_ups.map((f) => (
                                <div
                                    key={f.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {f.title}
                                        </p>
                                        <p className="text-muted-foreground">
                                            Due <AdminDate value={f.due_at} />
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge value={f.status} />
                                        {canEdit && f.status === 'pending' ? (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/enquiries/${enquiry.id}/follow-ups/${f.id}`,
                                                        { status: 'completed' },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Complete
                                            </Button>
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Proposals ({enquiry.proposals.length})
                        </h2>
                        <Can permission="proposals.manage">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    propForm.post(
                                        `/admin/enquiries/${enquiry.id}/proposals`,
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => propForm.reset(),
                                        },
                                    );
                                }}
                                className="grid gap-2 sm:grid-cols-2"
                            >
                                <Input
                                    required
                                    placeholder="Proposal title"
                                    value={propForm.data.title}
                                    onChange={(e) =>
                                        propForm.setData(
                                            'title',
                                            e.target.value,
                                        )
                                    }
                                    className="bg-background text-xs"
                                />
                                <Input
                                    type="number"
                                    placeholder="Amount (INR)"
                                    value={propForm.data.amount}
                                    onChange={(e) =>
                                        propForm.setData(
                                            'amount',
                                            e.target.value,
                                        )
                                    }
                                    className="bg-background text-xs"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={propForm.processing}
                                    className="sm:col-span-2"
                                >
                                    Create Proposal
                                </Button>
                            </form>
                        </Can>
                        <div className="space-y-2">
                            {enquiry.proposals.map((p) => (
                                <div
                                    key={p.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {p.proposal_reference} — {p.title}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {p.amount
                                                ? `${p.currency} ${p.amount}`
                                                : 'TBD'}
                                        </p>
                                    </div>
                                    <StatusBadge value={p.status} />
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Email Notification Outbox (
                        {enquiry.email_notifications?.length ?? 0})
                    </h2>
                    {!enquiry.email_notifications ||
                    enquiry.email_notifications.length === 0 ? (
                        <p className="text-xs text-muted-foreground">
                            No queued email notification entries for this lead.
                        </p>
                    ) : (
                        <div className="space-y-2">
                            {enquiry.email_notifications.map((n) => (
                                <div
                                    key={n.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {n.notification_type} •{' '}
                                            {n.recipient_label}
                                        </p>
                                        <p className="text-muted-foreground">
                                            Attempts: {n.attempts}
                                            {n.sent_at ? (
                                                <>
                                                    {' '}
                                                    • Sent{' '}
                                                    <AdminDate
                                                        value={n.sent_at}
                                                    />
                                                </>
                                            ) : null}
                                            {n.last_error
                                                ? ` • Error: ${n.last_error}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge value={n.status} />
                                        {canEdit &&
                                        (n.status === 'failed' ||
                                            n.status === 'pending' ||
                                            n.status === 'queued') ? (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.post(
                                                        `/admin/enquiries/${enquiry.id}/notifications/${n.id}/retry`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Retry
                                            </Button>
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="space-y-3 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Status History ({enquiry.status_history.length})
                        </h2>
                        <div className="space-y-2">
                            {enquiry.status_history.map((h) => (
                                <div
                                    key={h.id}
                                    className="rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <p className="font-semibold text-obsidian">
                                        {h.previous_status
                                            ? `${h.previous_status} → `
                                            : ''}
                                        {h.new_status} • {h.changed_by}
                                    </p>
                                    {h.remarks ? (
                                        <p className="mt-1 text-muted-foreground">
                                            {h.remarks}
                                        </p>
                                    ) : null}
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        <AdminDate value={h.created_at} />
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="space-y-3 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Assignment History (
                            {enquiry.assignment_history?.length ?? 0})
                        </h2>
                        <div className="space-y-2">
                            {(enquiry.assignment_history ?? []).map((a) => (
                                <div
                                    key={a.id}
                                    className="rounded-lg border border-border bg-background p-3 text-xs"
                                >
                                    <p className="font-semibold text-obsidian">
                                        {a.assigned_admin} • by {a.assigned_by}
                                    </p>
                                    {a.reason ? (
                                        <p className="mt-1 text-muted-foreground">
                                            {a.reason}
                                        </p>
                                    ) : null}
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        <AdminDate value={a.created_at} />
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                <section className="rounded-xl border border-border bg-card p-5">
                    <MediaAssignmentPicker
                        assignableType="enquiry"
                        assignableId={enquiry.id}
                        collectionKey="document"
                        label="Private CRM Briefs & Attachments (Strictly Private Assets Only)"
                        multiple
                        visibilityFilter="private"
                        assignments={enquiry.media_assignments}
                        readOnly={!canEdit}
                    />
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Client & Draft Film Campaign Conversion
                    </h2>
                    {enquiry.conversion ? (
                        <div className="rounded-lg border border-success/30 bg-success/5 p-4 text-sm">
                            <p className="font-semibold text-obsidian">
                                Converted on{' '}
                                <AdminDate
                                    value={enquiry.conversion.converted_at}
                                />
                            </p>
                            {enquiry.conversion.client ? (
                                <p className="mt-1 text-xs">
                                    Client:{' '}
                                    <Link
                                        href={`/admin/clients/${enquiry.conversion.client.id}`}
                                        className="font-medium text-[#71511d] underline"
                                    >
                                        {enquiry.conversion.client.name}
                                    </Link>{' '}
                                    (
                                    {enquiry.conversion.client.is_public
                                        ? 'Public'
                                        : 'Private default'}
                                    )
                                </p>
                            ) : null}
                            {enquiry.conversion.film_campaign ? (
                                <p className="mt-1 text-xs">
                                    Draft Film Campaign:{' '}
                                    <Link
                                        href={`/admin/film-campaigns/${enquiry.conversion.film_campaign.id}`}
                                        className="font-medium text-[#71511d] underline"
                                    >
                                        {enquiry.conversion.film_campaign.title}
                                    </Link>{' '}
                                    (
                                    {
                                        enquiry.conversion.film_campaign
                                            .publication_status
                                    }
                                    )
                                </p>
                            ) : null}
                        </div>
                    ) : (
                        <Can permission="enquiries.convert">
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    convertForm.post(
                                        `/admin/enquiries/${enquiry.id}/convert`,
                                        { preserveScroll: true },
                                    );
                                }}
                                className="space-y-3"
                            >
                                <p className="text-xs text-muted-foreground">
                                    Idempotently converts this lead into a
                                    private Client record (never auto-published)
                                    and optional draft Film Campaign with the 3
                                    standard stages.
                                </p>
                                <div className="grid gap-3 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label>Link Existing Client</Label>
                                        <select
                                            value={convertForm.data.client_id}
                                            onChange={(e) =>
                                                convertForm.setData(
                                                    'client_id',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                        >
                                            <option value="">
                                                Create new private client
                                            </option>
                                            {options.clients.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <Field
                                        label="New Client Name"
                                        value={convertForm.data.client_name}
                                        onChange={(e) =>
                                            convertForm.setData(
                                                'client_name',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <label className="inline-flex items-center gap-2 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={
                                            convertForm.data
                                                .create_film_campaign
                                        }
                                        onChange={(e) =>
                                            convertForm.setData(
                                                'create_film_campaign',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    Also provision a private draft Film Campaign
                                </label>
                                <div>
                                    <Button
                                        type="submit"
                                        disabled={convertForm.processing}
                                    >
                                        Convert to Private Client
                                    </Button>
                                </div>
                            </form>
                        </Can>
                    )}
                </section>
            </div>
        </AdminShell>
    );
}
