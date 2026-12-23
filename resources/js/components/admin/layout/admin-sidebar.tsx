import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, X } from 'lucide-react';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import { ADMIN_NAVIGATION, type NavItem } from '@/lib/admin-navigation';

type AdminSidebarProps = {
    collapsed: boolean;
    mobileOpen: boolean;
    onCloseMobile: () => void;
};

export function AdminSidebar({
    collapsed,
    mobileOpen,
    onCloseMobile,
}: AdminSidebarProps) {
    const { has } = useAdminPermissions();
    const { url } = usePage();

    const isItemActive = (item: NavItem): boolean => {
        if (item.href.includes('?')) {
            return url === item.href;
        }
        const cleanUrl = url.split('?')[0];
        if (cleanUrl === item.href) {
            return !url.includes('view=');
        }
        if (item.matchPrefix && cleanUrl.startsWith(item.matchPrefix + '/')) {
            return true;
        }
        return false;
    };

    const visibleGroups = ADMIN_NAVIGATION.map((group) => ({
        ...group,
        items: group.items.filter(
            (item) => !item.permission || has(item.permission),
        ),
    })).filter((group) => group.items.length > 0);

    const handleLogout = () => {
        onCloseMobile();
        router.post('/admin/logout');
    };

    return (
        <>
            {mobileOpen && (
                <div
                    className="fixed inset-0 z-40 bg-obsidian/70 lg:hidden"
                    onClick={onCloseMobile}
                    aria-hidden="true"
                />
            )}

            <aside
                aria-label="Administration sidebar"
                className={`fixed inset-y-0 left-0 z-50 flex flex-col border-r border-graphite bg-obsidian text-ivory transition-all duration-200 lg:static lg:translate-x-0 ${
                    collapsed ? 'lg:w-20' : 'lg:w-64'
                } ${mobileOpen ? 'w-72 translate-x-0' : 'w-72 -translate-x-full'}`}
            >
                <div className="flex h-16 shrink-0 items-center justify-between border-b border-graphite px-4">
                    <Link
                        href="/admin/dashboard"
                        onClick={onCloseMobile}
                        aria-label="Visual Vibe Media Administration"
                        className="inline-flex items-center overflow-hidden"
                    >
                        {collapsed ? (
                            <img
                                src="/images/brand/vvm-symbol-gold.png"
                                alt="VVM"
                                width={623}
                                height={289}
                                className="h-6 w-auto object-contain select-none"
                            />
                        ) : (
                            <img
                                src="/images/brand/vvm-logo-dark.png"
                                alt="Visual Vibe Media"
                                width={1810}
                                height={289}
                                className="h-6 w-auto max-w-[190px] object-contain select-none"
                            />
                        )}
                    </Link>
                    <button
                        type="button"
                        onClick={onCloseMobile}
                        aria-label="Close navigation drawer"
                        className="rounded p-1.5 text-silver hover:bg-graphite hover:text-ivory lg:hidden"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <nav
                    aria-label="Administration navigation"
                    className="flex-1 space-y-5 overflow-y-auto px-3 py-4"
                >
                    {visibleGroups.map((group) => (
                        <div key={group.label}>
                            {!collapsed && (
                                <p className="mb-1.5 px-2.5 text-[11px] font-semibold tracking-wider text-silver uppercase">
                                    {group.label}
                                </p>
                            )}
                            <ul className="space-y-0.5">
                                {group.items.map((item) => {
                                    const active = isItemActive(item);
                                    return (
                                        <li key={item.href}>
                                            <Link
                                                href={item.href}
                                                onClick={onCloseMobile}
                                                title={
                                                    collapsed
                                                        ? item.label
                                                        : undefined
                                                }
                                                aria-current={
                                                    active ? 'page' : undefined
                                                }
                                                className={`flex items-center gap-2 rounded px-2.5 py-2 text-sm transition-colors ${
                                                    active
                                                        ? 'bg-graphite font-medium text-gold'
                                                        : 'text-ivory/85 hover:bg-graphite/70 hover:text-ivory'
                                                }`}
                                            >
                                                <span className="truncate">
                                                    {collapsed
                                                        ? item.label
                                                              .slice(0, 2)
                                                              .toUpperCase()
                                                        : item.label}
                                                </span>
                                            </Link>
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>
                    ))}
                </nav>

                <div className="shrink-0 border-t border-graphite p-3">
                    <button
                        type="button"
                        onClick={handleLogout}
                        className="flex w-full items-center gap-2 rounded px-2.5 py-2 text-left text-sm text-silver hover:bg-graphite hover:text-ivory"
                    >
                        <LogOut className="h-4 w-4 shrink-0" />
                        {!collapsed && <span>Sign Out</span>}
                    </button>
                </div>
            </aside>
        </>
    );
}
