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

type IndustryRow = {
    id: number;
    name: string;
    slug: string;
    is_featured: boolean;
    sort_order: number;
    status: string;
    has_unpublished_changes: boolean;
    services_count: number;
    projects_count: number;
    faqs_count: number;
};

export default function IndustriesIndex({
    industries,
    filters,
}: {
    industries: Paginated<IndustryRow>;
    filters: { search: string; status: string };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [showCreate, setShowCreate] = useState(false);

    const createForm = useForm({
        name: '',
        slug: '',
        short_description: '',
        sort_order: 0,
    });

    return (
        <AdminShell
            title="Industries"
            subtitle="Manage the six approved Visual Vibe Media industry verticals and service relationships."
            breadcrumbs={[{ label: 'Industries' }]}
            actions={
                <Can permission="industries.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Industry'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/industries', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    createForm.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Industry Name"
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
                                Create Industry
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/industries',
                            { search, status },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search industry..."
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
                    <table className="w-full min-w-[740px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Order</th>
                                <th className="px-4 py-3">Industry</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Relationships</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {industries.data.map((ind) => (
                                <tr
                                    key={ind.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {ind.sort_order}
                                    </td>
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/industries/${ind.id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {ind.name}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            <code>/industries/{ind.slug}</code>
                                        </p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge value={ind.status} />
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {ind.services_count} services •{' '}
                                        {ind.projects_count} proj •{' '}
                                        {ind.faqs_count} FAQ
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/industries/${ind.id}`}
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
                                                    href={`/admin/revisions/industry/${ind.id}`}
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

                <Pagination data={industries} />
            </div>
        </AdminShell>
    );
}
