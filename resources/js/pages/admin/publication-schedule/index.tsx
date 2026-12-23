import { Link, router } from '@inertiajs/react';
import { CalendarClock, Eye } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type ScheduleRow = {
    id: number;
    schedulable_type: string;
    schedulable_id: number;
    content_title: string;
    content_revision_id: number;
    version_number: number | null;
    review_status: string | null;
    scheduled_for: string;
    timezone: string;
    status: string;
    attempts: number;
    executed_at: string | null;
    failed_at: string | null;
    failure_reason: string | null;
    cancelled_at: string | null;
    scheduled_by: string;
    preview_url: string;
};

export default function PublicationScheduleIndex({
    schedules,
    summary,
    filters,
    types,
    admins,
}: {
    schedules: Paginated<ScheduleRow>;
    summary: {
        upcoming: number;
        failed: number;
        published: number;
        cancelled: number;
    };
    filters: { status: string; type: string; admin_id: number | null };
    types: string[];
    admins: Array<{ id: number; name: string }>;
}) {
    const [status, setStatus] = useState(filters.status);
    const [type, setType] = useState(filters.type);
    const [adminId, setAdminId] = useState(
        filters.admin_id ? String(filters.admin_id) : '',
    );
    const [rescheduleId, setRescheduleId] = useState<number | null>(null);
    const [newDateTime, setNewDateTime] = useState('');

    const applyFilters = (nextStatus = status) => {
        router.get(
            '/admin/publication-schedule',
            { status: nextStatus, type, admin_id: adminId },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="Publication Schedule"
            subtitle="Agenda of upcoming, executed, failed, and cancelled content publications (Asia/Kolkata display, UTC storage)."
            breadcrumbs={[{ label: 'Publication Schedule' }]}
        >
            <div className="space-y-5">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {[
                        ['pending', 'Upcoming', summary.upcoming],
                        ['failed', 'Overdue / Failed', summary.failed],
                        ['published', 'Published', summary.published],
                        ['cancelled', 'Cancelled', summary.cancelled],
                    ].map(([key, label, count]) => (
                        <button
                            key={String(key)}
                            type="button"
                            onClick={() => {
                                setStatus(String(key));
                                applyFilters(String(key));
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
                                {count}
                            </p>
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4">
                    <select
                        aria-label="Filter by status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="published">Published</option>
                        <option value="failed">Failed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <select
                        aria-label="Filter by content type"
                        value={type}
                        onChange={(e) => setType(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All content types</option>
                        {types.map((t) => (
                            <option key={t} value={t}>
                                {t}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter by administrator"
                        value={adminId}
                        onChange={(e) => setAdminId(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All schedulers</option>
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
                        Apply Filters
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[820px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Content</th>
                                <th className="px-4 py-3">Revision</th>
                                <th className="px-4 py-3">Scheduled (IST)</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Scheduled By</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {schedules.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No publication schedules found.
                                    </td>
                                </tr>
                            ) : (
                                schedules.data.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="align-top hover:bg-background/60"
                                    >
                                        <td className="px-4 py-3">
                                            <p className="font-semibold text-obsidian">
                                                {row.content_title}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {row.schedulable_type} #
                                                {row.schedulable_id}
                                            </p>
                                            {row.failure_reason ? (
                                                <p className="mt-1 text-xs text-error">
                                                    Failure:{' '}
                                                    {row.failure_reason}
                                                </p>
                                            ) : null}
                                        </td>
                                        <td className="px-4 py-3 text-xs font-medium">
                                            v{row.version_number ?? '—'}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <AdminDate
                                                value={row.scheduled_for}
                                            />
                                            <span className="block text-[11px] text-muted-foreground">
                                                {row.timezone}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={row.status} />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {row.scheduled_by}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap justify-end gap-1.5">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    asChild
                                                >
                                                    <Link
                                                        href={row.preview_url}
                                                    >
                                                        <Eye
                                                            size={14}
                                                            aria-hidden
                                                        />
                                                        Inspect
                                                    </Link>
                                                </Button>
                                                {row.status === 'pending' ? (
                                                    <Can permission="content-reviews.schedule">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setRescheduleId(
                                                                    rescheduleId ===
                                                                        row.id
                                                                        ? null
                                                                        : row.id,
                                                                )
                                                            }
                                                        >
                                                            <CalendarClock
                                                                size={14}
                                                                aria-hidden
                                                            />
                                                            Reschedule
                                                        </Button>
                                                        <ConfirmAction
                                                            label="Cancel"
                                                            message="Cancel this pending publication schedule?"
                                                            onConfirm={() =>
                                                                router.delete(
                                                                    `/admin/publication-schedule/${row.id}`,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    </Can>
                                                ) : null}
                                            </div>
                                            {rescheduleId === row.id ? (
                                                <form
                                                    onSubmit={(e) => {
                                                        e.preventDefault();
                                                        router.patch(
                                                            `/admin/publication-schedule/${row.id}`,
                                                            {
                                                                scheduled_for:
                                                                    newDateTime,
                                                                timezone:
                                                                    'Asia/Kolkata',
                                                            },
                                                            {
                                                                preserveScroll: true,
                                                                onSuccess: () =>
                                                                    setRescheduleId(
                                                                        null,
                                                                    ),
                                                            },
                                                        );
                                                    }}
                                                    className="mt-2 flex items-center justify-end gap-2"
                                                >
                                                    <Input
                                                        type="datetime-local"
                                                        required
                                                        value={newDateTime}
                                                        onChange={(e) =>
                                                            setNewDateTime(
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="h-8 w-52 bg-background text-xs"
                                                    />
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                    >
                                                        Save
                                                    </Button>
                                                </form>
                                            ) : null}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={schedules} />
            </div>
        </AdminShell>
    );
}
