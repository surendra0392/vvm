import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaPickerModal } from '@/components/admin/media-picker';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = {
    value: unknown;
    media_asset_id: number | null;
    asset_preview: { id: number; title: string; url: string } | null;
};

type BrandingSlotKey =
    | 'primary_logo'
    | 'alternate_logo'
    | 'dark_logo'
    | 'horizontal_logo'
    | 'brand_symbol'
    | 'footer_logo'
    | 'email_logo'
    | 'favicon'
    | 'default_social_image';

const BRANDING_SLOTS: Array<{ key: BrandingSlotKey; label: string }> = [
    { key: 'primary_logo', label: 'Primary Logo (Dark Surface)' },
    { key: 'alternate_logo', label: 'Alternate Logo (Light Surface)' },
    { key: 'dark_logo', label: 'Explicit Dark Logo Variant' },
    { key: 'horizontal_logo', label: 'Horizontal Header Logo' },
    { key: 'brand_symbol', label: 'Brand Symbol / Monogram' },
    { key: 'footer_logo', label: 'Footer Logo' },
    { key: 'email_logo', label: 'Email Notification Logo' },
    { key: 'favicon', label: 'Website Favicon' },
    { key: 'default_social_image', label: 'Default Social Sharing Image' },
];

export default function CompanySettingsPage({
    company,
    branding,
    social,
    website,
}: {
    company: Record<string, SettingCell>;
    branding: Record<string, SettingCell>;
    social: Record<string, SettingCell>;
    website: Record<string, SettingCell>;
}) {
    const perms = useAdminPermissions();
    const canCompany = perms.has('settings.update');
    const canBranding = perms.has('settings.branding.update');

    const [activeTab, setActiveTab] = useState<
        'company' | 'branding' | 'footer' | 'social'
    >('company');
    const [pickerSlot, setPickerSlot] = useState<BrandingSlotKey | null>(null);
    const [slotPreviews, setSlotPreviews] = useState<
        Record<string, string | null>
    >(() => {
        const init: Record<string, string | null> = {};
        for (const s of BRANDING_SLOTS) {
            init[s.key] = branding[s.key]?.asset_preview?.url ?? null;
        }
        return init;
    });

    const companyForm = useForm({
        section: 'company',
        name: String(company.name?.value ?? 'Visual Vibe Media'),
        legal_name: String(company.legal_name?.value ?? ''),
        tagline: String(
            company.tagline?.value ??
                'We Create. We Connect. We Make Brands Visible.',
        ),
        description: String(company.description?.value ?? ''),
        website_url: String(
            company.website_url?.value ?? 'https://visualvibemedia.in/',
        ),
        primary_email: String(
            company.primary_email?.value ?? 'info@visualvibemedia.in',
        ),
        phone_number: String(company.phone_number?.value ?? ''),
        whatsapp_number: String(company.whatsapp_number?.value ?? ''),
        whatsapp_default_message: String(
            company.whatsapp_default_message?.value ?? '',
        ),
        office_address: String(company.office_address?.value ?? ''),
        city: String(company.city?.value ?? ''),
        state: String(company.state?.value ?? ''),
        postal_code: String(company.postal_code?.value ?? ''),
        country: String(company.country?.value ?? ''),
        business_hours: String(company.business_hours?.value ?? ''),
        map_url: String(company.map_url?.value ?? ''),
    });

    const brandingForm = useForm({
        section: 'branding',
        primary_logo: branding.primary_logo?.media_asset_id ?? null,
        alternate_logo: branding.alternate_logo?.media_asset_id ?? null,
        dark_logo: branding.dark_logo?.media_asset_id ?? null,
        horizontal_logo: branding.horizontal_logo?.media_asset_id ?? null,
        brand_symbol: branding.brand_symbol?.media_asset_id ?? null,
        footer_logo: branding.footer_logo?.media_asset_id ?? null,
        email_logo: branding.email_logo?.media_asset_id ?? null,
        favicon: branding.favicon?.media_asset_id ?? null,
        default_social_image:
            branding.default_social_image?.media_asset_id ?? null,
    });

    const footerForm = useForm({
        section: 'footer',
        footer_brand_statement: String(
            website.footer_brand_statement?.value ?? '',
        ),
        footer_copyright: String(website.footer_copyright?.value ?? ''),
        footer_cta_label: String(
            website.footer_cta_label?.value ?? 'Start a Project',
        ),
        footer_cta_url: String(website.footer_cta_url?.value ?? '/contact'),
    });

    const socialForm = useForm({
        section: 'social',
        instagram: String(social.instagram?.value ?? ''),
        facebook: String(social.facebook?.value ?? ''),
        linkedin: String(social.linkedin?.value ?? ''),
        youtube: String(social.youtube?.value ?? ''),
        x: String(social.x?.value ?? ''),
    });

    return (
        <AdminShell
            title="Company Identity, Branding, Footer & Social Profiles"
            subtitle="Manage confirmed Visual Vibe Media business contact details, Media Library brand assets, footer presentation, and verified social profiles."
            breadcrumbs={[{ label: 'Company & Branding Settings' }]}
        >
            <div className="space-y-6">
                <div className="flex flex-wrap gap-2 border-b border-border pb-3">
                    {(
                        [
                            ['company', 'Company & Contact'],
                            ['branding', 'Logos & Favicon'],
                            ['footer', 'Footer Configuration'],
                            ['social', 'Social Profiles'],
                        ] as const
                    ).map(([id, label]) => (
                        <button
                            key={id}
                            type="button"
                            onClick={() => setActiveTab(id)}
                            className={`rounded-lg px-4 py-2 text-xs font-semibold transition-colors ${
                                activeTab === id
                                    ? 'bg-obsidian text-ivory shadow-sm'
                                    : 'border border-border bg-card text-obsidian hover:bg-muted'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                {activeTab === 'company' ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            companyForm.patch('/admin/settings/company');
                        }}
                        className="space-y-5 rounded-xl border border-border bg-card p-6"
                    >
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Business Display Name"
                                value={companyForm.data.name}
                                onChange={(e) =>
                                    companyForm.setData('name', e.target.value)
                                }
                                disabled={!canCompany}
                                error={companyForm.errors.name}
                            />
                            <Field
                                label="Registered Legal Name (when confirmed)"
                                value={companyForm.data.legal_name}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'legal_name',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                error={companyForm.errors.legal_name}
                            />
                            <Field
                                label="Brand Tagline"
                                value={companyForm.data.tagline}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'tagline',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                error={companyForm.errors.tagline}
                            />
                            <Field
                                label="Primary Public Email"
                                type="email"
                                value={companyForm.data.primary_email}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'primary_email',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                error={companyForm.errors.primary_email}
                            />
                            <Field
                                label="Canonical Website URL"
                                value={companyForm.data.website_url}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'website_url',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                error={companyForm.errors.website_url}
                            />
                            <Field
                                label="Confirmed Telephone Number (optional)"
                                value={companyForm.data.phone_number}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'phone_number',
                                        e.target.value,
                                    )
                                }
                                placeholder="Leave blank until confirmed"
                                disabled={!canCompany}
                                error={companyForm.errors.phone_number}
                            />
                            <Field
                                label="Confirmed WhatsApp Business Number (optional)"
                                value={companyForm.data.whatsapp_number}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'whatsapp_number',
                                        e.target.value,
                                    )
                                }
                                placeholder="Leave blank until confirmed"
                                disabled={!canCompany}
                                error={companyForm.errors.whatsapp_number}
                            />
                            <Field
                                label="WhatsApp Generic Greeting (no PII)"
                                value={
                                    companyForm.data.whatsapp_default_message
                                }
                                onChange={(e) =>
                                    companyForm.setData(
                                        'whatsapp_default_message',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="company-desc">
                                Short Company Summary
                            </Label>
                            <textarea
                                id="company-desc"
                                rows={3}
                                value={companyForm.data.description}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'description',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                            />
                        </div>

                        <div className="grid gap-4 border-t border-border pt-4 sm:grid-cols-3">
                            <Field
                                label="Street Address (when confirmed)"
                                value={companyForm.data.office_address}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'office_address',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="City"
                                value={companyForm.data.city}
                                onChange={(e) =>
                                    companyForm.setData('city', e.target.value)
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="State"
                                value={companyForm.data.state}
                                onChange={(e) =>
                                    companyForm.setData('state', e.target.value)
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="Postal Code"
                                value={companyForm.data.postal_code}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'postal_code',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="Country"
                                value={companyForm.data.country}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'country',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="Business Hours"
                                value={companyForm.data.business_hours}
                                onChange={(e) =>
                                    companyForm.setData(
                                        'business_hours',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                        </div>

                        {canCompany ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={companyForm.processing}
                                >
                                    Save Company Settings
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}

                {activeTab === 'branding' ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            brandingForm.patch('/admin/settings/company');
                        }}
                        className="space-y-6 rounded-xl border border-border bg-card p-6"
                    >
                        <div className="rounded-lg border border-border bg-background p-4 text-xs text-muted-foreground">
                            <strong className="text-obsidian">
                                Brand Palette & Typography Locked:
                            </strong>{' '}
                            Colors (<code>#D9B978</code>, <code>#0E0E0E</code>,{' '}
                            <code>#FAF8F3</code>, <code>#242424</code>,{' '}
                            <code>#A6A6A6</code>, <code>#E9D8B4</code>) and
                            fonts (Montserrat / Poppins) remain protected by the
                            Visual Vibe Media design system.
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {BRANDING_SLOTS.map((slot) => (
                                <div
                                    key={slot.key}
                                    className="space-y-3 rounded-lg border border-border bg-background p-4"
                                >
                                    <p className="text-xs font-semibold text-obsidian">
                                        {slot.label}
                                    </p>
                                    {slotPreviews[slot.key] ? (
                                        <img
                                            src={slotPreviews[slot.key] ?? ''}
                                            alt={slot.label}
                                            className="h-16 w-full rounded border border-border bg-obsidian/5 object-contain p-1.5"
                                        />
                                    ) : (
                                        <div className="flex h-16 items-center justify-center rounded border border-dashed border-border text-[11px] text-muted-foreground">
                                            No asset assigned (safe fallback)
                                        </div>
                                    )}
                                    <div className="flex gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            disabled={!canBranding}
                                            onClick={() =>
                                                setPickerSlot(slot.key)
                                            }
                                        >
                                            Select Asset
                                        </Button>
                                        {brandingForm.data[slot.key] ? (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                disabled={!canBranding}
                                                onClick={() => {
                                                    brandingForm.setData(
                                                        slot.key,
                                                        null,
                                                    );
                                                    setSlotPreviews((p) => ({
                                                        ...p,
                                                        [slot.key]: null,
                                                    }));
                                                }}
                                            >
                                                Clear
                                            </Button>
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </div>

                        {canBranding ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={brandingForm.processing}
                                >
                                    Save Branding Assets
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}

                {activeTab === 'footer' ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            footerForm.patch('/admin/settings/company');
                        }}
                        className="space-y-5 rounded-xl border border-border bg-card p-6"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="footer-stmt">
                                Footer Brand Statement
                            </Label>
                            <textarea
                                id="footer-stmt"
                                rows={2}
                                value={footerForm.data.footer_brand_statement}
                                onChange={(e) =>
                                    footerForm.setData(
                                        'footer_brand_statement',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                            />
                        </div>
                        <Field
                            label="Footer Copyright Notice"
                            value={footerForm.data.footer_copyright}
                            onChange={(e) =>
                                footerForm.setData(
                                    'footer_copyright',
                                    e.target.value,
                                )
                            }
                            placeholder="© 2026 Visual Vibe Media. All Rights Reserved."
                            disabled={!canCompany}
                        />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Footer CTA Label"
                                value={footerForm.data.footer_cta_label}
                                onChange={(e) =>
                                    footerForm.setData(
                                        'footer_cta_label',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                            />
                            <Field
                                label="Footer CTA Destination"
                                value={footerForm.data.footer_cta_url}
                                onChange={(e) =>
                                    footerForm.setData(
                                        'footer_cta_url',
                                        e.target.value,
                                    )
                                }
                                disabled={!canCompany}
                                error={footerForm.errors.footer_cta_url}
                            />
                        </div>
                        {canCompany ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={footerForm.processing}
                                >
                                    Save Footer Configuration
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}

                {activeTab === 'social' ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            socialForm.patch('/admin/settings/company');
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-6"
                    >
                        <p className="text-xs text-muted-foreground">
                            Only verified HTTPS social URLs render in the footer
                            and Organization JSON-LD. Empty fields remain hidden
                            cleanly.
                        </p>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {(
                                [
                                    ['instagram', 'Instagram URL'],
                                    ['facebook', 'Facebook URL'],
                                    ['linkedin', 'LinkedIn URL'],
                                    ['youtube', 'YouTube URL'],
                                    ['x', 'X (Twitter) URL'],
                                ] as const
                            ).map(([k, label]) => (
                                <Field
                                    key={k}
                                    label={label}
                                    value={socialForm.data[k]}
                                    onChange={(e) =>
                                        socialForm.setData(k, e.target.value)
                                    }
                                    placeholder="https://..."
                                    disabled={!canCompany}
                                    error={socialForm.errors[k]}
                                />
                            ))}
                        </div>
                        {canCompany ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={socialForm.processing}
                                >
                                    Save Social Profiles
                                </Button>
                            </div>
                        ) : null}
                    </form>
                ) : null}
            </div>

            <MediaPickerModal
                open={pickerSlot !== null}
                onClose={() => setPickerSlot(null)}
                visibilityFilter="public"
                mimePrefix="image/"
                title="Select Public Brand Asset"
                selectedIds={
                    pickerSlot && brandingForm.data[pickerSlot]
                        ? [brandingForm.data[pickerSlot] as number]
                        : []
                }
                onSelect={(assets) => {
                    const picked = assets[0];
                    if (picked && pickerSlot) {
                        brandingForm.setData(pickerSlot, picked.id);
                        setSlotPreviews((p) => ({
                            ...p,
                            [pickerSlot]:
                                picked.public_url ??
                                picked.thumbnail_url ??
                                null,
                        }));
                    }
                    setPickerSlot(null);
                }}
            />
        </AdminShell>
    );
}
