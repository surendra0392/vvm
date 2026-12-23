import { Link, router } from '@inertiajs/react';
import Can from '@/components/admin/can';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type FollowUpRow = {
    id: number;
    enquiry_id: number;
    enquiry_reference: string | null;
    title: string;
    description: string | null;
    due_at: string;
    status: string;
    is_overdue: boolean;
    assigned_admin_name: string | null;
};

export default function FollowUpsIndex({
    followUps,
    filters,
}: {
    followUps: Paginated<FollowUpRow>;
    filters: { status: string; scope: string };
}) {
    const go = (scope: string, status: string) => {
        router.get(
            '/admin/follow-ups',
            { scope, status },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="Follow-ups Agenda"
            subtitle="Track upcoming and overdue lead follow-ups (Asia/Kolkata presentation, UTC storage)."
            breadcrumbs={[{ label: 'Follow-ups' }]}
        >
            <div className="space-y-5">
                <div className="flex flex-wrap gap-2">
                    {[
                        ['all', 'All Follow-ups'],
                        ['mine', 'Assigned to Me'],
                        ['overdue', 'Overdue'],
                    ].map(([key, label]) => (
                        <Button
                            key={key}
                            type="button"
                            size="sm"
                            variant={
                                filters.scope === key ? 'default' : 'outline'
                            }
                            onClick={() => go(key, filters.status)}
                        >
                            {label}
                        </Button>
                    ))}
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[740px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Action / Enquiry</th>
                                <th className="px-4 py-3">Assigned</th>
                                <th className="px-4 py-3">Due (IST)</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {followUps.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No follow-ups match this filter.
                                    </td>
                                </tr>
                            ) : (
                                followUps.data.map((f) => (
                                    <tr key={f.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/enquiries/${f.enquiry_id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {f.title}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {f.enquiry_reference ??
                                                    `Enquiry #${f.enquiry_id}`}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {f.assigned_admin_name ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <AdminDate value={f.due_at} />
                                            {f.is_overdue ? (
                                                <span className="ml-2 rounded bg-error/10 px-1.5 py-0.5 text-[10px] font-semibold text-error">
                                                    OVERDUE
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={f.status} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Can permission="enquiries.update">
                                                {f.status === 'pending' ? (
                                                    <div className="flex justify-end gap-1.5">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="secondary"
                                                            onClick={() =>
                                                                router.patch(
                                                                    `/admin/enquiries/${f.enquiry_id}/follow-ups/${f.id}`,
                                                                    {
                                                                        status: 'completed',
                                                                    },
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Complete
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.patch(
                                                                    `/admin/enquiries/${f.enquiry_id}/follow-ups/${f.id}`,
                                                                    {
                                                                        status: 'cancelled',
                                                                    },
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Cancel
                                                        </Button>
                                                    </div>
                                                ) : null}
                                            </Can>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={followUps} />
            </div>
        </AdminShell>
    );
}
