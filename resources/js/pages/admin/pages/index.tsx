import { Link, router, useForm } from '@inertiajs/react';
import { Eye, History, Layers, Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type PageRow = {
    id: number;
    title: string;
    slug: string;
    page_type: string;
    template_key: string;
    status: string;
    is_core: boolean;
    has_unpublished_changes: boolean;
    published_at: string | null;
    sections_count: number;
    revisions_count: number;
    updated_at: string | null;
};

export default function PagesIndex({
    pages,
    filters,
    pageTypes,
    statuses,
}: {
    pages: Paginated<PageRow>;
    filters: { search: string; status: string; page_type: string };
    pageTypes: string[];
    statuses: string[];
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [pageType, setPageType] = useState(filters.page_type);
    const [showCreate, setShowCreate] = useState(false);

    const createForm = useForm({
        title: '',
        slug: '',
        internal_name: '',
        page_type: 'custom',
        template_key: 'custom-standard',
        excerpt: '',
    });

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/pages',
            { search, status, page_type: pageType },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="Website Pages CMS"
            subtitle="Manage core system pages, legal documents, and custom CMS pages with full revision isolation."
            breadcrumbs={[{ label: 'Pages CMS' }]}
            actions={
                <Can permission="pages.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={15} aria-hidden />
                        {showCreate ? 'Close Form' : 'New Custom Page'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/pages', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    createForm.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Create Custom or Legal Page
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Page Title"
                                required
                                value={createForm.data.title}
                                error={createForm.errors.title}
                                onChange={(e) =>
                                    createForm.setData('title', e.target.value)
                                }
                            />
                            <Field
                                label="URL Slug (optional)"
                                value={createForm.data.slug}
                                error={createForm.errors.slug}
                                placeholder="e.g. brand-campaigns"
                                onChange={(e) =>
                                    createForm.setData('slug', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="new-page-type">Page Type</Label>
                                <select
                                    id="new-page-type"
                                    value={createForm.data.page_type}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'page_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="custom">Custom Page</option>
                                    <option value="legal">Legal Page</option>
                                </select>
                            </div>
                            <Field
                                label="Template Key"
                                required
                                value={createForm.data.template_key}
                                error={createForm.errors.template_key}
                                onChange={(e) =>
                                    createForm.setData(
                                        'template_key',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <Field
                            label="Excerpt / Summary"
                            value={createForm.data.excerpt}
                            onChange={(e) =>
                                createForm.setData('excerpt', e.target.value)
                            }
                        />
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowCreate(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                Create Draft Page
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={applyFilters}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search page title or slug..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        aria-label="Filter by status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All statuses</option>
                        {statuses.map((s) => (
                            <option key={s} value={s}>
                                {s}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Filter by page type"
                        value={pageType}
                        onChange={(e) => setPageType(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All page types</option>
                        {pageTypes.map((t) => (
                            <option key={t} value={t}>
                                {t}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[820px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Page</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Structure</th>
                                <th className="px-4 py-3">Updated</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {pages.data.map((page) => (
                                <tr
                                    key={page.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/pages/${page.id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {page.title}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            <code>/{page.slug}</code>
                                            {page.is_core
                                                ? ' • Protected core page'
                                                : ''}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs capitalize">
                                        {page.page_type.replace(/-/g, ' ')}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <StatusBadge value={page.status} />
                                            {page.has_unpublished_changes ? (
                                                <span className="rounded bg-warning/15 px-1.5 py-0.5 text-[11px] font-medium text-warning">
                                                    Unpublished edits
                                                </span>
                                            ) : null}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {page.sections_count} sections •{' '}
                                        {page.revisions_count} rev
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        <AdminDate value={page.updated_at} />
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap justify-end gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/pages/${page.id}`}
                                                >
                                                    Edit
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/pages/${page.id}/sections`}
                                                >
                                                    <Layers
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Sections
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/pages/${page.id}/preview`}
                                                >
                                                    <Eye
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Preview
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/revisions/page/${page.id}`}
                                                >
                                                    <History
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Revisions
                                                </Link>
                                            </Button>
                                            {!page.is_core ? (
                                                <Can permission="pages.delete">
                                                    <ConfirmAction
                                                        label="Delete"
                                                        message={`Delete custom page "${page.title}"?`}
                                                        onConfirm={() =>
                                                            router.delete(
                                                                `/admin/pages/${page.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </Can>
                                            ) : null}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination data={pages} />
            </div>
        </AdminShell>
    );
}
