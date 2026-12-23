import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type ReviewRow = {
    id: number;
    reviewable_type: string;
    reviewable_id: number;
    content_title: string;
    version_number: number | null;
    status: string;
    submitted_by: string;
    assigned_reviewer: string | null;
    reviewed_by: string | null;
    submission_notes: string | null;
    submitted_at: string;
    reviewed_at: string | null;
};

export default function ContentReviewsIndex({
    reviews,
    counts,
    filters,
    allowedTypes,
    admins,
}: {
    reviews: Paginated<ReviewRow>;
    counts: Record<string, number>;
    filters: {
        scope: string;
        status: string;
        type: string;
        submitted_by: number | null;
        reviewer_id: number | null;
    };
    allowedTypes: string[];
    admins: Array<{ id: number; name: string }>;
}) {
    const [scope, setScope] = useState(filters.scope);
    const [status, setStatus] = useState(filters.status);
    const [type, setType] = useState(filters.type);
    const [submittedBy, setSubmittedBy] = useState(
        filters.submitted_by ? String(filters.submitted_by) : '',
    );
    const [reviewerId, setReviewerId] = useState(
        filters.reviewer_id ? String(filters.reviewer_id) : '',
    );

    const applyFilters = (nextScope = scope, nextStatus = status) => {
        router.get(
            '/admin/reviews',
            {
                scope: nextScope,
                status: nextStatus,
                type,
                submitted_by: submittedBy,
                reviewer_id: reviewerId,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="Content Reviews"
            subtitle="Centralized editorial approval queue across authorized revision-controlled modules."
            breadcrumbs={[{ label: 'Content Reviews' }]}
        >
            <div className="space-y-5">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    {[
                        ['pending', 'Awaiting Review'],
                        ['changes_requested', 'Changes Requested'],
                        ['approved', 'Approved'],
                        ['rejected', 'Rejected'],
                        ['revoked', 'Revoked'],
                    ].map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => {
                                setStatus(key);
                                applyFilters(scope, key);
                            }}
                            className={`rounded-xl border p-4 text-left transition ${
                                status === key
                                    ? 'border-primary bg-secondary/50'
                                    : 'border-border bg-card hover:border-primary/50'
                            }`}
                        >
                            <p className="text-xs text-muted-foreground">
                                {label}
                            </p>
                            <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                                {counts[key] ?? 0}
                            </p>
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4">
                    <div className="flex rounded-lg border border-border bg-background p-0.5 text-xs">
                        <button
                            type="button"
                            onClick={() => {
                                setScope('all');
                                applyFilters('all', status);
                            }}
                            className={`rounded-md px-3 py-1.5 font-medium ${
                                scope !== 'assigned'
                                    ? 'bg-obsidian text-primary'
                                    : 'text-muted-foreground'
                            }`}
                        >
                            All Authorized
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                setScope('assigned');
                                applyFilters('assigned', status);
                            }}
                            className={`rounded-md px-3 py-1.5 font-medium ${
                                scope === 'assigned'
                                    ? 'bg-obsidian text-primary'
                                    : 'text-muted-foreground'
                            }`}
                        >
                            Assigned to Me
                        </button>
                    </div>

                    <select
                        aria-label="Filter by status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="changes_requested">
                            Changes Requested
                        </option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="revoked">Revoked</option>
                    </select>

                    <select
                        aria-label="Filter by content type"
                        value={type}
                        onChange={(e) => setType(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All content types</option>
                        {allowedTypes.map((t) => (
                            <option key={t} value={t}>
                                {t}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by submitter"
                        value={submittedBy}
                        onChange={(e) => setSubmittedBy(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All submitters</option>
                        {admins.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.name}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by reviewer"
                        value={reviewerId}
                        onChange={(e) => setReviewerId(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All reviewers</option>
                        {admins.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.name}
                            </option>
                        ))}
                    </select>

                    <Button
                        type="button"
                        size="sm"
                        onClick={() => applyFilters()}
                    >
                        Apply
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Content</th>
                                <th className="px-4 py-3">Revision</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Submitted By</th>
                                <th className="px-4 py-3">Reviewer</th>
                                <th className="px-4 py-3">Submitted At</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {reviews.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No review requests match the active
                                        filters.
                                    </td>
                                </tr>
                            ) : (
                                reviews.data.map((r) => (
                                    <tr
                                        key={r.id}
                                        className="hover:bg-background/60"
                                    >
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-obsidian">
                                                {r.content_title}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {r.reviewable_type} #
                                                {r.reviewable_id}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs font-medium">
                                            v{r.version_number ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={r.status} />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {r.submitted_by}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {r.reviewed_by ??
                                                r.assigned_reviewer ??
                                                'Unassigned'}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            <AdminDate value={r.submitted_at} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/reviews/${r.id}`}
                                                >
                                                    Review
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={reviews} />
            </div>
        </AdminShell>
    );
}
