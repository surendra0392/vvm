import { Link, useForm } from '@inertiajs/react';
import { Layers } from 'lucide-react';
import EditorialWorkflowBar from '@/components/admin/editorial-workflow-bar';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { EditorialContext, MediaAssignmentView } from '@/types/admin';

type PageDetail = {
    id: number;
    title: string;
    slug: string;
    internal_name: string | null;
    page_type: string;
    template_key: string;
    excerpt: string | null;
    status: string;
    is_core: boolean;
    lock_version: number;
    has_unpublished_changes: boolean;
    sections: Array<{
        id: number;
        section_key: string;
        section_type: string;
        internal_label: string;
        heading: string | null;
        is_enabled: boolean;
        items: Array<{ id: number }>;
    }>;
    media_assignments: MediaAssignmentView[];
    faq_ids: number[];
    testimonial_ids: number[];
    seo: {
        meta_title: string | null;
        meta_description: string | null;
        canonical_url: string | null;
        og_title: string | null;
        og_description: string | null;
        robots_index: boolean;
        robots_follow: boolean;
        include_in_sitemap: boolean;
    } | null;
};

export default function PageShow({
    page,
    editorial,
    options,
}: {
    page: PageDetail;
    editorial: EditorialContext;
    options: {
        faqs: Array<{ id: number; question: string; status: string }>;
        testimonials: Array<{
            id: number;
            author_name: string;
            organization_name: string | null;
            approval_status: string;
            status: string;
        }>;
    };
}) {
    const canEdit = useAdminPermissions().has('pages.update');

    const form = useForm({
        title: page.title,
        slug: page.slug,
        internal_name: page.internal_name ?? '',
        template_key: page.template_key,
        excerpt: page.excerpt ?? '',
        lock_version: page.lock_version,
        faq_ids: page.faq_ids,
        testimonial_ids: page.testimonial_ids,
        seo: {
            meta_title: page.seo?.meta_title ?? '',
            meta_description: page.seo?.meta_description ?? '',
            canonical_url: page.seo?.canonical_url ?? '',
            og_title: page.seo?.og_title ?? '',
            og_description: page.seo?.og_description ?? '',
            robots_index: page.seo?.robots_index ?? false,
            robots_follow: page.seo?.robots_follow ?? false,
            include_in_sitemap: page.seo?.include_in_sitemap ?? false,
        },
    });

    const toggleId = (list: number[], id: number) =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    return (
        <AdminShell
            title={page.title}
            subtitle={`/${page.slug} • ${page.page_type.replace(/-/g, ' ')} page`}
            breadcrumbs={[
                { label: 'Pages CMS', href: '/admin/pages' },
                { label: page.title },
            ]}
            actions={
                <Button size="sm" variant="secondary" asChild>
                    <Link href={`/admin/pages/${page.id}/sections`}>
                        <Layers size={14} aria-hidden />
                        Manage Structured Sections ({page.sections.length})
                    </Link>
                </Button>
            }
        >
            <div className="space-y-6">
                <EditorialWorkflowBar
                    editorial={editorial}
                    previewUrl={`/admin/pages/${page.id}/preview`}
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/pages/${page.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-6"
                >
                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Page Working Draft Details
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Page Title"
                                required
                                disabled={!canEdit}
                                value={form.data.title}
                                error={form.errors.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            <Field
                                label={
                                    page.is_core
                                        ? 'URL Slug (Protected Core Page)'
                                        : 'URL Slug'
                                }
                                required
                                disabled={!canEdit || page.is_core}
                                value={form.data.slug}
                                error={form.errors.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                            />
                            <Field
                                label="Internal Name"
                                disabled={!canEdit}
                                value={form.data.internal_name}
                                onChange={(e) =>
                                    form.setData(
                                        'internal_name',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Template Key"
                                required
                                disabled={!canEdit}
                                value={form.data.template_key}
                                error={form.errors.template_key}
                                onChange={(e) =>
                                    form.setData('template_key', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="page-excerpt">
                                Excerpt / Intro Summary
                            </Label>
                            <textarea
                                id="page-excerpt"
                                rows={3}
                                disabled={!canEdit}
                                value={form.data.excerpt}
                                onChange={(e) =>
                                    form.setData('excerpt', e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background p-3 text-sm"
                            />
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Curated FAQs & Social Proof
                        </h2>
                        <div className="grid gap-6 md:grid-cols-2">
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-semibold text-obsidian">
                                    Assigned FAQs ({form.data.faq_ids.length})
                                </legend>
                                <div className="max-h-56 space-y-1.5 overflow-y-auto rounded-lg border border-border bg-background p-3">
                                    {options.faqs.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            No FAQs available yet.
                                        </p>
                                    ) : (
                                        options.faqs.map((f) => (
                                            <label
                                                key={f.id}
                                                className="flex items-start gap-2 text-xs"
                                            >
                                                <input
                                                    type="checkbox"
                                                    disabled={!canEdit}
                                                    checked={form.data.faq_ids.includes(
                                                        f.id,
                                                    )}
                                                    onChange={() =>
                                                        form.setData(
                                                            'faq_ids',
                                                            toggleId(
                                                                form.data
                                                                    .faq_ids,
                                                                f.id,
                                                            ),
                                                        )
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span className="flex-1">
                                                    {f.question}
                                                </span>
                                                <StatusBadge value={f.status} />
                                            </label>
                                        ))
                                    )}
                                </div>
                            </fieldset>

                            <fieldset className="space-y-2">
                                <legend className="text-sm font-semibold text-obsidian">
                                    Assigned Testimonials (
                                    {form.data.testimonial_ids.length})
                                </legend>
                                <div className="max-h-56 space-y-1.5 overflow-y-auto rounded-lg border border-border bg-background p-3">
                                    {options.testimonials.length === 0 ? (
                                        <p className="text-xs text-muted-foreground">
                                            No testimonials recorded yet.
                                        </p>
                                    ) : (
                                        options.testimonials.map((t) => (
                                            <label
                                                key={t.id}
                                                className="flex items-start gap-2 text-xs"
                                            >
                                                <input
                                                    type="checkbox"
                                                    disabled={!canEdit}
                                                    checked={form.data.testimonial_ids.includes(
                                                        t.id,
                                                    )}
                                                    onChange={() =>
                                                        form.setData(
                                                            'testimonial_ids',
                                                            toggleId(
                                                                form.data
                                                                    .testimonial_ids,
                                                                t.id,
                                                            ),
                                                        )
                                                    }
                                                    className="mt-0.5"
                                                />
                                                <span className="flex-1">
                                                    {t.author_name}
                                                    {t.organization_name
                                                        ? ` (${t.organization_name})`
                                                        : ''}
                                                </span>
                                                <StatusBadge
                                                    value={t.approval_status}
                                                />
                                            </label>
                                        ))
                                    )}
                                </div>
                            </fieldset>
                        </div>
                    </section>

                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Revision-Controlled SEO Metadata Foundation
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Meta Title"
                                disabled={!canEdit}
                                value={form.data.seo.meta_title}
                                onChange={(e) =>
                                    form.setData('seo', {
                                        ...form.data.seo,
                                        meta_title: e.target.value,
                                    })
                                }
                            />
                            <Field
                                label="Canonical URL"
                                disabled={!canEdit}
                                placeholder="https://visualvibemedia.in/..."
                                value={form.data.seo.canonical_url}
                                onChange={(e) =>
                                    form.setData('seo', {
                                        ...form.data.seo,
                                        canonical_url: e.target.value,
                                    })
                                }
                            />
                            <Field
                                label="Meta Description"
                                disabled={!canEdit}
                                value={form.data.seo.meta_description}
                                onChange={(e) =>
                                    form.setData('seo', {
                                        ...form.data.seo,
                                        meta_description: e.target.value,
                                    })
                                }
                            />
                            <Field
                                label="Open Graph Title"
                                disabled={!canEdit}
                                value={form.data.seo.og_title}
                                onChange={(e) =>
                                    form.setData('seo', {
                                        ...form.data.seo,
                                        og_title: e.target.value,
                                    })
                                }
                            />
                        </div>
                        <div className="flex flex-wrap gap-5 text-xs">
                            <label className="inline-flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    disabled={!canEdit}
                                    checked={form.data.seo.robots_index}
                                    onChange={(e) =>
                                        form.setData('seo', {
                                            ...form.data.seo,
                                            robots_index: e.target.checked,
                                        })
                                    }
                                />
                                Allow Search Indexing (published pages only)
                            </label>
                            <label className="inline-flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    disabled={!canEdit}
                                    checked={form.data.seo.robots_follow}
                                    onChange={(e) =>
                                        form.setData('seo', {
                                            ...form.data.seo,
                                            robots_follow: e.target.checked,
                                        })
                                    }
                                />
                                Allow Link Following
                            </label>
                            <label className="inline-flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    disabled={!canEdit}
                                    checked={form.data.seo.include_in_sitemap}
                                    onChange={(e) =>
                                        form.setData('seo', {
                                            ...form.data.seo,
                                            include_in_sitemap:
                                                e.target.checked,
                                        })
                                    }
                                />
                                Include in Sitemap (published only)
                            </label>
                        </div>
                    </section>

                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing
                                    ? 'Saving Working Draft...'
                                    : 'Save Working Draft'}
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Page Media Assignments
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-2">
                        <MediaAssignmentPicker
                            assignableType="page"
                            assignableId={page.id}
                            collectionKey="hero"
                            label="Page Hero Media"
                            assignments={page.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="page"
                            assignableId={page.id}
                            collectionKey="featured"
                            label="Featured / OG Preview Media"
                            assignments={page.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                    </div>
                </section>

                <section className="rounded-xl border border-border bg-card p-5">
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Structured Sections ({page.sections.length})
                        </h2>
                        <Button size="sm" variant="outline" asChild>
                            <Link href={`/admin/pages/${page.id}/sections`}>
                                Open Section Builder
                            </Link>
                        </Button>
                    </div>
                    {page.sections.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No sections yet. Open the section builder to add
                            hero slides, copy blocks, or CTAs.
                        </p>
                    ) : (
                        <div className="divide-y divide-border rounded-lg border border-border">
                            {page.sections.map((s) => (
                                <div
                                    key={s.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {s.internal_label}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            <code>{s.section_key}</code> •{' '}
                                            {s.section_type} • {s.items.length}{' '}
                                            items
                                        </p>
                                    </div>
                                    <StatusBadge
                                        value={
                                            s.is_enabled ? 'active' : 'inactive'
                                        }
                                    />
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AdminShell>
    );
}
