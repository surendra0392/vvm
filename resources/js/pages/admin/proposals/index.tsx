import { Link, router } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type ProposalRow = {
    id: number;
    enquiry_id: number;
    enquiry_reference: string | null;
    proposal_reference: string;
    title: string;
    amount: string | null;
    currency: string;
    status: string;
    valid_until: string | null;
    created_by: string;
};

export default function ProposalsIndex({
    proposals,
    filters,
    statuses,
}: {
    proposals: Paginated<ProposalRow>;
    filters: { status: string };
    statuses: string[];
}) {
    return (
        <AdminShell
            title="Commercial Proposals"
            subtitle="Track proposals across client enquiries with private document attachments."
            breadcrumbs={[{ label: 'Proposals' }]}
        >
            <div className="space-y-5">
                <div className="flex flex-wrap gap-2">
                    {['', ...statuses].map((st) => (
                        <Button
                            key={st || 'all'}
                            type="button"
                            size="sm"
                            variant={
                                filters.status === st ? 'default' : 'outline'
                            }
                            onClick={() =>
                                router.get(
                                    '/admin/proposals',
                                    { status: st },
                                    { preserveState: true, replace: true },
                                )
                            }
                        >
                            {st || 'All'}
                        </Button>
                    ))}
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[740px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Proposal</th>
                                <th className="px-4 py-3">Enquiry</th>
                                <th className="px-4 py-3">Value</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Created By</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {proposals.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No commercial proposals recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                proposals.data.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-obsidian">
                                                {p.proposal_reference} —{' '}
                                                {p.title}
                                            </p>
                                            {p.valid_until ? (
                                                <p className="text-xs text-muted-foreground">
                                                    Valid until: {p.valid_until}
                                                </p>
                                            ) : null}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <Link
                                                href={`/admin/enquiries/${p.enquiry_id}`}
                                                className="font-medium text-[#71511d] hover:underline"
                                            >
                                                {p.enquiry_reference ??
                                                    `#${p.enquiry_id}`}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-xs font-medium">
                                            {p.amount
                                                ? `${p.currency} ${p.amount}`
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={p.status} />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {p.created_by}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={proposals} />
            </div>
        </AdminShell>
    );
}
