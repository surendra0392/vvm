import { Link, router } from '@inertiajs/react';
import { FolderOpen, Image as ImageIcon, Upload } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type AssetRow = {
    id: number;
    asset_key: string;
    title: string;
    original_filename: string;
    asset_category: string;
    asset_status: string;
    visibility: string;
    mime_type: string | null;
    width: number | null;
    height: number | null;
    conversion_status: string;
    is_canonical: boolean;
    canonical_slot: string | null;
    is_alternative_candidate: boolean;
    folder_name: string | null;
    assignments_count: number;
    has_file: boolean;
    thumbnail_url: string;
};

export default function MediaIndex({
    assets,
    summary,
    folders,
    categories,
    filters,
}: {
    assets: Paginated<AssetRow>;
    summary: {
        total: number;
        active: number;
        pending_import: number;
        public: number;
        private: number;
        canonical_mapped: number;
        alternative_candidates: number;
        conversions_ready: number;
        conversions_failed: number;
    };
    folders: Array<{
        id: number;
        name: string;
        slug: string;
        assets_count?: number;
    }>;
    categories: string[];
    filters: {
        search: string;
        category: string;
        status: string;
        visibility: string;
        folder_id: number | null;
        view: string;
    };
}) {
    const [search, setSearch] = useState(filters.search);
    const [category, setCategory] = useState(filters.category);
    const [status, setStatus] = useState(filters.status);
    const [visibility, setVisibility] = useState(filters.visibility);
    const [folderId, setFolderId] = useState(
        filters.folder_id ? String(filters.folder_id) : '',
    );

    const navigate = (nextView = filters.view) => {
        router.get(
            '/admin/media',
            {
                search,
                category,
                status,
                visibility,
                folder_id: folderId,
                view: nextView,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AdminShell
            title={
                filters.view === 'inventory'
                    ? 'Website Asset Inventory'
                    : filters.view === 'integrity'
                      ? 'Media Processing & Integrity'
                      : 'Media Library'
            }
            subtitle="Private-by-default source originals, WebP responsive conversions, and canonical website asset mappings."
            breadcrumbs={[{ label: 'Media Library' }]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/admin/media/folders">
                            <FolderOpen size={14} aria-hidden />
                            Folders
                        </Link>
                    </Button>
                    <Can permission="media.upload">
                        <Button size="sm" asChild>
                            <Link href="/admin/media/upload">
                                <Upload size={14} aria-hidden />
                                Upload Assets
                            </Link>
                        </Button>
                    </Can>
                </div>
            }
        >
            <div className="space-y-5">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Total Registered
                        </p>
                        <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                            {summary.total}
                        </p>
                        <p className="text-[11px] text-muted-foreground">
                            {summary.active} active • {summary.pending_import}{' '}
                            pending
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Visibility Split
                        </p>
                        <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                            {summary.public} / {summary.private}
                        </p>
                        <p className="text-[11px] text-muted-foreground">
                            Public / Private
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Canonical Slots Mapped
                        </p>
                        <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                            {summary.canonical_mapped}
                        </p>
                        <p className="text-[11px] text-muted-foreground">
                            Unambiguous slots
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Alternative Candidates
                        </p>
                        <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                            {summary.alternative_candidates}
                        </p>
                        <p className="text-[11px] text-muted-foreground">
                            Preserved for owner review
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            WebP Derivatives
                        </p>
                        <p className="mt-1 font-heading text-2xl font-bold text-obsidian">
                            {summary.conversions_ready}
                        </p>
                        <p className="text-[11px] text-muted-foreground">
                            {summary.conversions_failed} failed
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap gap-2">
                    {[
                        ['library', 'All Media Library'],
                        ['inventory', 'Canonical Inventory & Candidates'],
                        ['integrity', 'Pending / Failed Integrity'],
                    ].map(([key, label]) => (
                        <Button
                            key={key}
                            type="button"
                            size="sm"
                            variant={
                                filters.view === key ? 'default' : 'outline'
                            }
                            onClick={() => navigate(key)}
                        >
                            {label}
                        </Button>
                    ))}
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        navigate();
                    }}
                    className="grid gap-3 rounded-xl border border-border bg-card p-4 sm:grid-cols-2 lg:grid-cols-6"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search title, key, filename..."
                        className="h-9 bg-background text-xs lg:col-span-2"
                    />
                    <select
                        value={folderId}
                        onChange={(e) => setFolderId(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All folders</option>
                        {folders.map((f) => (
                            <option key={f.id} value={f.id}>
                                {f.name}
                            </option>
                        ))}
                    </select>
                    <select
                        value={category}
                        onChange={(e) => setCategory(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All categories</option>
                        {categories.map((c) => (
                            <option key={c} value={c}>
                                {c}
                            </option>
                        ))}
                    </select>
                    <select
                        value={visibility}
                        onChange={(e) => setVisibility(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All visibility</option>
                        <option value="public">Public</option>
                        <option value="private">Private</option>
                    </select>
                    <div className="flex gap-2">
                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="h-9 flex-1 rounded-md border border-input bg-background px-2 text-xs"
                        >
                            <option value="">All status</option>
                            <option value="active">Active</option>
                            <option value="pending_import">Pending</option>
                            <option value="archived">Archived</option>
                        </select>
                        <Button type="submit" size="sm">
                            Go
                        </Button>
                    </div>
                </form>

                {assets.data.length === 0 ? (
                    <div className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">
                        No media assets match your current filters.
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                        {assets.data.map((asset) => {
                            const isImg = (asset.mime_type ?? '').startsWith(
                                'image/',
                            );
                            return (
                                <Link
                                    key={asset.id}
                                    href={`/admin/media/${asset.id}`}
                                    className="group flex flex-col overflow-hidden rounded-xl border border-border bg-card transition hover:border-primary"
                                >
                                    <div className="relative aspect-video bg-muted">
                                        {asset.has_file && isImg ? (
                                            <img
                                                src={asset.thumbnail_url}
                                                alt={asset.title}
                                                loading="lazy"
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <div className="grid size-full place-items-center text-muted-foreground">
                                                <ImageIcon
                                                    size={28}
                                                    aria-hidden
                                                />
                                            </div>
                                        )}
                                        <div className="absolute top-2 right-2 flex gap-1">
                                            <StatusBadge
                                                value={asset.visibility}
                                            />
                                        </div>
                                    </div>
                                    <div className="flex flex-1 flex-col justify-between space-y-2 p-3">
                                        <div>
                                            <p className="truncate text-sm font-semibold text-obsidian group-hover:underline">
                                                {asset.title}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {asset.original_filename}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-1">
                                            <StatusBadge
                                                value={asset.asset_status}
                                            />
                                            <StatusBadge
                                                value={asset.conversion_status}
                                            />
                                            {asset.is_canonical ? (
                                                <span className="rounded bg-secondary px-1.5 py-0.5 text-[10px] font-medium text-obsidian">
                                                    Canonical
                                                </span>
                                            ) : null}
                                            {asset.is_alternative_candidate ? (
                                                <span className="rounded bg-warning/15 px-1.5 py-0.5 text-[10px] font-medium text-warning">
                                                    Candidate
                                                </span>
                                            ) : null}
                                        </div>
                                        <p className="text-[11px] text-muted-foreground">
                                            {asset.width && asset.height
                                                ? `${asset.width}×${asset.height}`
                                                : 'Pending dimensions'}{' '}
                                            • {asset.assignments_count} usage(s)
                                        </p>
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                )}

                <Pagination data={assets} />
            </div>
        </AdminShell>
    );
}
