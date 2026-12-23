import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Pagination } from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type InventoryRow = {
    id: number;
    entity_type: string;
    content_type: string;
    title: string;
    slug: string;
    canonical_path: string;
    status: string;
    is_published: boolean;
    effective_title: string;
    effective_description: string;
    has_explicit_title: boolean;
    has_explicit_description: boolean;
    has_social_image: boolean;
    robots_state: string;
    configured_sitemap: boolean;
    duplicate_title: boolean;
    redirect_conflict: boolean;
    published_at: string | null;
    edit_url: string;
};

export default function SeoInventory({
    inventory,
    filters,
}: {
    inventory: Paginated<InventoryRow>;
    filters: {
        search: string;
        type: string;
        status: string;
        issue: string;
    };
}) {
    const [search, setSearch] = useState(filters.search);
    const [type, setType] = useState(filters.type);
    const [status, setStatus] = useState(filters.status);
    const [issue, setIssue] = useState(filters.issue);

    const applyFilters = (e?: React.FormEvent) => {
        e?.preventDefault();
        router.get(
            '/admin/seo/inventory',
            { search, type, status, issue },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title="SEO Content Inventory"
            subtitle="Unified search-engine visibility, effective metadata, canonical destinations, and direct editor access."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Inventory' },
            ]}
        >
            <div className="space-y-5">
                <form
                    onSubmit={applyFilters}
                    className="grid gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)_minmax(0,0.9fr)_minmax(0,1.5fr)]"
                >
                    <div className="relative">
                        <Search className="absolute top-3 left-3 h-4 w-4 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search title, path, or meta title..."
                            className="pl-9"
                        />
                    </div>
                    <select
                        value={type}
                        onChange={(e) => setType(e.target.value)}
                        aria-label="Filter by content type"
                        className="h-10 min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All Content Types</option>
                        <option value="page">CMS Pages</option>
                        <option value="service">Services</option>
                        <option value="industry">Industries</option>
                        <option value="portfolio">Portfolio</option>
                        <option value="legal">Legal Pages</option>
                    </select>
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        aria-label="Filter by publication status"
                        className="h-10 min-w-0 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All Statuses</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="archived">Archived</option>
                    </select>
                    <div className="flex min-w-0 gap-2">
                        <select
                            value={issue}
                            onChange={(e) => setIssue(e.target.value)}
                            aria-label="Filter by SEO issue"
                            className="h-10 min-w-0 flex-1 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">All States</option>
                            <option value="missing_title">
                                Fallback Title
                            </option>
                            <option value="missing_description">
                                Missing Explicit Description
                            </option>
                            <option value="missing_image">
                                Missing OG Image
                            </option>
                            <option value="duplicate_title">
                                Duplicate Title
                            </option>
                        </select>
                        <Button type="submit">Filter</Button>
                    </div>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3">Content</th>
                                <th className="px-4 py-3">Canonical Path</th>
                                <th className="px-4 py-3">Effective Title</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">
                                    Indexing / Sitemap
                                </th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {inventory.data.map((row) => (
                                <tr key={`${row.entity_type}-${row.id}`}>
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-obsidian">
                                            {row.title}
                                        </p>
                                        <p className="text-xs text-muted-foreground uppercase">
                                            {row.content_type}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-obsidian">
                                        {row.canonical_path}
                                    </td>
                                    <td className="max-w-xs px-4 py-3">
                                        <p className="truncate text-xs font-medium text-obsidian">
                                            {row.effective_title}
                                        </p>
                                        <p className="text-[11px] text-muted-foreground">
                                            {row.has_explicit_title
                                                ? 'Explicit title'
                                                : 'Template / fallback'}{' '}
                                            ·{' '}
                                            {row.has_social_image
                                                ? 'OG image ready'
                                                : 'No OG image'}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge value={row.status} />
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        <span className="font-medium text-obsidian">
                                            {row.robots_state}
                                        </span>{' '}
                                        ·{' '}
                                        {row.configured_sitemap
                                            ? 'In sitemap (if published)'
                                            : 'Excluded'}
                                        {row.redirect_conflict ? (
                                            <span className="ml-2 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-800">
                                                Redirect Conflict
                                            </span>
                                        ) : null}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link href={row.edit_url}>
                                                Edit SEO
                                            </Link>
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination data={inventory} />
            </div>
        </AdminShell>
    );
}
