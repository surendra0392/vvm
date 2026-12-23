import { router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Check,
    Image as ImageIcon,
    Search,
    Trash2,
    Upload,
    X,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssetSummary, MediaAssignmentView } from '@/types/admin';

function readCsrfHeader(): Record<string, string> {
    if (typeof document === 'undefined') return {};
    const meta = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
    if (meta) return { 'X-CSRF-TOKEN': meta };
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    if (match) return { 'X-XSRF-TOKEN': decodeURIComponent(match[1]) };
    return {};
}

type PickerResponse = {
    data: MediaAssetSummary[];
    current_page: number;
    last_page: number;
    total: number;
};

export function MediaPickerModal({
    open,
    onClose,
    onSelect,
    multiple = false,
    visibilityFilter,
    mimePrefix,
    title = 'Select Media Asset',
    selectedIds = [],
}: {
    open: boolean;
    onClose: () => void;
    onSelect: (assets: MediaAssetSummary[]) => void;
    multiple?: boolean;
    visibilityFilter?: 'public' | 'private';
    mimePrefix?: string;
    title?: string;
    selectedIds?: number[];
}) {
    const canUpload = useAdminPermissions().has('media.upload');
    const [search, setSearch] = useState('');
    const [visibility, setVisibility] = useState<string>(
        visibilityFilter ?? '',
    );
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [items, setItems] = useState<MediaAssetSummary[]>([]);
    const [lastPage, setLastPage] = useState(1);
    const [total, setTotal] = useState(0);
    const [picked, setPicked] = useState<MediaAssetSummary[]>([]);

    const [uploading, setUploading] = useState(false);
    const [uploadError, setUploadError] = useState<string | null>(null);

    const fetchAssets = useCallback(async () => {
        if (!open) return;
        setLoading(true);
        setError(null);
        try {
            const params = new URLSearchParams();
            if (search.trim()) params.set('search', search.trim());
            const effectiveVis = visibilityFilter ?? visibility;
            if (effectiveVis) params.set('visibility', effectiveVis);
            if (mimePrefix) params.set('mime_prefix', mimePrefix);
            params.set('page', String(page));

            const res = await fetch(
                `/admin/media/picker?${params.toString()}`,
                {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                },
            );
            if (!res.ok) {
                throw new Error(
                    `Could not load media library (${res.status}).`,
                );
            }
            const json = (await res.json()) as PickerResponse;
            setItems(json.data ?? []);
            setLastPage(json.last_page ?? 1);
            setTotal(json.total ?? 0);
        } catch (err) {
            setError(
                err instanceof Error ? err.message : 'Unable to load media.',
            );
        } finally {
            setLoading(false);
        }
    }, [open, search, visibility, visibilityFilter, mimePrefix, page]);

    useEffect(() => {
        if (open) {
            setPicked([]);
            void fetchAssets();
        }
    }, [open, fetchAssets]);

    if (!open) return null;

    const toggleAsset = (asset: MediaAssetSummary) => {
        if (!multiple) {
            onSelect([asset]);
            onClose();
            return;
        }
        setPicked((prev) =>
            prev.some((a) => a.id === asset.id)
                ? prev.filter((a) => a.id !== asset.id)
                : [...prev, asset],
        );
    };

    const handleQuickUpload = async (
        e: React.ChangeEvent<HTMLInputElement>,
    ) => {
        const files = e.target.files;
        if (!files || files.length === 0) return;

        setUploading(true);
        setUploadError(null);
        try {
            const fd = new FormData();
            Array.from(files).forEach((f) => fd.append('files[]', f));
            fd.append(
                'visibility',
                visibilityFilter ?? (visibility || 'private'),
            );

            const res = await fetch('/admin/media/upload', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    ...readCsrfHeader(),
                },
                body: fd,
            });
            if (!res.ok) {
                const payload = (await res.json().catch(() => null)) as {
                    message?: string;
                } | null;
                throw new Error(
                    payload?.message ??
                        `Upload failed with status ${res.status}.`,
                );
            }
            setPage(1);
            await fetchAssets();
        } catch (err) {
            setUploadError(
                err instanceof Error ? err.message : 'Upload failed.',
            );
        } finally {
            setUploading(false);
            e.target.value = '';
        }
    };

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={title}
            className="fixed inset-0 z-50 flex items-center justify-center bg-obsidian/70 p-4"
        >
            <div className="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-xl border border-border bg-card shadow-2xl">
                <div className="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 className="font-heading text-base font-semibold text-obsidian">
                            {title}
                        </h3>
                        <p className="text-xs text-muted-foreground">
                            {total} available asset{total === 1 ? '' : 's'}
                            {visibilityFilter
                                ? ` (restricted to ${visibilityFilter} assets)`
                                : ''}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={onClose}
                        aria-label="Close media picker"
                    >
                        <X size={18} aria-hidden />
                    </Button>
                </div>

                <div className="flex flex-wrap items-center gap-2 border-b border-border bg-background px-5 py-3">
                    <div className="relative min-w-48 flex-1">
                        <Search
                            size={15}
                            aria-hidden
                            className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            value={search}
                            onChange={(e) => {
                                setSearch(e.target.value);
                                setPage(1);
                            }}
                            placeholder="Search title, filename, or alt text..."
                            className="h-9 bg-card pl-9 text-sm"
                        />
                    </div>
                    {!visibilityFilter ? (
                        <select
                            aria-label="Filter by visibility"
                            value={visibility}
                            onChange={(e) => {
                                setVisibility(e.target.value);
                                setPage(1);
                            }}
                            className="h-9 rounded-md border border-input bg-card px-2.5 text-sm"
                        >
                            <option value="">All visibility</option>
                            <option value="public">Public only</option>
                            <option value="private">Private only</option>
                        </select>
                    ) : null}
                    {canUpload ? (
                        <label className="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-input bg-card px-3 text-xs font-medium text-obsidian hover:bg-accent">
                            <Upload size={14} aria-hidden />
                            {uploading ? 'Uploading...' : 'Upload'}
                            <input
                                type="file"
                                className="sr-only"
                                multiple
                                disabled={uploading}
                                onChange={handleQuickUpload}
                            />
                        </label>
                    ) : null}
                </div>

                {error || uploadError ? (
                    <div
                        role="alert"
                        className="mx-5 mt-3 rounded-lg border border-error/30 bg-error/10 px-3 py-2 text-xs text-error"
                    >
                        {error ?? uploadError}
                    </div>
                ) : null}

                <div className="flex-1 overflow-y-auto p-5">
                    {loading ? (
                        <p className="py-12 text-center text-sm text-muted-foreground">
                            Loading media library...
                        </p>
                    ) : items.length === 0 ? (
                        <p className="py-12 text-center text-sm text-muted-foreground">
                            No matching assets found.
                        </p>
                    ) : (
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                            {items.map((asset) => {
                                const isPicked =
                                    picked.some((a) => a.id === asset.id) ||
                                    selectedIds.includes(asset.id);
                                const isImage = (
                                    asset.mime_type ?? ''
                                ).startsWith('image/');
                                return (
                                    <button
                                        key={asset.id}
                                        type="button"
                                        onClick={() => toggleAsset(asset)}
                                        className={`group flex flex-col overflow-hidden rounded-lg border text-left transition ${
                                            isPicked
                                                ? 'border-primary ring-2 ring-primary/40'
                                                : 'border-border hover:border-primary/60'
                                        }`}
                                    >
                                        <div className="relative aspect-video w-full bg-muted">
                                            {isImage ? (
                                                <img
                                                    src={asset.thumbnail_url}
                                                    alt={
                                                        asset.alt_text ||
                                                        asset.title
                                                    }
                                                    loading="lazy"
                                                    className="size-full object-cover"
                                                />
                                            ) : (
                                                <div className="grid size-full place-items-center text-muted-foreground">
                                                    <ImageIcon
                                                        size={24}
                                                        aria-hidden
                                                    />
                                                </div>
                                            )}
                                            {isPicked ? (
                                                <span className="absolute top-1.5 right-1.5 grid size-6 place-items-center rounded-full bg-obsidian text-primary">
                                                    <Check
                                                        size={14}
                                                        aria-hidden
                                                    />
                                                </span>
                                            ) : null}
                                        </div>
                                        <div className="space-y-1 p-2">
                                            <p className="truncate text-xs font-semibold text-obsidian">
                                                {asset.title}
                                            </p>
                                            <div className="flex items-center justify-between gap-1">
                                                <span className="truncate text-[10px] text-muted-foreground">
                                                    {asset.original_filename}
                                                </span>
                                                <StatusBadge
                                                    value={asset.visibility}
                                                    className="px-1.5 py-0 text-[10px]"
                                                />
                                            </div>
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    )}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border bg-background px-5 py-3">
                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={page <= 1}
                            onClick={() => setPage((p) => Math.max(1, p - 1))}
                        >
                            Previous
                        </Button>
                        <span>
                            Page {page} of {lastPage}
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={page >= lastPage}
                            onClick={() =>
                                setPage((p) => Math.min(lastPage, p + 1))
                            }
                        >
                            Next
                        </Button>
                    </div>
                    <div className="flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        {multiple ? (
                            <Button
                                type="button"
                                size="sm"
                                disabled={picked.length === 0}
                                onClick={() => {
                                    onSelect(picked);
                                    onClose();
                                }}
                            >
                                Add Selected ({picked.length})
                            </Button>
                        ) : null}
                    </div>
                </div>
            </div>
        </div>
    );
}

