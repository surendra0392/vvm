import { Link } from '@inertiajs/react';
import {
    AlertCircle,
    CalendarClock,
    ClipboardCheck,
    FileText,
    Film,
    FolderKanban,
    Image as ImageIcon,
    Inbox,
    Layers,
    Shield,
    Users,
} from 'lucide-react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';

type DashboardProps = {
    metrics: Record<string, number>;
    pendingReviews: Array<{
        id: number;
        reviewable_type: string;
        reviewable_id: number;
        version_number: number | null;
        submitted_by: string;
        submitted_at: string;
    }>;
    upcomingSchedules: Array<{
        id: number;
        schedulable_type: string;
        schedulable_id: number;
        version_number: number | null;
        scheduled_for: string;
        status: string;
    }>;
    overdueFollowUps: Array<{
        id: number;
        enquiry_id: number;
        enquiry_reference: string | null;
        title: string;
        due_at: string;
    }>;
};

const METRIC_META: Record<
    string,
    {
        label: string;
        href: string;
        icon: React.ComponentType<{ size?: number }>;
    }
> = {
    pages: { label: 'Website Pages', href: '/admin/pages', icon: FileText },
    services: { label: 'Services', href: '/admin/services', icon: Layers },
    industries: {
        label: 'Industries',
        href: '/admin/industries',
        icon: Layers,
    },
    portfolio_projects: {
        label: 'Portfolio Projects',
        href: '/admin/portfolio',
        icon: FolderKanban,
    },
    film_campaigns: {
        label: 'Film Campaigns',
        href: '/admin/film-campaigns',
        icon: Film,
    },
    media_assets: {
        label: 'Media Assets',
        href: '/admin/media',
        icon: ImageIcon,
    },
    enquiries: {
        label: 'CRM Enquiries',
        href: '/admin/enquiries',
        icon: Inbox,
    },
    administrators: {
        label: 'Administrators',
        href: '/admin/administrators',
        icon: Users,
    },
    roles: { label: 'Roles', href: '/admin/roles', icon: Shield },
};

export default function AdminDashboard({
    metrics,
    pendingReviews,
    upcomingSchedules,
    overdueFollowUps,
}: DashboardProps) {
    const visibleMetrics = Object.entries(metrics).filter(
        ([key]) => key in METRIC_META,
    );

    return (
        <AdminShell
            title="Dashboard"
            subtitle="Overview of authorized Visual Vibe Media operations, editorial queue, and CRM alerts."
            breadcrumbs={[{ label: 'Dashboard' }]}
        >
            <div className="space-y-6">
                {visibleMetrics.length > 0 ? (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {visibleMetrics.map(([key, count]) => {
                            const meta = METRIC_META[key];
                            const Icon = meta.icon;
                            return (
                                <Link
                                    key={key}
                                    href={meta.href}
                                    className="group flex items-center justify-between rounded-xl border border-border bg-card p-5 transition hover:border-primary/60"
                                >
                                    <div>
                                        <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                            {meta.label}
                                        </p>
                                        <p className="mt-2 font-heading text-3xl font-bold text-obsidian">
                                            {count}
                                        </p>
                                    </div>
                                    <span className="grid size-11 place-items-center rounded-lg bg-secondary text-[#71511d] transition group-hover:bg-obsidian group-hover:text-primary">
                                        <Icon size={20} />
                                    </span>
                                </Link>
                            );
                        })}
                    </div>
                ) : (
                    <div className="rounded-xl border border-border bg-card p-6 text-sm text-muted-foreground">
                        No module summary metrics are enabled for your current
                        role permissions.
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-xl border border-border bg-card p-5">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="flex items-center gap-2 font-heading text-base font-semibold text-obsidian">
                                <ClipboardCheck
                                    size={17}
                                    aria-hidden
                                    className="text-[#71511d]"
                                />
                                Pending Content Reviews
                            </h2>
                            <Link
                                href="/admin/reviews"
                                className="text-xs font-medium text-[#71511d] hover:underline"
                            >
                                View queue
                            </Link>
                        </div>
                        {pendingReviews.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No pending editorial reviews.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {pendingReviews.map((review) => (
                                    <li
                                        key={review.id}
                                        className="rounded-lg border border-border bg-background p-3 text-xs"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <Link
                                                href={`/admin/reviews/${review.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {review.reviewable_type} #
                                                {review.reviewable_id} (v
                                                {review.version_number})
                                            </Link>
                                            <StatusBadge value="pending" />
                                        </div>
                                        <p className="mt-1 text-muted-foreground">
                                            By {review.submitted_by} •{' '}
                                            <AdminDate
                                                value={review.submitted_at}
                                            />
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="rounded-xl border border-border bg-card p-5">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="flex items-center gap-2 font-heading text-base font-semibold text-obsidian">
                                <CalendarClock
                                    size={17}
                                    aria-hidden
                                    className="text-[#71511d]"
                                />
                                Upcoming Publication Schedule
                            </h2>
                            <Link
                                href="/admin/publication-schedule"
                                className="text-xs font-medium text-[#71511d] hover:underline"
                            >
                                Full agenda
                            </Link>
                        </div>
                        {upcomingSchedules.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No scheduled publications queued.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {upcomingSchedules.map((sched) => (
                                    <li
                                        key={sched.id}
                                        className="rounded-lg border border-border bg-background p-3 text-xs"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold text-obsidian">
                                                {sched.schedulable_type} #
                                                {sched.schedulable_id} (v
                                                {sched.version_number})
                                            </span>
                                            <StatusBadge value={sched.status} />
                                        </div>
                                        <p className="mt-1 text-muted-foreground">
                                            Scheduled:{' '}
                                            <AdminDate
                                                value={sched.scheduled_for}
                                            />{' '}
                                            IST
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="rounded-xl border border-border bg-card p-5">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="flex items-center gap-2 font-heading text-base font-semibold text-obsidian">
                                <AlertCircle
                                    size={17}
                                    aria-hidden
                                    className="text-error"
                                />
                                Overdue CRM Follow-ups
                            </h2>
                            <Link
                                href="/admin/follow-ups"
                                className="text-xs font-medium text-[#71511d] hover:underline"
                            >
                                Agenda
                            </Link>
                        </div>
                        {overdueFollowUps.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No overdue follow-ups.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {overdueFollowUps.map((f) => (
                                    <li
                                        key={f.id}
                                        className="rounded-lg border border-error/25 bg-error/5 p-3 text-xs"
                                    >
                                        <Link
                                            href={`/admin/enquiries/${f.enquiry_id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {f.title}
                                        </Link>
                                        <p className="mt-1 text-muted-foreground">
                                            {f.enquiry_reference ??
                                                `Enquiry #${f.enquiry_id}`}{' '}
                                            • Due <AdminDate value={f.due_at} />
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </AdminShell>
    );
}
