import { router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type MenuItemDraft = {
    client_id: string;
    parent_client_id: string | null;
    label: string;
    link_type: string;
    linkable_type: string | null;
    linkable_id: number | null;
    url: string | null;
    icon_key: string | null;
    target: '_self' | '_blank';
    sort_order: number;
    is_enabled: boolean;
};

type MenuDto = {
    id: number;
    name: string;
    menu_key: string;
    location: string;
    is_active: boolean;
    has_unpublished_changes: boolean;
    published_at: string | null;
    live_items: MenuItemDraft[];
    working_items: MenuItemDraft[];
};

type TargetOption = {
    id: number;
    title: string;
    slug: string;
    status?: string;
    is_dedicated_film?: boolean;
};

export default function NavigationSettingsPage({
    menus,
    targets,
}: {
    menus: MenuDto[];
    targets: {
        pages: TargetOption[];
        services: TargetOption[];
        industries: TargetOption[];
        portfolioProjects: TargetOption[];
    };
}) {
    const canEdit = useAdminPermissions().has('navigation.update');
    const [activeMenuId, setActiveMenuId] = useState<number>(menus[0]?.id ?? 0);

    const activeMenu = menus.find((m) => m.id === activeMenuId) ?? menus[0];
    const [draftItemsByMenu, setDraftItemsByMenu] = useState<
        Record<number, MenuItemDraft[]>
    >(() => {
        const init: Record<number, MenuItemDraft[]> = {};
        for (const m of menus) {
            init[m.id] = m.working_items;
        }
        return init;
    });

    if (!activeMenu) {
        return (
            <AdminShell title="Navigation Menus">
                <p className="text-sm text-muted-foreground">No menus found.</p>
            </AdminShell>
        );
    }

    const items = draftItemsByMenu[activeMenu.id] ?? activeMenu.working_items;

    const setItems = (next: MenuItemDraft[]) => {
        setDraftItemsByMenu((prev) => ({
            ...prev,
            [activeMenu.id]: next.map((item, idx) => ({
                ...item,
                sort_order: idx + 1,
            })),
        }));
    };

    const addItem = () => {
        setItems([
            ...items,
            {
                client_id: `new-${Date.now()}`,
                parent_client_id: null,
                label: 'New Link',
                link_type: 'internal_page',
                linkable_type: 'page',
                linkable_id: targets.pages[0]?.id ?? null,
                url: null,
                icon_key: null,
                target: '_self',
                sort_order: items.length + 1,
                is_enabled: true,
            },
        ]);
    };

    const move = (index: number, delta: -1 | 1) => {
        const target = index + delta;
        if (target < 0 || target >= items.length) {
            return;
        }
        const clone = [...items];
        const [picked] = clone.splice(index, 1);
        clone.splice(target, 0, picked);
        setItems(clone);
    };

    const updateRow = (index: number, patch: Partial<MenuItemDraft>) => {
        setItems(
            items.map((item, idx) =>
                idx === index ? { ...item, ...patch } : item,
            ),
        );
    };

    const saveDraft = () => {
        router.patch(`/admin/settings/navigation/${activeMenu.id}/draft`, {
            items,
        });
    };

    const publishMenu = () => {
        router.post(`/admin/settings/navigation/${activeMenu.id}/publish`);
    };

    const discardDraft = () => {
        router.post(`/admin/settings/navigation/${activeMenu.id}/discard`);
    };

    const targetListFor = (linkType: string): TargetOption[] => {
        switch (linkType) {
            case 'internal_page':
                return targets.pages;
            case 'service':
                return targets.services;
            case 'industry':
                return targets.industries;
            case 'portfolio_project':
                return targets.portfolioProjects;
            default:
                return [];
        }
    };

    return (
        <AdminShell
            title="Navigation & Menu Architecture"
            subtitle="Edit working menu items safely with draft isolation, entity slug tracking, and atomic publication."
            breadcrumbs={[{ label: 'Navigation Menus' }]}
        >
            <div className="space-y-6">
                <div className="flex flex-wrap gap-2 border-b border-border pb-3">
                    {menus.map((menu) => (
                        <button
                            key={menu.id}
                            type="button"
                            onClick={() => setActiveMenuId(menu.id)}
                            className={`flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition-colors ${
                                activeMenu.id === menu.id
                                    ? 'bg-obsidian text-ivory shadow-sm'
                                    : 'border border-border bg-card text-obsidian hover:bg-muted'
                            }`}
                        >
                            <span>{menu.name}</span>
                            {menu.has_unpublished_changes ? (
                                <span className="h-2 w-2 rounded-full bg-amber-400" />
                            ) : null}
                        </button>
                    ))}
                </div>

                <div className="rounded-xl border border-border bg-card p-6">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
                        <div className="space-y-1">
                            <div className="flex items-center gap-2">
                                <h2 className="font-display text-base font-semibold text-obsidian">
                                    {activeMenu.name} ({activeMenu.location})
                                </h2>
                                <StatusBadge
                                    value={
                                        activeMenu.has_unpublished_changes
                                            ? 'draft'
                                            : 'published'
                                    }
                                />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Working edits stay private until published.
                                Unpublished entity destinations remain hidden
                                automatically from public menus.
                            </p>
                        </div>

                        {canEdit ? (
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={addItem}
                                >
                                    <Plus className="mr-1 h-3.5 w-3.5" />
                                    Add Item
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={saveDraft}
                                >
                                    Save Working Draft
                                </Button>
                                {activeMenu.has_unpublished_changes ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={discardDraft}
                                    >
                                        Discard Draft
                                    </Button>
                                ) : null}
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={publishMenu}
                                >
                                    Publish Live Menu
                                </Button>
                            </div>
                        ) : null}
                    </div>

                    <div className="mt-4 space-y-3">
                        {items.map((item, idx) => {
                            const entityOptions = targetListFor(item.link_type);
                            const parentCandidates = items.filter(
                                (p) =>
                                    p.client_id !== item.client_id &&
                                    p.parent_client_id === null,
                            );

                            return (
                                <div
                                    key={item.client_id}
                                    className="grid gap-3 rounded-lg border border-border bg-background p-3.5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,2.2fr)_minmax(0,1.3fr)_auto] lg:items-center"
                                >
                                    <div className="min-w-0">
                                        <Input
                                            value={item.label}
                                            disabled={!canEdit}
                                            aria-label="Menu label"
                                            onChange={(e) =>
                                                updateRow(idx, {
                                                    label: e.target.value,
                                                })
                                            }
                                        />
                                    </div>
                                    <div className="min-w-0">
                                        <select
                                            value={item.link_type}
                                            disabled={!canEdit}
                                            onChange={(e) => {
                                                const lt = e.target.value;
                                                const list = targetListFor(lt);
                                                updateRow(idx, {
                                                    link_type: lt,
                                                    linkable_id:
                                                        list[0]?.id ?? null,
                                                    url:
                                                        lt === 'internal_url'
                                                            ? '/'
                                                            : lt ===
                                                                'external_url'
                                                              ? 'https://'
                                                              : null,
                                                });
                                            }}
                                            className="h-10 w-full rounded-md border border-input bg-card px-2 text-xs"
                                        >
                                            <option value="internal_page">
                                                CMS Page
                                            </option>
                                            <option value="service">
                                                Service
                                            </option>
                                            <option value="industry">
                                                Industry
                                            </option>
                                            <option value="portfolio_project">
                                                Portfolio Project
                                            </option>
                                            <option value="internal_url">
                                                Internal / Path / Anchor
                                            </option>
                                            <option value="external_url">
                                                External HTTPS URL
                                            </option>
                                        </select>
                                    </div>
                                    <div className="min-w-0">
                                        {entityOptions.length > 0 ? (
                                            <select
                                                value={item.linkable_id ?? ''}
                                                disabled={!canEdit}
                                                onChange={(e) =>
                                                    updateRow(idx, {
                                                        linkable_id: Number(
                                                            e.target.value,
                                                        ),
                                                    })
                                                }
                                                className="h-10 w-full rounded-md border border-input bg-card px-2 text-xs"
                                            >
                                                {entityOptions.map((opt) => (
                                                    <option
                                                        key={opt.id}
                                                        value={opt.id}
                                                    >
                                                        {opt.title}
                                                        {opt.is_dedicated_film
                                                            ? ' (/film-promotions)'
                                                            : ''}
                                                    </option>
                                                ))}
                                            </select>
                                        ) : (
                                            <Input
                                                value={item.url ?? ''}
                                                disabled={!canEdit}
                                                placeholder={
                                                    item.link_type ===
                                                    'external_url'
                                                        ? 'https://...'
                                                        : '/contact'
                                                }
                                                onChange={(e) =>
                                                    updateRow(idx, {
                                                        url: e.target.value,
                                                    })
                                                }
                                            />
                                        )}
                                    </div>
                                    <div className="min-w-0">
                                        <select
                                            value={item.parent_client_id ?? ''}
                                            disabled={!canEdit}
                                            onChange={(e) =>
                                                updateRow(idx, {
                                                    parent_client_id:
                                                        e.target.value || null,
                                                })
                                            }
                                            className="h-10 w-full rounded-md border border-input bg-card px-2 text-xs"
                                        >
                                            <option value="">Top Level</option>
                                            {parentCandidates.map((p) => (
                                                <option
                                                    key={p.client_id}
                                                    value={p.client_id}
                                                >
                                                    Under: {p.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="flex shrink-0 items-center justify-end gap-1">
                                        <label className="mr-2 flex items-center gap-1 text-[11px]">
                                            <input
                                                type="checkbox"
                                                checked={item.is_enabled}
                                                disabled={!canEdit}
                                                onChange={(e) =>
                                                    updateRow(idx, {
                                                        is_enabled:
                                                            e.target.checked,
                                                    })
                                                }
                                            />
                                            On
                                        </label>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            disabled={!canEdit || idx === 0}
                                            aria-label="Move item up"
                                            onClick={() => move(idx, -1)}
                                        >
                                            <ArrowUp className="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            disabled={
                                                !canEdit ||
                                                idx === items.length - 1
                                            }
                                            aria-label="Move item down"
                                            onClick={() => move(idx, 1)}
                                        >
                                            <ArrowDown className="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            disabled={!canEdit}
                                            aria-label="Remove item"
                                            onClick={() =>
                                                setItems(
                                                    items.filter(
                                                        (_, i) => i !== idx,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 className="h-3.5 w-3.5 text-error" />
                                        </Button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </AdminShell>
    );
}
