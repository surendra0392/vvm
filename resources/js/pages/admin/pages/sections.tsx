import { Link, router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Copy, Eye, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import RichTextEditor from '@/components/admin/rich-text-editor';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssignmentView } from '@/types/admin';

type SectionItem = {
    id?: number;
    item_type: string;
    title: string;
    subtitle: string;
    description: string;
    body: string;
    icon_key: string;
    link_label: string;
    link_url: string;
    is_enabled: boolean;
    media_assignments?: MediaAssignmentView[];
};

type SectionData = {
    id: number;
    section_key: string;
    section_type: string;
    internal_label: string;
    eyebrow: string | null;
    heading: string | null;
    subheading: string | null;
    description: string | null;
    body: string | null;
    layout_variant: string | null;
    theme_variant: string;
    sort_order: number;
    is_enabled: boolean;
    lock_version: number;
    reusable_block_ids: number[];
    media_assignments: MediaAssignmentView[];
    items: Array<{
        id: number;
        item_type: string;
        title: string | null;
        subtitle: string | null;
        description: string | null;
        body: string | null;
        icon_key: string | null;
        link_label: string | null;
        link_url: string | null;
        is_enabled: boolean;
        media_assignments: MediaAssignmentView[];
    }>;
};

function SectionEditorCard({
    pageId,
    section,
    index,
    total,
    canEdit,
    options,
    onMove,
}: {
    pageId: number;
    section: SectionData;
    index: number;
    total: number;
    canEdit: boolean;
    options: {
        sectionTypes: string[];
        itemTypes: string[];
        themes: string[];
        reusableBlocks: Array<{
            id: number;
            name: string;
            block_key: string;
            status: string;
        }>;
    };
    onMove: (delta: number) => void;
}) {
    const [expanded, setExpanded] = useState(index === 0);

    const form = useForm({
        section_type: section.section_type,
        internal_label: section.internal_label,
        eyebrow: section.eyebrow ?? '',
        heading: section.heading ?? '',
        subheading: section.subheading ?? '',
        description: section.description ?? '',
        body: section.body ?? '',
        layout_variant: section.layout_variant ?? '',
        theme_variant: section.theme_variant,
        is_enabled: section.is_enabled,
        lock_version: section.lock_version,
        reusable_block_ids: section.reusable_block_ids,
        items: section.items.map<SectionItem>((i) => ({
            id: i.id,
            item_type: i.item_type,
            title: i.title ?? '',
            subtitle: i.subtitle ?? '',
            description: i.description ?? '',
            body: i.body ?? '',
            icon_key: i.icon_key ?? '',
            link_label: i.link_label ?? '',
            link_url: i.link_url ?? '',
            is_enabled: i.is_enabled,
            media_assignments: i.media_assignments,
        })),
    });

    const addItem = () => {
        form.setData('items', [
            ...form.data.items,
            {
                item_type: options.itemTypes[0] ?? 'card',
                title: '',
                subtitle: '',
                description: '',
                body: '',
                icon_key: '',
                link_label: '',
                link_url: '',
                is_enabled: true,
            },
        ]);
    };

    const updateItem = (idx: number, patch: Partial<SectionItem>) => {
        const next = [...form.data.items];
        next[idx] = { ...next[idx], ...patch };
        form.setData('items', next);
    };

    const removeItem = (idx: number) => {
        form.setData(
            'items',
            form.data.items.filter((_, i) => i !== idx),
        );
    };

    return (
        <article className="rounded-xl border border-border bg-card">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-4 py-3">
                <button
                    type="button"
                    onClick={() => setExpanded((v) => !v)}
                    className="min-w-0 flex-1 text-left"
                >
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="rounded bg-secondary px-2 py-0.5 text-xs font-semibold text-obsidian">
                            #{index + 1}
                        </span>
                        <span className="font-heading text-sm font-semibold text-obsidian">
                            {section.internal_label}
                        </span>
                        <code className="text-xs text-muted-foreground">
                            {section.section_key}
                        </code>
                        <StatusBadge
                            value={section.is_enabled ? 'active' : 'inactive'}
                        />
                    </div>
                </button>
                {canEdit ? (
                    <div className="flex flex-wrap items-center gap-1">
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            aria-label="Move section up"
                            disabled={index === 0}
                            onClick={() => onMove(-1)}
                        >
                            <ArrowUp size={14} aria-hidden />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            aria-label="Move section down"
                            disabled={index === total - 1}
                            onClick={() => onMove(1)}
                        >
                            <ArrowDown size={14} aria-hidden />
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    `/admin/pages/${pageId}/sections/${section.id}/duplicate`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Copy size={13} aria-hidden />
                            Duplicate
                        </Button>
                        <ConfirmAction
                            label="Delete"
                            message={`Delete section "${section.internal_label}" from the working draft?`}
                            onConfirm={() =>
                                router.delete(
                                    `/admin/pages/${pageId}/sections/${section.id}`,
                                    { preserveScroll: true },
                                )
                            }
                        />
                    </div>
                ) : null}
            </div>

            {expanded ? (
                <div className="space-y-5 p-5">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.patch(
                                `/admin/pages/${pageId}/sections/${section.id}`,
                                { preserveScroll: true },
                            );
                        }}
                        className="space-y-4"
                    >
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field
                                label="Internal Label"
                                required
                                disabled={!canEdit}
                                value={form.data.internal_label}
                                onChange={(e) =>
                                    form.setData(
                                        'internal_label',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Section Type</Label>
                                <select
                                    disabled={!canEdit}
                                    value={form.data.section_type}
                                    onChange={(e) =>
                                        form.setData(
                                            'section_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    {options.sectionTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Theme Variant</Label>
                                <select
                                    disabled={!canEdit}
                                    value={form.data.theme_variant}
                                    onChange={(e) =>
                                        form.setData(
                                            'theme_variant',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    {options.themes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Eyebrow"
                                disabled={!canEdit}
                                value={form.data.eyebrow}
                                onChange={(e) =>
                                    form.setData('eyebrow', e.target.value)
                                }
                            />
                            <Field
                                label="Heading"
                                disabled={!canEdit}
                                value={form.data.heading}
                                onChange={(e) =>
                                    form.setData('heading', e.target.value)
                                }
                            />
                            <Field
                                label="Subheading"
                                disabled={!canEdit}
                                value={form.data.subheading}
                                onChange={(e) =>
                                    form.setData('subheading', e.target.value)
                                }
                            />
                        </div>

                        <label className="inline-flex items-center gap-2 text-xs font-medium text-obsidian">
                            <input
                                type="checkbox"
                                disabled={!canEdit}
                                checked={form.data.is_enabled}
                                onChange={(e) =>
                                    form.setData('is_enabled', e.target.checked)
                                }
                            />
                            Section visible on published page
                        </label>

                        <RichTextEditor
                            label="Section Rich Content Body"
                            value={form.data.body}
                            disabled={!canEdit}
                            error={form.errors.body}
                            onChange={(html) => form.setData('body', html)}
                        />

                        {options.reusableBlocks.length > 0 ? (
                            <fieldset className="space-y-2">
                                <legend className="text-xs font-semibold text-obsidian">
                                    Linked Reusable Content Blocks
                                </legend>
                                <div className="flex flex-wrap gap-2">
                                    {options.reusableBlocks.map((b) => (
                                        <label
                                            key={b.id}
                                            className="inline-flex items-center gap-1.5 rounded border border-border bg-background px-2.5 py-1 text-xs"
                                        >
                                            <input
                                                type="checkbox"
                                                disabled={!canEdit}
                                                checked={form.data.reusable_block_ids.includes(
                                                    b.id,
                                                )}
                                                onChange={() => {
                                                    const has =
                                                        form.data.reusable_block_ids.includes(
                                                            b.id,
                                                        );
                                                    form.setData(
                                                        'reusable_block_ids',
                                                        has
                                                            ? form.data.reusable_block_ids.filter(
                                                                  (x) =>
                                                                      x !==
                                                                      b.id,
                                                              )
                                                            : [
                                                                  ...form.data
                                                                      .reusable_block_ids,
                                                                  b.id,
                                                              ],
                                                    );
                                                }}
                                            />
                                            <span>{b.name}</span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                        ) : null}

                        <div className="space-y-3 rounded-lg border border-border bg-background p-4">
                            <div className="flex items-center justify-between">
                                <h3 className="text-sm font-semibold text-obsidian">
                                    Repeatable Items / Hero Slides / CTAs (
                                    {form.data.items.length})
                                </h3>
                                {canEdit ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={addItem}
                                    >
                                        <Plus size={14} aria-hidden />
                                        Add Item
                                    </Button>
                                ) : null}
                            </div>

                            {form.data.items.map((item, idx) => (
                                <div
                                    key={item.id ?? `new-${idx}`}
                                    className="space-y-3 rounded-lg border border-border bg-card p-3"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="text-xs font-semibold text-obsidian">
                                            Item #{idx + 1}
                                        </span>
                                        {canEdit ? (
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                aria-label="Remove item"
                                                onClick={() => removeItem(idx)}
                                            >
                                                <Trash2
                                                    size={14}
                                                    aria-hidden
                                                    className="text-error"
                                                />
                                            </Button>
                                        ) : null}
                                    </div>
                                    <div className="grid gap-3 md:grid-cols-3">
                                        <div>
                                            <Label className="text-xs">
                                                Item Type
                                            </Label>
                                            <select
                                                disabled={!canEdit}
                                                value={item.item_type}
                                                onChange={(e) =>
                                                    updateItem(idx, {
                                                        item_type:
                                                            e.target.value,
                                                    })
                                                }
                                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-2 text-xs"
                                            >
                                                {options.itemTypes.map((t) => (
                                                    <option key={t} value={t}>
                                                        {t}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <Label className="text-xs">
                                                Title
                                            </Label>
                                            <Input
                                                disabled={!canEdit}
                                                value={item.title}
                                                onChange={(e) =>
                                                    updateItem(idx, {
                                                        title: e.target.value,
                                                    })
                                                }
                                                className="mt-1 h-9 bg-background text-xs"
                                            />
                                        </div>
                                        <div>
                                            <Label className="text-xs">
                                                Subtitle
                                            </Label>
                                            <Input
                                                disabled={!canEdit}
                                                value={item.subtitle}
                                                onChange={(e) =>
                                                    updateItem(idx, {
                                                        subtitle:
                                                            e.target.value,
                                                    })
                                                }
                                                className="mt-1 h-9 bg-background text-xs"
                                            />
                                        </div>
                                        <div>
                                            <Label className="text-xs">
                                                CTA Label
                                            </Label>
                                            <Input
                                                disabled={!canEdit}
                                                value={item.link_label}
                                                onChange={(e) =>
                                                    updateItem(idx, {
                                                        link_label:
                                                            e.target.value,
                                                    })
                                                }
                                                className="mt-1 h-9 bg-background text-xs"
                                            />
                                        </div>
                                        <div className="md:col-span-2">
                                            <Label className="text-xs">
                                                CTA Destination (/path,
                                                https://, #anchor, mailto:,
                                                tel:)
                                            </Label>
                                            <Input
                                                disabled={!canEdit}
                                                value={item.link_url}
                                                onChange={(e) =>
                                                    updateItem(idx, {
                                                        link_url:
                                                            e.target.value,
                                                    })
                                                }
                                                className="mt-1 h-9 bg-background text-xs"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <Label className="text-xs">
                                            Description
                                        </Label>
                                        <textarea
                                            rows={2}
                                            disabled={!canEdit}
                                            value={item.description}
                                            onChange={(e) =>
                                                updateItem(idx, {
                                                    description: e.target.value,
                                                })
                                            }
                                            className="mt-1 w-full rounded-md border border-input bg-background p-2 text-xs"
                                        />
                                    </div>
                                    {item.id ? (
                                        <MediaAssignmentPicker
                                            assignableType="page-section-item"
                                            assignableId={item.id}
                                            collectionKey="hero"
                                            label="Item / Hero Slide Image"
                                            assignments={
                                                item.media_assignments ?? []
                                            }
                                            visibilityFilter="public"
                                            mimePrefix="image/"
                                            readOnly={!canEdit}
                                        />
                                    ) : null}
                                </div>
                            ))}
                        </div>

                        {canEdit ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {form.processing
                                        ? 'Saving Section...'
                                        : 'Save Section Draft'}
                                </Button>
                            </div>
                        ) : null}
                    </form>

                    <div className="border-t border-border pt-4">
                        <MediaAssignmentPicker
                            assignableType="page-section"
                            assignableId={section.id}
                            collectionKey="background"
                            label="Section Background / Featured Media"
                            assignments={section.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                    </div>
                </div>
            ) : null}
        </article>
    );
}

export default function PageSectionsBuilder({
    page,
    options,
}: {
    page: {
        id: number;
        title: string;
        slug: string;
        lock_version: number;
        sections: SectionData[];
    };
    options: {
        sectionTypes: string[];
        itemTypes: string[];
        themes: string[];
        reusableBlocks: Array<{
            id: number;
            name: string;
            block_key: string;
            status: string;
        }>;
    };
}) {
    const perms = useAdminPermissions();
    const canEdit = perms.has('pages.update') || perms.has('sections.update');
    const [showAdd, setShowAdd] = useState(false);

    const addForm = useForm({
        section_key: '',
        section_type: options.sectionTypes[0] ?? 'custom_structured',
        internal_label: '',
        heading: '',
        theme_variant: 'default',
        lock_version: page.lock_version,
    });

    const moveSection = (index: number, delta: number) => {
        const target = index + delta;
        if (target < 0 || target >= page.sections.length) return;
        const ids = page.sections.map((s) => s.id);
        const [moved] = ids.splice(index, 1);
        ids.splice(target, 0, moved);
        router.patch(
            `/admin/pages/${page.id}/sections/reorder`,
            { section_ids: ids },
            { preserveScroll: true },
        );
    };

    return (
        <AdminShell
            title={`Sections: ${page.title}`}
            subtitle="Structured working-draft sections, hero slides, repeatable items, CTAs, and media assignments."
            breadcrumbs={[
                { label: 'Pages CMS', href: '/admin/pages' },
                { label: page.title, href: `/admin/pages/${page.id}` },
                { label: 'Sections' },
            ]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/admin/pages/${page.id}/preview`}>
                            <Eye size={14} aria-hidden />
                            Preview Draft
                        </Link>
                    </Button>
                    {canEdit ? (
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setShowAdd((v) => !v)}
                        >
                            <Plus size={14} aria-hidden />
                            {showAdd ? 'Close Form' : 'Add Section'}
                        </Button>
                    ) : null}
                </div>
            }
        >
            <div className="space-y-5">
                {showAdd ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            addForm.post(`/admin/pages/${page.id}/sections`, {
                                preserveScroll: true,
                                onSuccess: () => {
                                    addForm.reset();
                                    setShowAdd(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Add Structured Section
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Section Key (slug)"
                                required
                                placeholder="e.g. hero-slider, why-choose-us"
                                value={addForm.data.section_key}
                                error={addForm.errors.section_key}
                                onChange={(e) =>
                                    addForm.setData(
                                        'section_key',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Internal Label"
                                required
                                value={addForm.data.internal_label}
                                error={addForm.errors.internal_label}
                                onChange={(e) =>
                                    addForm.setData(
                                        'internal_label',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="new-sec-type">
                                    Section Type
                                </Label>
                                <select
                                    id="new-sec-type"
                                    value={addForm.data.section_type}
                                    onChange={(e) =>
                                        addForm.setData(
                                            'section_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    {options.sectionTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Heading"
                                value={addForm.data.heading}
                                onChange={(e) =>
                                    addForm.setData('heading', e.target.value)
                                }
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowAdd(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={addForm.processing}>
                                Add Section
                            </Button>
                        </div>
                    </form>
                ) : null}

                {page.sections.length === 0 ? (
                    <div className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">
                        This page has no structured sections yet.
                    </div>
                ) : (
                    <div className="space-y-4">
                        {page.sections.map((section, idx) => (
                            <SectionEditorCard
                                key={section.id}
                                pageId={page.id}
                                section={section}
                                index={idx}
                                total={page.sections.length}
                                canEdit={canEdit}
                                options={options}
                                onMove={(delta) => moveSection(idx, delta)}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AdminShell>
    );
}