type EditableAssignmentItem = {
    media_asset_id: number;
    alt_text_override: string;
    caption_override: string;
    asset: MediaAssetSummary | null;
};

export function MediaAssignmentPicker({
    assignableType,
    assignableId,
    collectionKey,
    label,
    assignments,
    multiple = false,
    visibilityFilter,
    mimePrefix,
    readOnly = false,
}: {
    assignableType: string;
    assignableId: number;
    collectionKey: string;
    label: string;
    assignments: MediaAssignmentView[];
    multiple?: boolean;
    visibilityFilter?: 'public' | 'private';
    mimePrefix?: string;
    readOnly?: boolean;
}) {
    const initial = assignments
        .filter((a) => a.collection_key === collectionKey)
        .sort((a, b) => a.sort_order - b.sort_order)
        .map((a) => ({
            media_asset_id: a.media_asset_id,
            alt_text_override: a.alt_text_override ?? '',
            caption_override: a.caption_override ?? '',
            asset: a.asset,
        }));

    const [items, setItems] = useState<EditableAssignmentItem[]>(initial);
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setItems(
            assignments
                .filter((a) => a.collection_key === collectionKey)
                .sort((a, b) => a.sort_order - b.sort_order)
                .map((a) => ({
                    media_asset_id: a.media_asset_id,
                    alt_text_override: a.alt_text_override ?? '',
                    caption_override: a.caption_override ?? '',
                    asset: a.asset,
                })),
        );
    }, [assignments, collectionKey]);

    const persist = (nextItems: EditableAssignmentItem[]) => {
        setSaving(true);
        router.post(
            `/admin/media/assign/${assignableType}/${assignableId}`,
            {
                collection_key: collectionKey,
                items: nextItems.map((item, idx) => ({
                    media_asset_id: item.media_asset_id,
                    alt_text_override: item.alt_text_override || null,
                    caption_override: item.caption_override || null,
                    sort_order: idx,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleAdd = (selected: MediaAssetSummary[]) => {
        const mapped: EditableAssignmentItem[] = selected.map((asset) => ({
            media_asset_id: asset.id,
            alt_text_override: '',
            caption_override: '',
            asset,
        }));
        const next = multiple
            ? [
                  ...items,
                  ...mapped.filter(
                      (m) =>
                          !items.some(
                              (ex) => ex.media_asset_id === m.media_asset_id,
                          ),
                  ),
              ]
            : mapped.slice(0, 1);
        setItems(next);
        persist(next);
    };

    const move = (index: number, delta: number) => {
        const target = index + delta;
        if (target < 0 || target >= items.length) return;
        const copy = [...items];
        const [moved] = copy.splice(index, 1);
        copy.splice(target, 0, moved);
        setItems(copy);
        persist(copy);
    };

    const removeAt = (index: number) => {
        const next = items.filter((_, i) => i !== index);
        setItems(next);
        persist(next);
    };

    return (
        <div className="space-y-3 rounded-lg border border-border bg-background p-3.5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <Label className="text-sm font-semibold text-obsidian">
                        {label}
                    </Label>
                    <p className="text-xs text-muted-foreground">
                        Collection: <code>{collectionKey}</code>
                        {multiple
                            ? ' (multi-asset ordered gallery)'
                            : ' (single slot)'}
                    </p>
                </div>
                {!readOnly ? (
                    <div className="flex items-center gap-2">
                        {items.length > 0 ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={saving}
                                onClick={() => persist(items)}
                            >
                                {saving ? 'Saving...' : 'Save Overrides'}
                            </Button>
                        ) : null}
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            onClick={() => setOpen(true)}
                        >
                            <ImageIcon size={14} aria-hidden />
                            {items.length > 0 && !multiple
                                ? 'Replace Media'
                                : 'Select Media'}
                        </Button>
                    </div>
                ) : null}
            </div>

            {items.length === 0 ? (
                <p className="rounded border border-dashed border-border bg-card px-3 py-4 text-center text-xs text-muted-foreground">
                    No media assigned to {label.toLowerCase()}.
                </p>
            ) : (
                <div className="space-y-2.5">
                    {items.map((item, idx) => (
                        <div
                            key={`${item.media_asset_id}-${idx}`}
                            className="flex flex-wrap items-start gap-3 rounded-lg border border-border bg-card p-2.5"
                        >
                            {item.asset?.thumbnail_url ? (
                                <img
                                    src={item.asset.thumbnail_url}
                                    alt={
                                        item.alt_text_override ||
                                        item.asset.title
                                    }
                                    className="size-16 shrink-0 rounded border border-border object-cover"
                                />
                            ) : (
                                <div className="grid size-16 shrink-0 place-items-center rounded border border-border bg-muted text-muted-foreground">
                                    <ImageIcon size={20} aria-hidden />
                                </div>
                            )}

                            <div className="min-w-44 flex-1 space-y-2">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="text-xs font-semibold text-obsidian">
                                        {item.asset?.title ??
                                            `Asset #${item.media_asset_id}`}
                                    </span>
                                    {item.asset ? (
                                        <StatusBadge
                                            value={item.asset.visibility}
                                        />
                                    ) : null}
                                    <span className="text-[11px] text-muted-foreground">
                                        {item.asset?.original_filename}
                                    </span>
                                </div>

                                {!readOnly ? (
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        <Input
                                            aria-label="Alt text override"
                                            value={item.alt_text_override}
                                            onChange={(e) => {
                                                const copy = [...items];
                                                copy[idx] = {
                                                    ...copy[idx],
                                                    alt_text_override:
                                                        e.target.value,
                                                };
                                                setItems(copy);
                                            }}
                                            placeholder="Alt text override (optional)"
                                            className="h-8 bg-background text-xs"
                                        />
                                        <Input
                                            aria-label="Caption override"
                                            value={item.caption_override}
                                            onChange={(e) => {
                                                const copy = [...items];
                                                copy[idx] = {
                                                    ...copy[idx],
                                                    caption_override:
                                                        e.target.value,
                                                };
                                                setItems(copy);
                                            }}
                                            placeholder="Caption override (optional)"
                                            className="h-8 bg-background text-xs"
                                        />
                                    </div>
                                ) : null}
                            </div>

                            {!readOnly ? (
                                <div className="flex items-center gap-1">
                                    {multiple ? (
                                        <>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Move item up"
                                                disabled={idx === 0 || saving}
                                                onClick={() => move(idx, -1)}
                                            >
                                                <ArrowUp
                                                    size={14}
                                                    aria-hidden
                                                />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label="Move item down"
                                                disabled={
                                                    idx === items.length - 1 ||
                                                    saving
                                                }
                                                onClick={() => move(idx, 1)}
                                            >
                                                <ArrowDown
                                                    size={14}
                                                    aria-hidden
                                                />
                                            </Button>
                                        </>
                                    ) : null}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Remove assigned media"
                                        disabled={saving}
                                        onClick={() => removeAt(idx)}
                                    >
                                        <Trash2
                                            size={14}
                                            aria-hidden
                                            className="text-error"
                                        />
                                    </Button>
                                </div>
                            ) : null}
                        </div>
                    ))}
                </div>
            )}

            <MediaPickerModal
                open={open}
                onClose={() => setOpen(false)}
                onSelect={handleAdd}
                multiple={multiple}
                visibilityFilter={visibilityFilter}
                mimePrefix={mimePrefix}
                title={`Select ${label}`}
                selectedIds={items.map((i) => i.media_asset_id)}
            />
        </div>
    );
}
