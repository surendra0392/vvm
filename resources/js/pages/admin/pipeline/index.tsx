import { Link, router } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type PipelineEnquiry = {
    id: number;
    enquiry_reference: string;
    full_name: string;
    company_name: string | null;
    enquiry_type: string;
    status: string;
    priority: string;
    budget_max: string | null;
    currency: string;
    service_name: string | null;
    assigned_admin_name: string | null;
};

export default function PipelineKanban({
    stages,
    enquiries,
}: {
    stages: Array<{ key: string; label: string }>;
    enquiries: PipelineEnquiry[];
}) {
    const canEdit = useAdminPermissions().has('enquiries.update');

    return (
        <AdminShell
            title="Lead Pipeline"
            subtitle="Interactive Kanban pipeline with accessible stage transitions (horizontally scrollable on narrow viewports)."
            breadcrumbs={[{ label: 'Lead Pipeline' }]}
        >
            <div className="overflow-x-auto pb-4">
                <div className="flex min-w-max gap-4">
                    {stages.map((stage) => {
                        const cards = enquiries.filter(
                            (e) => e.status === stage.key,
                        );
                        return (
                            <section
                                key={stage.key}
                                aria-label={`${stage.label} stage`}
                                className="flex w-72 shrink-0 flex-col rounded-xl border border-border bg-card"
                            >
                                <header className="flex items-center justify-between border-b border-border px-4 py-3">
                                    <StatusBadge value={stage.key} />
                                    <span className="text-xs font-semibold text-muted-foreground">
                                        {cards.length}
                                    </span>
                                </header>
                                <div className="space-y-3 p-3">
                                    {cards.length === 0 ? (
                                        <p className="py-6 text-center text-xs text-muted-foreground">
                                            No leads in this stage
                                        </p>
                                    ) : (
                                        cards.map((card) => (
                                            <div
                                                key={card.id}
                                                className="space-y-2 rounded-lg border border-border bg-background p-3 text-xs"
                                            >
                                                <div className="flex items-start justify-between gap-2">
                                                    <Link
                                                        href={`/admin/enquiries/${card.id}`}
                                                        className="font-semibold text-obsidian hover:underline"
                                                    >
                                                        {card.full_name}
                                                    </Link>
                                                    <StatusBadge
                                                        value={card.priority}
                                                    />
                                                </div>
                                                <p className="text-[11px] text-muted-foreground">
                                                    {card.enquiry_reference}
                                                    {card.company_name
                                                        ? ` • ${card.company_name}`
                                                        : ''}
                                                </p>
                                                {card.service_name ? (
                                                    <p className="text-[11px] text-[#71511d]">
                                                        {card.service_name}
                                                    </p>
                                                ) : null}
                                                {canEdit ? (
                                                    <select
                                                        aria-label={`Move ${card.enquiry_reference} to stage`}
                                                        value={card.status}
                                                        onChange={(e) =>
                                                            router.patch(
                                                                `/admin/enquiries/${card.id}/status`,
                                                                {
                                                                    status: e
                                                                        .target
                                                                        .value,
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                        className="h-7 w-full rounded border border-input bg-card px-2 text-[11px]"
                                                    >
                                                        {stages.map((s) => (
                                                            <option
                                                                key={s.key}
                                                                value={s.key}
                                                            >
                                                                Move to{' '}
                                                                {s.key.replace(
                                                                    /_/g,
                                                                    ' ',
                                                                )}
                                                            </option>
                                                        ))}
                                                    </select>
                                                ) : null}
                                            </div>
                                        ))
                                    )}
                                </div>
                            </section>
                        );
                    })}
                </div>
            </div>
        </AdminShell>
    );
}
