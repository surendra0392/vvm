import { Link, usePage } from '@inertiajs/react';
import { Bell, Menu, PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { AdminSidebar } from '@/components/admin/layout/admin-sidebar';
import { AdminStatus } from '@/components/admin/status';
import SkipLink from '@/components/shared/skip-link';
import type { AdminPageProps } from '@/types/admin';

export function AdminProtectedLayout({ children }: { children: ReactNode }) {
    const [collapsed, setCollapsed] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);
    const { admin } = usePage<AdminPageProps>().props;
    const unread = admin?.unreadNotifications ?? 0;

    return (
        <div className="flex min-h-screen bg-ivory text-obsidian">
            <SkipLink />

            <AdminSidebar
                collapsed={collapsed}
                mobileOpen={mobileOpen}
                onCloseMobile={() => setMobileOpen(false)}
            />

            <div className="flex min-w-0 flex-1 flex-col">
                <header className="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-border bg-card px-4 sm:px-6">
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            onClick={() => setMobileOpen(true)}
                            aria-label="Open navigation menu"
                            className="rounded border border-border p-1.5 text-obsidian hover:bg-muted lg:hidden"
                        >
                            <Menu className="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            onClick={() => setCollapsed((c) => !c)}
                            aria-label={
                                collapsed
                                    ? 'Expand sidebar'
                                    : 'Collapse sidebar'
                            }
                            className="hidden rounded border border-border p-1.5 text-obsidian hover:bg-muted lg:inline-flex"
                        >
                            {collapsed ? (
                                <PanelLeftOpen className="h-4 w-4" />
                            ) : (
                                <PanelLeftClose className="h-4 w-4" />
                            )}
                        </button>
                        <span className="font-display text-sm font-semibold tracking-wide text-obsidian">
                            Administration
                        </span>
                    </div>

                    <div className="flex items-center gap-3 text-sm">
                        <Link
                            href="/admin/notifications"
                            aria-label={
                                unread > 0
                                    ? `Notifications (${unread} unread)`
                                    : 'Notifications'
                            }
                            className="relative rounded border border-border p-2 text-obsidian hover:bg-muted"
                        >
                            <Bell className="h-4 w-4" />
                            {unread > 0 && (
                                <span className="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-primary-foreground">
                                    {unread > 99 ? '99+' : unread}
                                </span>
                            )}
                        </Link>
                        {admin && (
                            <Link
                                href="/admin/profile"
                                className="hidden rounded border border-border px-3 py-1.5 text-xs font-medium text-obsidian hover:bg-muted sm:inline-flex"
                            >
                                {admin.name}
                            </Link>
                        )}
                    </div>
                </header>

                <main
                    id="main-content"
                    className="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8"
                >
                    <div className="mx-auto w-full max-w-7xl space-y-6">
                        <AdminStatus />
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}

export default AdminProtectedLayout;
