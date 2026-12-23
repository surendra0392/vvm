import { router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState } from 'react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Pagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { Paginated } from '@/types/admin';

type RedirectRow = {
    id: number;
    source_path: string;
    destination: string;
    status_code: number;
    description: string | null;
    is_active: boolean;
    hit_count: number;
    last_hit_at: string | null;
};

export default function RedirectsPage({
    redirects,
    chains,
    reservedPrefixes,
    filters,
}: {
    redirects: Paginated<RedirectRow>;
    chains: Array<{
        source_path: string;
        intermediate: string;
        final_destination: string;
    }>;
    reservedPrefixes: string[];
    filters: { search: string; status: string };
}) {
    const perms = useAdminPermissions();
    const canCreate = perms.has('redirects.create');
    const canUpdate = perms.has('redirects.update');
    const canDelete = perms.has('redirects.delete');

    const [search, setSearch] = useState(filters.search);
    const form = useForm({
        source_path: '',
        destination: '',
        status_code: 301,
        description: '',
        is_active: true,
    });

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/admin/seo/redirects', {
            onSuccess: () => form.reset(),
        });
    };

    const toggleActive = (row: RedirectRow) => {
        router.patch(`/admin/seo/redirects/${row.id}`, {
            source_path: row.source_path,
            destination: row.destination,
            status_code: row.status_code,
            description: row.description,
            is_active: !row.is_active,
        });
    };

    const removeRedirect = (row: RedirectRow) => {
        if (window.confirm(`Delete redirect ${row.source_path}?`)) {
            router.delete(`/admin/seo/redirects/${row.id}`);
        }
    };

    const runSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/seo/redirects',
            { search },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="URL Redirect Management"
            subtitle="Manage 301 permanent and 302 temporary redirects with automatic loop prevention and protected route safeguards."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Redirects' },
            ]}
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <div className="space-y-5 lg:col-span-8">
                    {chains.length > 0 ? (
                        <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
                            <p className="font-semibold">
                                Redirect Chains Detected ({chains.length})
                            </p>
                            <ul className="mt-2 list-disc space-y-1 pl-4">
                                {chains.map((c) => (
                                    <li key={c.source_path}>
                                        {c.source_path} → {c.intermediate} →{' '}
                                        {c.final_destination}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : null}

                    <form
                        onSubmit={runSearch}
                        className="flex gap-2 rounded-xl border border-border bg-card p-3"
                    >
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Filter source path, destination, or reason..."
                        />
                        <Button type="submit" variant="outline">
                            Search
                        </Button>
                    </form>

                    <div className="overflow-x-auto rounded-xl border border-border bg-card">
                        <table className="w-full text-left text-xs">
                            <thead className="border-b border-border bg-muted/40 uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Source</th>
                                    <th className="px-4 py-3">Destination</th>
                                    <th className="px-4 py-3">Code</th>
                                    <th className="px-4 py-3">Hits</th>
                                    <th className="px-4 py-3">State</th>
                                    <th className="px-4 py-3 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {redirects.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-6 text-center text-muted-foreground"
                                        >
                                            No configured redirects yet.
                                        </td>
                                    </tr>
                                ) : (
                                    redirects.data.map((row) => (
                                        <tr key={row.id}>
                                            <td className="px-4 py-3 font-mono font-medium text-obsidian">
                                                {row.source_path}
                                                {row.description ? (
                                                    <span className="mt-0.5 block font-sans text-[11px] font-normal text-muted-foreground">
                                                        {row.description}
                                                    </span>
                                                ) : null}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-obsidian">
                                                {row.destination}
                                            </td>
                                            <td className="px-4 py-3 font-semibold">
                                                {row.status_code}
                                            </td>
                                            <td className="px-4 py-3">
                                                {row.hit_count}
                                            </td>
                                            <td className="px-4 py-3">
                                                <StatusBadge
                                                    value={
                                                        row.is_active
                                                            ? 'active'
                                                            : 'inactive'
                                                    }
                                                />
                                            </td>
                                            <td className="space-x-2 px-4 py-3 text-right">
                                                {canUpdate ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            toggleActive(row)
                                                        }
                                                    >
                                                        {row.is_active
                                                            ? 'Disable'
                                                            : 'Enable'}
                                                    </Button>
                                                ) : null}
                                                {canDelete ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        aria-label={`Delete ${row.source_path}`}
                                                        onClick={() =>
                                                            removeRedirect(row)
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4 text-error" />
                                                    </Button>
                                                ) : null}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination data={redirects} />
                </div>

                <div className="space-y-4 lg:col-span-4">
                    {canCreate ? (
                        <form
                            onSubmit={submitCreate}
                            className="space-y-4 rounded-xl border border-border bg-card p-6"
                        >
                            <h2 className="font-display text-base font-semibold text-obsidian">
                                Add Redirect
                            </h2>
                            <Field
                                label="Source Path"
                                value={form.data.source_path}
                                onChange={(e) =>
                                    form.setData('source_path', e.target.value)
                                }
                                placeholder="/legacy-page"
                                error={form.errors.source_path}
                            />
                            <Field
                                label="Destination Path"
                                value={form.data.destination}
                                onChange={(e) =>
                                    form.setData('destination', e.target.value)
                                }
                                placeholder="/services/digital-marketing"
                                error={form.errors.destination}
                            />
                            <div className="grid gap-1.5">
                                <Label htmlFor="redirect-code">
                                    Redirect Status
                                </Label>
                                <select
                                    id="redirect-code"
                                    value={form.data.status_code}
                                    onChange={(e) =>
                                        form.setData(
                                            'status_code',
                                            Number(e.target.value),
                                        )
                                    }
                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value={301}>
                                        301 — Permanent Redirect
                                    </option>
                                    <option value={302}>
                                        302 — Temporary Redirect
                                    </option>
                                </select>
                            </div>
                            <Field
                                label="Reason / Note"
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                placeholder="e.g. Campaign URL consolidation"
                                error={form.errors.description}
                            />
                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="w-full"
                            >
                                Create Redirect
                            </Button>
                        </form>
                    ) : null}

                    <div className="rounded-xl border border-border bg-card p-5 text-xs text-muted-foreground">
                        <p className="font-semibold text-obsidian">
                            Protected System Prefixes
                        </p>
                        <p className="mt-1">
                            Cannot be shadowed by redirects:{' '}
                            <span className="font-mono">
                                {reservedPrefixes.join(', ')}
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </AdminShell>
    );
}
