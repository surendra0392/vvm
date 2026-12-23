import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaPickerModal } from '@/components/admin/media-picker';
import { SearchResultPreview } from '@/components/admin/seo/SearchResultPreview';
import { SocialSharePreview } from '@/components/admin/seo/SocialSharePreview';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = {
    value: unknown;
    media_asset_id: number | null;
    asset_preview: { id: number; title: string; url: string } | null;
};

export default function SeoDefaultsPage({
    seoSettings,
    brandingSocialImage,
}: {
    seoSettings: Record<string, SettingCell>;
    brandingSocialImage: SettingCell | null;
}) {
    const canEdit = useAdminPermissions().has('seo.update');
    const canBranding = useAdminPermissions().has('settings.branding.update');
    const [pickerOpen, setPickerOpen] = useState(false);
    const [previewImageUrl, setPreviewImageUrl] = useState<string | null>(
        brandingSocialImage?.asset_preview?.url ?? null,
    );

    const templates = (seoSettings.title_templates?.value ?? {}) as Record<
        string,
        string
    >;
    const socialDefaults = (seoSettings.default_social_metadata?.value ??
        {}) as Record<string, string>;

    const form = useForm({
        default_title: String(
            seoSettings.default_title?.value ??
                'Visual Vibe Media | Digital Marketing, Creative Media & Film Promotions',
        ),
        default_description: String(
            seoSettings.default_description?.value ?? '',
        ),
        brand_name: String(
            seoSettings.brand_name?.value ?? 'Visual Vibe Media',
        ),
        title_separator: String(seoSettings.title_separator?.value ?? ' | '),
        title_templates: {
            page: templates.page ?? '{page_title} | {brand_name}',
            service: templates.service ?? '{service_name} | {brand_name}',
            industry:
                templates.industry ??
                '{industry_name} — Creative & Media Solutions | {brand_name}',
            portfolio:
                templates.portfolio ??
                '{project_title} | Our Work | {brand_name}',
            film_promotions:
                templates.film_promotions ??
                'Film & Entertainment Promotions | {brand_name}',
            legal: templates.legal ?? '{page_title} | {brand_name}',
        },
        default_social_metadata: {
            twitter_card_type:
                socialDefaults.twitter_card_type ?? 'summary_large_image',
            twitter_site: socialDefaults.twitter_site ?? '',
            og_locale: socialDefaults.og_locale ?? 'en_IN',
            default_share_title: socialDefaults.default_share_title ?? '',
            default_share_description:
                socialDefaults.default_share_description ?? '',
        },
        google_site_verification: String(
            seoSettings.google_site_verification?.value ?? '',
        ),
        bing_site_verification: String(
            seoSettings.bing_site_verification?.value ?? '',
        ),
        default_social_image: brandingSocialImage?.media_asset_id ?? null,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/admin/seo/defaults');
    };

    return (
        <AdminShell
            title="Global SEO Defaults, Templates & Social Sharing"
            subtitle="Configure fallback metadata, allowlisted title templates, verification tokens, and default Open Graph sharing cards."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Global Defaults' },
            ]}
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <form
                    onSubmit={submit}
                    className="space-y-6 rounded-xl border border-border bg-card p-6 lg:col-span-7"
                >
                    <Field
                        label="Global Fallback Meta Title"
                        value={form.data.default_title}
                        onChange={(e) =>
                            form.setData('default_title', e.target.value)
                        }
                        disabled={!canEdit}
                        error={form.errors.default_title}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="global-desc">
                            Global Fallback Meta Description
                        </Label>
                        <textarea
                            id="global-desc"
                            rows={3}
                            value={form.data.default_description}
                            onChange={(e) =>
                                form.setData(
                                    'default_description',
                                    e.target.value,
                                )
                            }
                            disabled={!canEdit}
                            className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Brand Suffix"
                            value={form.data.brand_name}
                            onChange={(e) =>
                                form.setData('brand_name', e.target.value)
                            }
                            disabled={!canEdit}
                        />
                        <Field
                            label="Title Separator"
                            value={form.data.title_separator}
                            onChange={(e) =>
                                form.setData('title_separator', e.target.value)
                            }
                            disabled={!canEdit}
                        />
                    </div>

                    <div className="space-y-3 border-t border-border pt-4">
                        <p className="font-display text-sm font-semibold text-obsidian">
                            Controlled Title Templates
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Allowed tokens: <code>{'{page_title}'}</code>,{' '}
                            <code>{'{service_name}'}</code>,{' '}
                            <code>{'{industry_name}'}</code>,{' '}
                            <code>{'{project_title}'}</code>,{' '}
                            <code>{'{brand_name}'}</code>. Duplicate brand
                            suffixes are suppressed automatically.
                        </p>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {Object.entries(form.data.title_templates).map(
                                ([key, val]) => (
                                    <Field
                                        key={key}
                                        label={`${key.replace('_', ' ')} template`}
                                        value={val}
                                        onChange={(e) =>
                                            form.setData('title_templates', {
                                                ...form.data.title_templates,
                                                [key]: e.target.value,
                                            })
                                        }
                                        disabled={!canEdit}
                                    />
                                ),
                            )}
                        </div>
                    </div>

                    <div className="space-y-3 border-t border-border pt-4">
                        <p className="font-display text-sm font-semibold text-obsidian">
                            Default Social Sharing & Verification Tokens
                        </p>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Google Search Console Verification Token"
                                value={form.data.google_site_verification}
                                onChange={(e) =>
                                    form.setData(
                                        'google_site_verification',
                                        e.target.value,
                                    )
                                }
                                placeholder="Token string only"
                                disabled={!canEdit}
                                error={form.errors.google_site_verification}
                            />
                            <Field
                                label="Bing Webmaster Verification Token"
                                value={form.data.bing_site_verification}
                                onChange={(e) =>
                                    form.setData(
                                        'bing_site_verification',
                                        e.target.value,
                                    )
                                }
                                placeholder="Token string only"
                                disabled={!canEdit}
                                error={form.errors.bing_site_verification}
                            />
                        </div>

                        {canBranding ? (
                            <div className="flex flex-wrap items-center gap-3">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setPickerOpen(true)}
                                >
                                    Select Default Social Image
                                </Button>
                                {form.data.default_social_image ? (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => {
                                            form.setData(
                                                'default_social_image',
                                                null,
                                            );
                                            setPreviewImageUrl(null);
                                        }}
                                    >
                                        Clear Default Image
                                    </Button>
                                ) : null}
                            </div>
                        ) : null}
                    </div>

                    {canEdit ? (
                        <div className="flex justify-end border-t border-border pt-4">
                            <Button type="submit" disabled={form.processing}>
                                Save Global SEO Settings
                            </Button>
                        </div>
                    ) : null}
                </form>

                <div className="space-y-6 lg:col-span-5">
                    <SearchResultPreview
                        title={form.data.default_title}
                        url="https://visualvibemedia.in/"
                        description={form.data.default_description}
                    />
                    <SocialSharePreview
                        title={
                            form.data.default_social_metadata
                                .default_share_title || form.data.default_title
                        }
                        description={
                            form.data.default_social_metadata
                                .default_share_description ||
                            form.data.default_description
                        }
                        imageUrl={previewImageUrl}
                        cardType={
                            form.data.default_social_metadata.twitter_card_type
                        }
                    />
                </div>
            </div>

            <MediaPickerModal
                open={pickerOpen}
                onClose={() => setPickerOpen(false)}
                visibilityFilter="public"
                mimePrefix="image/"
                title="Select Global Default Social Sharing Image"
                selectedIds={
                    form.data.default_social_image
                        ? [form.data.default_social_image]
                        : []
                }
                onSelect={(assets) => {
                    const picked = assets[0];
                    if (picked) {
                        form.setData('default_social_image', picked.id);
                        setPreviewImageUrl(
                            picked.public_url ?? picked.thumbnail_url ?? null,
                        );
                    }
                    setPickerOpen(false);
                }}
            />
        </AdminShell>
    );
}
