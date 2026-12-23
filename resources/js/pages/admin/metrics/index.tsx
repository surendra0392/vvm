import { Link, router } from '@inertiajs/react';
import Can from '@/components/admin/can';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type MetricRow = {
    id: number;
    portfolio_project_id: number;
    project_title: string;
    label: string;
    numeric_value: string | number | null;
    display_value: string | null;
    unit: string | null;
    measurement_period: string | null;
    verification_status: string;
    verified_by: string | null;
    is_public: boolean;
};

export default function ProjectMetricsIndex({
    metrics,
    filters,
}: {
    metrics: Paginated<MetricRow>;
    filters: { verification_status: string };
}) {
    return (
        <AdminShell
            title="Verified Project Metrics"
            subtitle="Review and verify client performance claims before they become eligible for public rendering."
            breadcrumbs={[{ label: 'Project Metrics' }]}
        >
            <div className="space-y-5">
                <div className="flex flex-wrap gap-2">
                    {['', 'unverified', 'verified', 'rejected'].map((st) => (
                        <Button
                            key={st || 'all'}
                            type="button"
                            size="sm"
                            variant={
                                filters.verification_status === st
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                router.get(
                                    '/admin/metrics',
                                    { verification_status: st },
                                    { preserveState: true, replace: true },
                                )
                            }
                        >
                            {st ? st : 'All'}
                        </Button>
                    ))}
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[720px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Project</th>
                                <th className="px-4 py-3">Metric</th>
                                <th className="px-4 py-3">Verification</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {metrics.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No project metrics recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                metrics.data.map((m) => (
                                    <tr key={m.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/portfolio/${m.portfolio_project_id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {m.project_title}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <p className="font-medium text-obsidian">
                                                {m.label}:{' '}
                                                {m.display_value ??
                                                    m.numeric_value ??
                                                    '—'}{' '}
                                                {m.unit ?? ''}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {m.measurement_period ?? ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={m.verification_status}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Can permission="portfolio.verify-metrics">
                                                {m.verification_status !==
                                                'verified' ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="secondary"
                                                        onClick={() =>
                                                            router.post(
                                                                `/admin/portfolio/${m.portfolio_project_id}/metrics/${m.id}/verify`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Verify
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/admin/portfolio/${m.portfolio_project_id}/metrics/${m.id}/revoke`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Revoke
                                                    </Button>
                                                )}
                                            </Can>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={metrics} />
            </div>
        </AdminShell>
    );
}
