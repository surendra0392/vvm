import { Link } from '@inertiajs/react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';

export default function CrmDashboard({
    analytics,
    recentEnquiries,
}: {
    analytics: {
        total_enquiries: number;
        new_enquiries?: number;
        unassigned_enquiries?: number;
        film_enquiries?: number;
        open_leads: number;
        won_leads: number;
        conversion_rate: number;
        overdue_follow_ups: number;
        active_proposals: number;
        conversions_count: number;
        by_status: Record<string, number>;
        by_type?: Record<string, number>;
        by_service?: Array<{ label: string; total: number }>;
        by_source?: Array<{ label: string; total: number }>;
    };
    recentEnquiries: Array<{
        id: number;
        enquiry_reference: string;
        full_name: string;
        company_name: string | null;
        enquiry_type: string;
        status: string;
        priority: string;
        service_name: string | null;
        assigned_admin: string | null;
        created_at: string | null;
    }>;
}) {
    return (
        <AdminShell
            title="CRM Overview & Lead Reports"
            subtitle="Live pipeline analytics, follow-up alerts, active commercial proposals, and client conversion performance."
            breadcrumbs={[{ label: 'CRM Overview' }]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/admin/pipeline">Kanban Pipeline</Link>
                    </Button>
                    <Button size="sm" asChild>
                        <Link href="/admin/enquiries">Enquiry Inbox</Link>
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {[
                        ['Total Enquiries', analytics.total_enquiries],
                        ['New Enquiries', analytics.new_enquiries ?? 0],
                        [
                            'Unassigned Leads',
                            analytics.unassigned_enquiries ?? 0,
                        ],
                        ['Film Enquiries', analytics.film_enquiries ?? 0],
                        ['Open Active Leads', analytics.open_leads],
                        [
                            'Won Leads',
                            `${analytics.won_leads} (${analytics.conversion_rate}%)`,
                        ],
                        ['Overdue Follow-ups', analytics.overdue_follow_ups],
                        ['Active Proposals', analytics.active_proposals],
                        ['Client Conversions', analytics.conversions_count],
                    ].map(([label, val]) => (
                        <div
                            key={String(label)}
                            className="rounded-xl border border-border bg-card p-5"
                        >
                            <p className="text-xs text-muted-foreground">
                                {label}
                            </p>
                            <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                                {val}
                            </p>
                        </div>
                    ))}
                </div>

                <section className="rounded-xl border border-border bg-card p-5">
                    <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                        Leads by Pipeline Stage
                    </h2>
                    <div className="grid gap-3 sm:grid-cols-3 lg:grid-cols-5">
                        {Object.entries(analytics.by_status).map(
                            ([stage, count]) => (
                                <div
                                    key={stage}
                                    className="flex items-center justify-between rounded-lg border border-border bg-background px-3 py-2.5 text-xs"
                                >
                                    <StatusBadge value={stage} />
                                    <span className="font-heading text-base font-bold text-obsidian">
                                        {count}
                                    </span>
                                </div>
                            ),
                        )}
                    </div>
                </section>

                {analytics.by_type || analytics.by_service ? (
                    <section className="grid gap-4 lg:grid-cols-2">
                        {analytics.by_type ? (
                            <div className="rounded-xl border border-border bg-card p-5">
                                <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                                    Enquiries by Type
                                </h2>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {Object.entries(analytics.by_type).map(
                                        ([typeKey, count]) => (
                                            <div
                                                key={typeKey}
                                                className="flex items-center justify-between rounded-lg border border-border bg-background px-3 py-2 text-xs"
                                            >
                                                <span className="font-medium text-obsidian capitalize">
                                                    {typeKey.replace('_', ' ')}
                                                </span>
                                                <span className="font-heading text-sm font-bold text-obsidian">
                                                    {count}
                                                </span>
                                            </div>
                                        ),
                                    )}
                                </div>
                            </div>
                        ) : null}

                        {analytics.by_service &&
                        analytics.by_service.length > 0 ? (
                            <div className="rounded-xl border border-border bg-card p-5">
                                <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                                    Enquiries by Service &amp; Source
                                </h2>
                                <div className="space-y-1.5 text-xs">
                                    {analytics.by_service.map((row) => (
                                        <div
                                            key={row.label}
                                            className="flex items-center justify-between rounded-md border border-border bg-background px-3 py-1.5"
                                        >
                                            <span className="text-obsidian">
                                                {row.label}
                                            </span>
                                            <span className="font-semibold text-obsidian">
                                                {row.total}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ) : null}
                    </section>
                ) : null}

                <section className="rounded-xl border border-border bg-card p-5">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Recent Enquiries
                        </h2>
                        <Link
                            href="/admin/enquiries"
                            className="text-xs font-medium text-[#71511d] hover:underline"
                        >
                            View all
                        </Link>
                    </div>
                    {recentEnquiries.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No enquiries logged yet.
                        </p>
                    ) : (
                        <div className="divide-y divide-border">
                            {recentEnquiries.map((e) => (
                                <div
                                    key={e.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-3 text-xs"
                                >
                                    <div>
                                        <Link
                                            href={`/admin/enquiries/${e.id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {e.enquiry_reference} —{' '}
                                            {e.full_name}
                                        </Link>
                                        <p className="text-muted-foreground">
                                            {e.company_name ?? 'Individual'} •{' '}
                                            {e.service_name ?? e.enquiry_type} •{' '}
                                            <AdminDate value={e.created_at} />
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <StatusBadge value={e.priority} />
                                        <StatusBadge value={e.status} />
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AdminShell>
    );
}
