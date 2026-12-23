import { router, useForm } from '@inertiajs/react';
import { Download, RefreshCw } from 'lucide-react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type AssetDetail = {
    id: number;
    asset_key: string;
    title: string;
    original_filename: string;
    description: string | null;
    alt_text: string | null;
    caption: string | null;
    credit: string | null;
    copyright_information: string | null;
    source_type: string;
    asset_category: string;
    asset_status: string;
    visibility: string;
    mime_type: string | null;
    width: number | null;
    height: number | null;
    file_size: number | null;
    focal_point_x: number;
    focal_point_y: number;
    media_folder_id: number | null;
    conversion_status: string;
    conversion_error: string | null;
    is_canonical: boolean;
    canonical_slot: string | null;
    is_alternative_candidate: boolean;
    uploaded_by: string | null;
    public_url: string | null;
    preview_url: string;
    download_url: string;
    assignments: Array<{
        id: number;
        assignable_type: string;
        assignable_id: number;
        collection_key: string;
    }>;
};

export default function MediaAssetShow({
    asset,
    folders,
}: {
    asset: AssetDetail;
    folders: Array<{ id: number; name: string }>;
}) {
    const canEdit = useAdminPermissions().has('media.update');
    const isImg = (asset.mime_type ?? '').startsWith('image/');

    const form = useForm({
        title: asset.title,
        description: asset.description ?? '',
        alt_text: asset.alt_text ?? '',
        caption: asset.caption ?? '',
        credit: asset.credit ?? '',
        copyright_information: asset.copyright_information ?? '',
        media_folder_id: asset.media_folder_id
            ? String(asset.media_folder_id)
            : '',
        focal_point_x: String(asset.focal_point_x),
        focal_point_y: String(asset.focal_point_y),
    });

    const replaceForm = useForm<{ file: File | null }>({ file: null });

    return (
        <AdminShell
            title={asset.title}
            subtitle={`${asset.original_filename} • Key: ${asset.asset_key}`}
            breadcrumbs={[
                { label: 'Media Library', href: '/admin/media' },
                { label: asset.title },
            ]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <a href={asset.download_url}>
                            <Download size={14} aria-hidden />
                            Authorized Original
                        </a>
                    </Button>
                    <Can permission="media.delete">
                        <ConfirmAction
                            label="Delete Asset"
                            message="Delete this asset? Referenced assets cannot be deleted until unassigned."
                            onConfirm={() =>
                                router.delete(`/admin/media/${asset.id}`)
                            }
                        />
                    </Can>
                </div>
            }
        >
            <div className="grid gap-6 lg:grid-cols-3">
                <div className="space-y-4">
                    <div className="overflow-hidden rounded-xl border border-border bg-card">
                        <div className="aspect-video bg-muted">
                            {isImg ? (
                                <img
                                    src={asset.preview_url}
                                    alt={asset.alt_text || asset.title}
                                    className="size-full object-contain"
                                />
                            ) : (
                                <div className="grid size-full place-items-center text-xs text-muted-foreground">
                                    {asset.mime_type ?? 'Document'}
                                </div>
                            )}
                        </div>
                        <div className="space-y-2 p-4 text-xs">
                            <div className="flex flex-wrap gap-1.5">
                                <StatusBadge value={asset.visibility} />
                                <StatusBadge value={asset.asset_status} />
                                <StatusBadge value={asset.conversion_status} />
                            </div>
                            <p className="text-muted-foreground">
                                Dimensions:{' '}
                                {asset.width && asset.height
                                    ? `${asset.width} × ${asset.height}px`
                                    : 'Unavailable'}
                            </p>
                            <p className="text-muted-foreground">
                                Size:{' '}
                                {asset.file_size
                                    ? `${(asset.file_size / 1024).toFixed(1)} KB`
                                    : 'Unavailable'}
                            </p>
                            {asset.canonical_slot ? (
                                <p className="font-medium text-obsidian">
                                    Canonical Slot:{' '}
                                    <code>{asset.canonical_slot}</code>
                                </p>
                            ) : null}
                            {asset.is_alternative_candidate ? (
                                <p className="font-medium text-warning">
                                    Alternative candidate preserved for project
                                    owner review.
                                </p>
                            ) : null}
                        </div>
                    </div>

                    {canEdit ? (
                        <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                            <h2 className="font-heading text-sm font-semibold text-obsidian">
                                Visibility & Lifecycle Controls
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant={
                                        asset.visibility === 'public'
                                            ? 'outline'
                                            : 'secondary'
                                    }
                                    onClick={() =>
                                        router.patch(
                                            `/admin/media/${asset.id}/visibility`,
                                            {
                                                visibility:
                                                    asset.visibility ===
                                                    'public'
                                                        ? 'private'
                                                        : 'public',
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Switch to{' '}
                                    {asset.visibility === 'public'
                                        ? 'Private (revokes public copy)'
                                        : 'Public'}
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        router.patch(
                                            `/admin/media/${asset.id}/status`,
                                            {
                                                asset_status:
                                                    asset.asset_status ===
                                                    'archived'
                                                        ? 'active'
                                                        : 'archived',
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {asset.asset_status === 'archived'
                                        ? 'Restore Active'
                                        : 'Archive Asset'}
                                </Button>
                            </div>
                        </section>
                    ) : null}

                    <Can permission="media.upload">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                replaceForm.post(
                                    `/admin/media/${asset.id}/replace`,
                                    { forceFormData: true },
                                );
                            }}
                            className="space-y-3 rounded-xl border border-border bg-card p-4"
                        >
                            <h2 className="font-heading text-sm font-semibold text-obsidian">
                                Upload Versioned Replacement
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Creates a new immutable MediaAsset so live
                                published revisions continue serving this
                                original until updated and published.
                            </p>
                            <input
                                type="file"
                                required
                                onChange={(e) =>
                                    replaceForm.setData(
                                        'file',
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                                className="w-full text-xs"
                            />
                            <Button
                                type="submit"
                                size="sm"
                                disabled={
                                    replaceForm.processing ||
                                    !replaceForm.data.file
                                }
                            >
                                <RefreshCw size={13} aria-hidden />
                                Create Replacement Version
                            </Button>
                        </form>
                    </Can>
                </div>

                <div className="space-y-6 lg:col-span-2">
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.patch(`/admin/media/${asset.id}`, {
                                preserveScroll: true,
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Metadata & Focal Point
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Title"
                                required
                                disabled={!canEdit}
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Folder</Label>
                                <select
                                    disabled={!canEdit}
                                    value={form.data.media_folder_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'media_folder_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">Unfiled</option>
                                    {folders.map((f) => (
                                        <option key={f.id} value={f.id}>
                                            {f.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Alt Text"
                                disabled={!canEdit}
                                value={form.data.alt_text}
                                onChange={(e) =>
                                    form.setData('alt_text', e.target.value)
                                }
                            />
                            <Field
                                label="Caption"
                                disabled={!canEdit}
                                value={form.data.caption}
                                onChange={(e) =>
                                    form.setData('caption', e.target.value)
                                }
                            />
                            <Field
                                label="Focal Point X (0–1)"
                                type="number"
                                step="0.01"
                                min="0"
                                max="1"
                                disabled={!canEdit}
                                value={form.data.focal_point_x}
                                onChange={(e) =>
                                    form.setData(
                                        'focal_point_x',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Focal Point Y (0–1)"
                                type="number"
                                step="0.01"
                                min="0"
                                max="1"
                                disabled={!canEdit}
                                value={form.data.focal_point_y}
                                onChange={(e) =>
                                    form.setData(
                                        'focal_point_y',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        {canEdit ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Save Metadata
                                </Button>
                            </div>
                        ) : null}
                    </form>

                    <section className="rounded-xl border border-border bg-card p-5">
                        <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                            Active Usage Tracking ({asset.assignments.length})
                        </h2>
                        {asset.assignments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Not currently assigned to any page, catalog,
                                portfolio, or CRM record.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border text-xs">
                                {asset.assignments.map((u) => (
                                    <li
                                        key={u.id}
                                        className="flex items-center justify-between py-2"
                                    >
                                        <span className="font-medium text-obsidian">
                                            {u.assignable_type} #
                                            {u.assignable_id}
                                        </span>
                                        <code className="rounded bg-secondary px-2 py-0.5 text-obsidian">
                                            {u.collection_key}
                                        </code>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </AdminShell>
    );
}
