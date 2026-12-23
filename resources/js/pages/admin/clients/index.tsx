import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type ClientRow = {
    id: number;
    name: string;
    slug: string;
    industry_name: string | null;
    status: string;
    is_public: boolean;
    logo_approved: boolean;
    projects_count: number;
    campaigns_count: number;
    testimonials_count: number;
};

export default function ClientsIndex({
    clients,
    industries,
    filters,
}: {
    clients: Paginated<ClientRow>;
    industries: Array<{ id: number; name: string }>;
    filters: { search: string; status: string };
}) {
    const [search, setSearch] = useState(filters.search);
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        name: '',
        industry_id: '',
        website_url: '',
        location: '',
        status: 'active',
    });

    return (
        <AdminShell
            title="Clients"
            subtitle="Manage client records. New and CRM-converted clients always default to private until explicit logo publication approval."
            breadcrumbs={[{ label: 'Clients' }]}
            actions={
                <Can permission="clients.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Client'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/clients', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Client Name"
                                required
                                value={form.data.name}
                                error={form.errors.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Industry</Label>
                                <select
                                    value={form.data.industry_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'industry_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">None</option>
                                    {industries.map((i) => (
                                        <option key={i.id} value={i.id}>
                                            {i.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Website URL (HTTPS)"
                                value={form.data.website_url}
                                onChange={(e) =>
                                    form.setData('website_url', e.target.value)
                                }
                            />
                            <Field
                                label="Location"
                                value={form.data.location}
                                onChange={(e) =>
                                    form.setData('location', e.target.value)
                                }
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowCreate(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Create Private Client
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/clients',
                            { search },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search clients..."
                        className="max-w-sm bg-background"
                    />
                    <Button type="submit" size="sm">
                        Search
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[740px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Client</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">
                                    Public Logo Approval
                                </th>
                                <th className="px-4 py-3">Linked Records</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {clients.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No clients recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                clients.data.map((c) => (
                                    <tr key={c.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/clients/${c.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {c.name}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {c.industry_name ?? 'General'}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={c.status} />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={
                                                    c.is_public &&
                                                    c.logo_approved
                                                        ? 'approved'
                                                        : 'private'
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {c.projects_count} proj •{' '}
                                            {c.campaigns_count} camp •{' '}
                                            {c.testimonials_count} test
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/clients/${c.id}`}
                                                >
                                                    Manage
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={clients} />
            </div>
        </AdminShell>
    );
}
