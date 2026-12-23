import { Link, router } from '@inertiajs/react';
import { GitCompare, History } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import RevisionDiffView from '@/components/admin/revision-diff-view';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Paginated, RevisionDiff } from '@/types/admin';

type RevisionRow = {
    id: number;
    version_number: number;
    schema_version: number;
    change_summary: string | null;
    created_by: string;
    created_at: string;
    is_published: boolean;
    review_status: string | null;
    review_id: number | null;
    is_approved: boolean;
    is_scheduled: boolean;
};

export default function RevisionHistoryPage({
    entity,
    revisions,
    comparison,
    selectedFrom,
    selectedTo,
    canRestore,
}: {
    entity: {
        type: string;
        id: number;
        title: string;
        lock_version: number;
        published_revision_id: number | null;
        has_unpublished_changes: boolean;
    };
    revisions: Paginated<RevisionRow>;
    comparison: RevisionDiff | null;
    selectedFrom: number | null;
    selectedTo: string;
    canRestore: boolean;
}) {
    const [fromId, setFromId] = useState(
        selectedFrom
            ? String(selectedFrom)
            : revisions.data[0]
              ? String(revisions.data[0].id)
              : '',
    );
    const [toId, setToId] = useState(selectedTo || 'draft');

    const baseUrl = `/admin/revisions/${entity.type}/${entity.id}`;

    const runCompare = (e: React.FormEvent) => {
        e.preventDefault();
        if (!fromId) return;
        router.get(
            baseUrl,
            { from: fromId, to: toId },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title={`Revision History: ${entity.title}`}
            subtitle={`Immutable snapshots for ${entity.type} #${entity.id} (Current lock v${entity.lock_version})`}
            breadcrumbs={[{ label: 'Revisions' }, { label: entity.title }]}
            actions={
                entity.type === 'page' ? (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/admin/pages/${entity.id}`}>
                            Back to Page Editor
                        </Link>
                    </Button>
                ) : null
            }
        >
            <div className="space-y-6">
                {revisions.data.length > 0 ? (
                    <form
                        onSubmit={runCompare}
                        className="flex flex-wrap items-end gap-3 rounded-xl border border-border bg-card p-4"
                    >
                        <div className="min-w-44 flex-1">
                            <Label htmlFor="compare-from" className="text-xs">
                                Base Revision (From)
                            </Label>
                            <select
                                id="compare-from"
                                value={fromId}
                                onChange={(e) => setFromId(e.target.value)}
                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-2.5 text-xs"
                            >
                                {revisions.data.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        v{r.version_number}
                                        {r.is_published
                                            ? ' (Published)'
                                            : ''} —{' '}
                                        {r.change_summary || 'Snapshot'}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="min-w-44 flex-1">
                            <Label htmlFor="compare-to" className="text-xs">
                                Target Revision (To)
                            </Label>
                            <select
                                id="compare-to"
                                value={toId}
                                onChange={(e) => setToId(e.target.value)}
                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-2.5 text-xs"
                            >
                                <option value="draft">
                                    Current Working Draft
                                </option>
                                {revisions.data.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        v{r.version_number}
                                        {r.is_published
                                            ? ' (Published)'
                                            : ''} —{' '}
                                        {r.change_summary || 'Snapshot'}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <Button type="submit" size="sm">
                            <GitCompare size={14} aria-hidden />
                            Compare Revisions
                        </Button>
                    </form>
                ) : null}

                {comparison ? <RevisionDiffView diff={comparison} /> : null}

                <section className="overflow-x-auto rounded-xl border border-border bg-card">
                    <div className="border-b border-border px-4 py-3">
                        <h2 className="flex items-center gap-2 font-heading text-sm font-semibold text-obsidian">
                            <History size={15} aria-hidden />
                            Immutable Snapshots ({revisions.total})
                        </h2>
                    </div>
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Version</th>
                                <th className="px-4 py-3">Status Flags</th>
                                <th className="px-4 py-3">Summary</th>
                                <th className="px-4 py-3">Created By</th>
                                <th className="px-4 py-3">Timestamp (IST)</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {revisions.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No historical revisions recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                revisions.data.map((rev) => (
                                    <tr
                                        key={rev.id}
                                        className="hover:bg-background/60"
                                    >
                                        <td className="px-4 py-3 font-semibold text-obsidian">
                                            v{rev.version_number}
                                            <span className="ml-1.5 text-[11px] font-normal text-muted-foreground">
                                                schema v{rev.schema_version}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                {rev.is_published ? (
                                                    <StatusBadge value="published" />
                                                ) : null}
                                                {rev.review_status ? (
                                                    <StatusBadge
                                                        value={
                                                            rev.review_status
                                                        }
                                                    />
                                                ) : null}
                                                {rev.is_scheduled ? (
                                                    <span className="rounded border border-primary/40 bg-secondary px-2 py-0.5 text-xs font-medium text-obsidian">
                                                        Scheduled
                                                    </span>
                                                ) : null}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-foreground">
                                            {rev.change_summary || '—'}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {rev.created_by}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            <AdminDate value={rev.created_at} />
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap justify-end gap-1.5">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.get(
                                                            baseUrl,
                                                            {
                                                                from: rev.id,
                                                                to: 'draft',
                                                            },
                                                            {
                                                                preserveState: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    Diff vs Draft
                                                </Button>
                                                {entity.type === 'page' ? (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={`/admin/pages/${entity.id}/preview?revision=${rev.id}`}
                                                        >
                                                            Preview
                                                        </Link>
                                                    </Button>
                                                ) : null}
                                                {canRestore ? (
                                                    <ConfirmAction
                                                        label="Restore to Draft"
                                                        message={`Restore v${rev.version_number} into a new working draft? Your current draft will be preserved as a historical snapshot, and currently published live content will NOT change automatically.`}
                                                        onConfirm={() =>
                                                            router.post(
                                                                `${baseUrl}/${rev.id}/restore`,
                                                                {
                                                                    lock_version:
                                                                        entity.lock_version,
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                ) : null}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </section>

                <Pagination data={revisions} />
            </div>
        </AdminShell>
    );
}
