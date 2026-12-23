import { router } from '@inertiajs/react';
import { useState } from 'react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type LogRow = {
    id: number;
    event: string;
    module: string;
    actor_name: string;
    subject_type: string | null;
    subject_id: number | null;
    description: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    created_at: string;
};

export default function AuditLogsIndex({
    logs,
    filters,
    events,
    modules,
    actors,
}: {
    logs: Paginated<LogRow>;
    filters: {
        event: string;
        module: string;
        actor_id: number | null;
        date_from: string;
        date_to: string;
    };
    events: string[];
    modules: string[];
    actors: Array<{ id: number; name: string }>;
}) {
    const [event, setEvent] = useState(filters.event);
    const [moduleName, setModuleName] = useState(filters.module);
    const [actorId, setActorId] = useState(
        filters.actor_id ? String(filters.actor_id) : '',
    );
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [expandedId, setExpandedId] = useState<number | null>(null);

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/audit-logs',
            {
                event,
                module: moduleName,
                actor_id: actorId,
                date_from: dateFrom,
                date_to: dateTo,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="Activity & Audit Logs"
            subtitle="Append-only security, editorial, governance, and CRM audit trail with sensitive field redaction."
            breadcrumbs={[{ label: 'Audit Logs' }]}
        >
            <div className="space-y-5">
                <form
                    onSubmit={applyFilters}
                    className="grid gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-2 lg:grid-cols-6"
                >
                    <select
                        aria-label="Filter by event"
                        value={event}
                        onChange={(e) => setEvent(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All events</option>
                        {events.map((ev) => (
                            <option key={ev} value={ev}>
                                {ev}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter by module"
                        value={moduleName}
                        onChange={(e) => setModuleName(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All modules</option>
                        {modules.map((m) => (
                            <option key={m} value={m}>
                                {m}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter by actor"
                        value={actorId}
                        onChange={(e) => setActorId(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All actors</option>
                        {actors.map((a) => (
                            <option key={a.id} value={a.id}>
                                {a.name}
                            </option>
                        ))}
                    </select>
                    <Input
                        type="date"
                        aria-label="From date"
                        value={dateFrom}
                        onChange={(e) => setDateFrom(e.target.value)}
                        className="h-9 bg-background text-xs"
                    />
                    <Input
                        type="date"
                        aria-label="To date"
                        value={dateTo}
                        onChange={(e) => setDateTo(e.target.value)}
                        className="h-9 bg-background text-xs"
                    />
                    <Button type="submit" size="sm">
                        Filter Logs
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-xs">
                        <thead className="border-b border-border bg-background tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Timestamp (IST)</th>
                                <th className="px-4 py-3">Actor</th>
                                <th className="px-4 py-3">Event</th>
                                <th className="px-4 py-3">Module / Subject</th>
                                <th className="px-4 py-3">Description</th>
                                <th className="px-4 py-3 text-right">
                                    Payload
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {logs.data.map((log) => {
                                const hasPayload = Boolean(
                                    log.old_values || log.new_values,
                                );
                                const isOpen = expandedId === log.id;
                                return (
                                    <tr
                                        key={log.id}
                                        className="align-top hover:bg-background/50"
                                    >
                                        <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                            <AdminDate value={log.created_at} />
                                        </td>
                                        <td className="px-4 py-3 font-medium text-obsidian">
                                            {log.actor_name}
                                        </td>
                                        <td className="px-4 py-3">
                                            <code className="rounded bg-secondary px-1.5 py-0.5 text-[11px] text-obsidian">
                                                {log.event}
                                            </code>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {log.module}
                                            {log.subject_type
                                                ? ` • ${log.subject_type}#${log.subject_id}`
                                                : ''}
                                        </td>
                                        <td className="px-4 py-3 text-foreground">
                                            <p>{log.description ?? '—'}</p>
                                            {isOpen && hasPayload ? (
                                                <div className="mt-2 grid gap-2 rounded border border-border bg-background p-2.5 md:grid-cols-2">
                                                    <div>
                                                        <p className="font-semibold text-muted-foreground">
                                                            Before
                                                        </p>
                                                        <pre className="mt-1 overflow-x-auto text-[11px]">
                                                            {JSON.stringify(
                                                                log.old_values ??
                                                                    {},
                                                                null,
                                                                2,
                                                            )}
                                                        </pre>
                                                    </div>
                                                    <div>
                                                        <p className="font-semibold text-muted-foreground">
                                                            After
                                                        </p>
                                                        <pre className="mt-1 overflow-x-auto text-[11px]">
                                                            {JSON.stringify(
                                                                log.new_values ??
                                                                    {},
                                                                null,
                                                                2,
                                                            )}
                                                        </pre>
                                                    </div>
                                                </div>
                                            ) : null}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {hasPayload ? (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        setExpandedId(
                                                            isOpen
                                                                ? null
                                                                : log.id,
                                                        )
                                                    }
                                                >
                                                    {isOpen
                                                        ? 'Hide'
                                                        : 'Inspect'}
                                                </Button>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                <Pagination data={logs} />
            </div>
        </AdminShell>
    );
}
