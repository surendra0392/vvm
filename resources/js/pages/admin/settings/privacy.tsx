import { Link, useForm } from '@inertiajs/react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SettingCell = { value: unknown };

export default function PrivacyAndLegalSettingsPage({
    privacy,
    legalPages,
}: {
    privacy: Record<string, SettingCell>;
    legalPages: Array<{
        id: number;
        title: string;
        slug: string;
        status: string;
        published_at: string | null;
        published_version: string | null;
        edit_url: string;
        preview_url: string;
    }>;
}) {
    const canEdit = useAdminPermissions().has('settings.privacy.update');

    const form = useForm({
        consent_banner_enabled: Boolean(
            privacy.consent_banner_enabled?.value ?? false,
        ),
        consent_version: String(
            privacy.consent_version?.value ?? '2026-12-draft-v1',
        ),
        require_published_privacy_policy_in_production: Boolean(
            privacy.require_published_privacy_policy_in_production?.value ??
            true,
        ),
        banner_heading: String(
            privacy.banner_heading?.value ??
                'Your Privacy & Cookie Preferences',
        ),
        banner_description: String(privacy.banner_description?.value ?? ''),
    });

    return (
        <AdminShell
            title="Privacy Preferences & Legal Pages Governance"
            subtitle="Manage visitor consent banner settings, production legal publication safety gates, and approved Privacy Policy / Terms revisions."
            breadcrumbs={[{ label: 'Privacy & Legal' }]}
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch('/admin/settings/privacy');
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-6 lg:col-span-7"
                >
                    <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-xs">
                        <input
                            type="checkbox"
                            checked={form.data.consent_banner_enabled}
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData(
                                    'consent_banner_enabled',
                                    e.target.checked,
                                )
                            }
                            className="mt-0.5 h-4 w-4"
                        />
                        <span>
                            <strong className="block text-sm text-obsidian">
                                Display Accessible Privacy Consent Banner
                            </strong>
                            Recommended whenever optional analytics or marketing
                            providers are active. Footer Privacy Preferences
                            remain accessible regardless.
                        </span>
                    </label>

                    <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-xs">
                        <input
                            type="checkbox"
                            checked={
                                form.data
                                    .require_published_privacy_policy_in_production
                            }
                            disabled={!canEdit}
                            onChange={(e) =>
                                form.setData(
                                    'require_published_privacy_policy_in_production',
                                    e.target.checked,
                                )
                            }
                            className="mt-0.5 h-4 w-4"
                        />
                        <span>
                            <strong className="block text-sm text-obsidian">
                                Enforce Published Privacy Policy Gate in
                                Production
                            </strong>
                            Blocks live public enquiry submissions if no
                            approved Privacy Policy revision is published.
                        </span>
                    </label>

                    <Field
                        label="Fallback Consent Notice Version (when Privacy Policy is unpublished draft)"
                        value={form.data.consent_version}
                        onChange={(e) =>
                            form.setData('consent_version', e.target.value)
                        }
                        disabled={!canEdit}
                    />
                    <Field
                        label="Consent Banner Heading"
                        value={form.data.banner_heading}
                        onChange={(e) =>
                            form.setData('banner_heading', e.target.value)
                        }
                        disabled={!canEdit}
                    />
                    <div className="grid gap-2">
                        <Label htmlFor="banner-desc">
                            Consent Banner Explanation
                        </Label>
                        <textarea
                            id="banner-desc"
                            rows={2}
                            value={form.data.banner_description}
                            onChange={(e) =>
                                form.setData(
                                    'banner_description',
                                    e.target.value,
                                )
                            }
                            disabled={!canEdit}
                            className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                        />
                    </div>

                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Privacy Configuration
                            </Button>
                        </div>
                    ) : null}
                </form>

                <div className="space-y-4 rounded-xl border border-border bg-card p-6 lg:col-span-5">
                    <h2 className="font-display text-base font-semibold text-obsidian">
                        Authoritative Legal CMS Pages
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        Legal pages stay unpublished drafts until approved
                        through editorial review. Historical CRM enquiry records
                        preserve the exact notice version active at submission.
                    </p>
                    <div className="space-y-3">
                        {legalPages.map((page) => (
                            <div
                                key={page.id}
                                className="space-y-2 rounded-lg border border-border bg-background p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-semibold text-obsidian">
                                            {page.title}
                                        </p>
                                        <p className="font-mono text-xs text-muted-foreground">
                                            /{page.slug}{' '}
                                            {page.published_version
                                                ? `· Live ${page.published_version}`
                                                : ''}
                                        </p>
                                    </div>
                                    <StatusBadge value={page.status} />
                                </div>
                                <div className="flex gap-2">
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={page.edit_url}>
                                            Edit in Pages CMS
                                        </Link>
                                    </Button>
                                    <Button size="sm" variant="ghost" asChild>
                                        <Link href={page.preview_url}>
                                            Preview Draft
                                        </Link>
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AdminShell>
    );
}
