import { Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type NotificationRow = {
    id: number;
    category: string;
    event_key: string;
    title: string;
    summary: string | null;
    action_url: string | null;
    read_at: string | null;
    created_at: string;
};

export default function NotificationsIndex({
    notifications,
    unreadCount,
    filter,
}: {
    notifications: Paginated<NotificationRow>;
    unreadCount: number;
    filter: string;
}) {
    return (
        <AdminShell
            title="Notification Center"
            subtitle={`Recipient-isolated editorial, scheduled publication, and CRM notifications (${unreadCount} unread).`}
            breadcrumbs={[{ label: 'Notifications' }]}
            actions={
                unreadCount > 0 ? (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                '/admin/notifications/read-all',
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <CheckCheck size={14} aria-hidden />
                        Mark All Read
                    </Button>
                ) : null
            }
        >
            <div className="space-y-5">
                <div className="flex gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant={filter !== 'unread' ? 'default' : 'outline'}
                        onClick={() =>
                            router.get(
                                '/admin/notifications',
                                { filter: 'all' },
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        All
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant={filter === 'unread' ? 'default' : 'outline'}
                        onClick={() =>
                            router.get(
                                '/admin/notifications',
                                { filter: 'unread' },
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        Unread ({unreadCount})
                    </Button>
                </div>

                {notifications.data.length === 0 ? (
                    <div className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">
                        <Bell
                            size={24}
                            aria-hidden
                            className="mx-auto mb-2 text-muted-foreground"
                        />
                        No notifications to display.
                    </div>
                ) : (
                    <div className="space-y-3">
                        {notifications.data.map((n) => (
                            <article
                                key={n.id}
                                className={`flex flex-wrap items-start justify-between gap-4 rounded-xl border p-4 ${
                                    n.read_at
                                        ? 'border-border bg-card'
                                        : 'border-primary/60 bg-secondary/25'
                                }`}
                            >
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="rounded bg-obsidian px-2 py-0.5 text-[10px] font-semibold text-primary uppercase">
                                            {n.category}
                                        </span>
                                        <h2 className="text-sm font-semibold text-obsidian">
                                            {n.title}
                                        </h2>
                                    </div>
                                    {n.summary ? (
                                        <p className="text-xs text-foreground">
                                            {n.summary}
                                        </p>
                                    ) : null}
                                    <p className="text-[11px] text-muted-foreground">
                                        <AdminDate value={n.created_at} />
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    {n.action_url ? (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link href={n.action_url}>
                                                Open
                                            </Link>
                                        </Button>
                                    ) : null}
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.patch(
                                                `/admin/notifications/${n.id}/read`,
                                                { read: !n.read_at },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {n.read_at
                                            ? 'Mark Unread'
                                            : 'Mark Read'}
                                    </Button>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                <Pagination data={notifications} />
            </div>
        </AdminShell>
    );
}
