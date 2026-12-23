import { Link, router, useForm } from '@inertiajs/react';
import { History, Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type ServiceRow = {
    id: number;
    name: string;
    slug: string;
    destination_type: string;
    destination_url: string | null;
    is_featured: boolean;
    sort_order: number;
    status: string;
    has_unpublished_changes: boolean;
    industries_count: number;
    faqs_count: number;
    projects_count: number;
};

export default function ServicesIndex({
    services,
    filters,
}: {
    services: Paginated<ServiceRow>;
    filters: { search: string; status: string };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [showCreate, setShowCreate] = useState(false);

    const createForm = useForm({
        name: '',
        slug: '',
        short_description: '',
        is_featured: false,
        sort_order: 0,
    });

    return (
        <AdminShell
            title="Services"
            subtitle="Manage the nine approved Visual Vibe Media services, canonical destinations, and relationships."
            breadcrumbs={[{ label: 'Services' }]}
            actions={
                <Can permission="services.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Service'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/services', {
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
                            Create Service Draft
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Service Name"
                                required
                                value={createForm.data.name}
                                error={createForm.errors.name}
                                onChange={(e) =>
                                    createForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Slug (optional)"
                                value={createForm.data.slug}
                                error={createForm.errors.slug}
                                onChange={(e) =>
                                    createForm.setData('slug', e.target.value)
                                }
                            />
                        </div>
                        <Field
                            label="Short Description"
                            value={createForm.data.short_description}
                            onChange={(e) =>
                                createForm.setData(
                                    'short_description',
                                    e.target.value,
                                )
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
                                Create Service
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/services',
                            { search, status },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search service name or slug..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Order</th>
                                <th className="px-4 py-3">Service</th>
                                <th className="px-4 py-3">
                                    Canonical Destination
                                </th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Relationships</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {services.data.map((s) => (
                                <tr
                                    key={s.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {s.sort_order}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/services/${s.id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {s.name}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            <code>{s.slug}</code>
                                            {s.is_featured ? ' • Featured' : ''}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        <code>
                                            {s.destination_type ===
                                            'dedicated_page'
                                                ? (s.destination_url ??
                                                  '/film-promotions')
                                                : `/services/${s.slug}`}
                                        </code>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <StatusBadge value={s.status} />
                                            {s.has_unpublished_changes ? (
                                                <span className="rounded bg-warning/15 px-1.5 py-0.5 text-[11px] font-medium text-warning">
                                                    Unpublished edits
                                                </span>
                                            ) : null}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {s.industries_count} ind •{' '}
                                        {s.faqs_count} FAQ • {s.projects_count}{' '}
                                        proj
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/services/${s.id}`}
                                                >
                                                    Manage
                                                </Link>
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/revisions/service/${s.id}`}
                                                >
                                                    <History
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Rev
                                                </Link>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination data={services} />
            </div>
        </AdminShell>
    );
}
