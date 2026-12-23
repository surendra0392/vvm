import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaPickerModal } from '@/components/admin/media-picker';
import { SearchResultPreview } from '@/components/admin/seo/SearchResultPreview';
import { SocialSharePreview } from '@/components/admin/seo/SocialSharePreview';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type EntityInfo = {
    type: string;
    id: number;
    title: string;
    slug: string;
    status: string;
    has_unpublished_changes: boolean;
    canonical_path: string;
    default_canonical: string;
    content_edit_url: string;
};

type SeoRecordForm = {
    meta_title: string;
    meta_description: string;
    canonical_url: string;
    og_title: string;
    og_description: string;
    og_image_media_asset_id: number | null;
    og_image_preview: { id: number; title: string; url: string } | null;
    twitter_card_type: string;
    twitter_title: string;
    twitter_description: string;
    twitter_image_media_asset_id: number | null;
    twitter_image_preview: { id: number; title: string; url: string } | null;
    robots_mode: string;
    robots_index: boolean;
    robots_follow: boolean;
    include_in_sitemap: boolean;
};

export default function SeoMetadataEdit({
    entity,
    seoRecord,
    resolvedWorking,
    jsonLdPreview,
}: {
    entity: EntityInfo;
    seoRecord: SeoRecordForm;
    resolvedWorking: {
        title: string;
        description: string;
        canonical: string;
        og_image: { src: string; alt: string } | null;
        sources: Record<string, string>;
    };
    jsonLdPreview: Array<Record<string, unknown>>;
}) {
    const canEdit = useAdminPermissions().has('seo.update');
    const canCrossDomain = useAdminPermissions().has('seo.indexing.manage');
    const [pickerTarget, setPickerTarget] = useState<'og' | 'twitter' | null>(
        null,
    );
    const [ogPreviewUrl, setOgPreviewUrl] = useState<string | null>(
        seoRecord.og_image_preview?.url ??
            resolvedWorking.og_image?.src ??
            null,
    );
    const [twitterPreviewUrl, setTwitterPreviewUrl] = useState<string | null>(
        seoRecord.twitter_image_preview?.url ?? null,
    );

    const form = useForm({
        meta_title: seoRecord.meta_title,
        meta_description: seoRecord.meta_description,
        canonical_url: seoRecord.canonical_url,
        allow_cross_domain_canonical: false,
        og_title: seoRecord.og_title,
        og_description: seoRecord.og_description,
        og_image_media_asset_id: seoRecord.og_image_media_asset_id,
        twitter_card_type: seoRecord.twitter_card_type,
        twitter_title: seoRecord.twitter_title,
        twitter_description: seoRecord.twitter_description,
        twitter_image_media_asset_id: seoRecord.twitter_image_media_asset_id,
        robots_mode: seoRecord.robots_mode,
        robots_index: seoRecord.robots_index,
        robots_follow: seoRecord.robots_follow,
        include_in_sitemap: seoRecord.include_in_sitemap,
    });

    const effectivePreviewTitle =
        form.data.meta_title.trim() || resolvedWorking.title;
    const effectivePreviewDesc =
        form.data.meta_description.trim() || resolvedWorking.description;
    const effectivePreviewUrl =
        form.data.canonical_url.trim() || entity.default_canonical;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(`/admin/seo/metadata/${entity.type}/${entity.id}`);
    };

    return (
        <AdminShell
            title={`SEO Metadata: ${entity.title}`}
            subtitle={`Canonical route ${entity.canonical_path} — changes save to working draft until published through editorial workflow.`}
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Inventory', href: '/admin/seo/inventory' },
                { label: entity.title },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={entity.content_edit_url}>
                        Open Content Editor
                    </Link>
                </Button>
            }
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <form
                    onSubmit={submit}
                    className="space-y-6 rounded-xl border border-border bg-card p-6 lg:col-span-7"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-4">
                        <div className="flex items-center gap-2">
                            <StatusBadge value={entity.status} />
                            {entity.has_unpublished_changes ? (
                                <span className="rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">
                                    Unpublished draft changes pending review
                                </span>
                            ) : null}
                        </div>
                        <span className="text-xs text-muted-foreground">
                            Title source: {resolvedWorking.sources.title}
                        </span>
                    </div>

                    <Field
                        label="Meta Title"
                        value={form.data.meta_title}
                        onChange={(e) =>
                            form.setData('meta_title', e.target.value)
                        }
                        placeholder={resolvedWorking.title}
                        disabled={!canEdit}
                        error={form.errors.meta_title}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="meta-desc">Meta Description</Label>
                        <textarea
                            id="meta-desc"
                            rows={3}
                            value={form.data.meta_description}
                            onChange={(e) =>
                                form.setData('meta_description', e.target.value)
                            }
                            placeholder={resolvedWorking.description}
                            disabled={!canEdit}
                            className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                        />
                        {form.errors.meta_description ? (
                            <p className="text-xs text-error">
                                {form.errors.meta_description}
                            </p>
                        ) : null}
                    </div>

                    <Field
                        label="Canonical URL Override (optional — defaults to same domain)"
                        value={form.data.canonical_url}
                        onChange={(e) =>
                            form.setData('canonical_url', e.target.value)
                        }
                        placeholder={entity.default_canonical}
                        disabled={!canEdit}
                        error={form.errors.canonical_url}
                    />

                    {canCrossDomain ? (
                        <label className="flex items-center gap-2 text-xs text-obsidian">
                            <input
                                type="checkbox"
                                checked={form.data.allow_cross_domain_canonical}
                                onChange={(e) =>
                                    form.setData(
                                        'allow_cross_domain_canonical',
                                        e.target.checked,
                                    )
                                }
                            />
                            Explicitly authorize cross-domain canonical override
                            (Super Admin privilege)
                        </label>
                    ) : null}

                    <div className="grid gap-4 rounded-lg border border-border bg-background p-4 sm:grid-cols-2">
                        <div className="grid gap-1.5">
                            <Label htmlFor="robots-mode">Indexing Mode</Label>
                            <select
                                id="robots-mode"
                                value={form.data.robots_mode}
                                onChange={(e) =>
                                    form.setData('robots_mode', e.target.value)
                                }
                                disabled={!canEdit}
                                className="h-10 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="inherit">
                                    Inherit Approved Policy
                                </option>
                                <option value="index">Allow Index</option>
                                <option value="noindex">Force Noindex</option>
                            </select>
                        </div>

                        <div className="space-y-2 pt-2 text-xs text-obsidian">
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.robots_index}
                                    onChange={(e) =>
                                        form.setData(
                                            'robots_index',
                                            e.target.checked,
                                        )
                                    }
                                    disabled={
                                        !canEdit ||
                                        form.data.robots_mode === 'noindex'
                                    }
                                />
                                Permit indexing when published & unlocked
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.robots_follow}
                                    onChange={(e) =>
                                        form.setData(
                                            'robots_follow',
                                            e.target.checked,
                                        )
                                    }
                                    disabled={!canEdit}
                                />
                                Permit link following (follow)
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.include_in_sitemap}
                                    onChange={(e) =>
                                        form.setData(
                                            'include_in_sitemap',
                                            e.target.checked,
                                        )
                                    }
                                    disabled={
                                        !canEdit ||
                                        form.data.robots_mode === 'noindex'
                                    }
                                />
                                Include in XML Sitemap
                            </label>
                        </div>
                    </div>

                    <div className="space-y-4 border-t border-border pt-4">
                        <h3 className="font-display text-sm font-semibold text-obsidian">
                            Open Graph & Social Card Sharing
                        </h3>
                        <Field
                            label="Open Graph Title"
                            value={form.data.og_title}
                            onChange={(e) =>
                                form.setData('og_title', e.target.value)
                            }
                            placeholder={effectivePreviewTitle}
                            disabled={!canEdit}
                            error={form.errors.og_title}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="og-desc">
                                Open Graph Description
                            </Label>
                            <textarea
                                id="og-desc"
                                rows={2}
                                value={form.data.og_description}
                                onChange={(e) =>
                                    form.setData(
                                        'og_description',
                                        e.target.value,
                                    )
                                }
                                placeholder={effectivePreviewDesc}
                                disabled={!canEdit}
                                className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                            />
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={!canEdit}
                                onClick={() => setPickerTarget('og')}
                            >
                                Select OG Image from Media Library
                            </Button>
                            {form.data.og_image_media_asset_id ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => {
                                        form.setData(
                                            'og_image_media_asset_id',
                                            null,
                                        );
                                        setOgPreviewUrl(null);
                                    }}
                                >
                                    Clear OG Image
                                </Button>
                            ) : null}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="twitter-card-type">
                                    Social Card Type
                                </Label>
                                <select
                                    id="twitter-card-type"
                                    value={form.data.twitter_card_type}
                                    onChange={(e) =>
                                        form.setData(
                                            'twitter_card_type',
                                            e.target.value,
                                        )
                                    }
                                    disabled={!canEdit}
                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="summary_large_image">
                                        Summary Large Image
                                    </option>
                                    <option value="summary">Summary</option>
                                </select>
                            </div>
                            <div className="flex items-end gap-2">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={!canEdit}
                                    onClick={() => setPickerTarget('twitter')}
                                >
                                    Optional Card Image Override
                                </Button>
                            </div>
                        </div>

                        <Field
                            label="Social Card Title Override"
                            value={form.data.twitter_title}
                            onChange={(e) =>
                                form.setData('twitter_title', e.target.value)
                            }
                            placeholder={effectivePreviewTitle}
                            disabled={!canEdit}
                        />
                        <div className="grid gap-2">
                            <Label htmlFor="tw-desc">
                                Social Card Description Override
                            </Label>
                            <textarea
                                id="tw-desc"
                                rows={2}
                                value={form.data.twitter_description}
                                onChange={(e) =>
                                    form.setData(
                                        'twitter_description',
                                        e.target.value,
                                    )
                                }
                                placeholder={effectivePreviewDesc}
                                disabled={!canEdit}
                                className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                            />
                        </div>
                    </div>

                    {canEdit ? (
                        <div className="flex items-center justify-end gap-3 border-t border-border pt-4">
                            <Button type="submit" disabled={form.processing}>
                                Save Working SEO Metadata
                            </Button>
                        </div>
                    ) : null}
                </form>

                <div className="space-y-6 lg:col-span-5">
                    <SearchResultPreview
                        title={effectivePreviewTitle}
                        url={effectivePreviewUrl}
                        description={effectivePreviewDesc}
                    />
                    <SocialSharePreview
                        title={
                            form.data.og_title.trim() || effectivePreviewTitle
                        }
                        description={
                            form.data.og_description.trim() ||
                            effectivePreviewDesc
                        }
                        imageUrl={twitterPreviewUrl ?? ogPreviewUrl}
                        cardType={form.data.twitter_card_type}
                    />
                    <div className="rounded-xl border border-border bg-white p-5">
                        <p className="text-xs font-semibold tracking-wider text-obsidian uppercase">
                            Generated JSON-LD Preview
                        </p>
                        <pre className="mt-3 max-h-64 overflow-auto rounded bg-muted p-3 text-[11px] text-obsidian">
                            {JSON.stringify(jsonLdPreview, null, 2)}
                        </pre>
                    </div>
                </div>
            </div>

            <MediaPickerModal
                open={pickerTarget !== null}
                onClose={() => setPickerTarget(null)}
                visibilityFilter="public"
                mimePrefix="image/"
                title="Select Public Social Sharing Image"
                selectedIds={
                    pickerTarget === 'og' && form.data.og_image_media_asset_id
                        ? [form.data.og_image_media_asset_id]
                        : pickerTarget === 'twitter' &&
                            form.data.twitter_image_media_asset_id
                          ? [form.data.twitter_image_media_asset_id]
                          : []
                }
                onSelect={(assets) => {
                    const picked = assets[0];
                    if (!picked) {
                        setPickerTarget(null);
                        return;
                    }
                    const previewUrl =
                        picked.public_url ?? picked.thumbnail_url ?? null;
                    if (pickerTarget === 'og') {
                        form.setData('og_image_media_asset_id', picked.id);
                        setOgPreviewUrl(previewUrl);
                    } else if (pickerTarget === 'twitter') {
                        form.setData('twitter_image_media_asset_id', picked.id);
                        setTwitterPreviewUrl(previewUrl);
                    }
                    setPickerTarget(null);
                }}
            />
        </AdminShell>
    );
}
