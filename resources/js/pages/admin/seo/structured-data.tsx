import { useForm } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

export default function StructuredDataPage({
    flags,
    previewGraphs,
}: {
    flags: Record<string, boolean>;
    previewGraphs: Array<Record<string, unknown>>;
}) {
    const canEdit = useAdminPermissions().has('seo.update');
    const form = useForm({
        enable_organization: Boolean(flags.enable_organization ?? true),
        enable_website: Boolean(flags.enable_website ?? true),
        enable_breadcrumbs: Boolean(flags.enable_breadcrumbs ?? true),
        enable_services: Boolean(flags.enable_services ?? true),
        enable_creative_work: Boolean(flags.enable_creative_work ?? true),
        enable_video: Boolean(flags.enable_video ?? true),
        enable_faq: Boolean(flags.enable_faq ?? true),
        include_phone: Boolean(flags.include_phone ?? false),
        include_address: Boolean(flags.include_address ?? false),
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/admin/seo/structured-data');
    };

    const items: Array<{
        key: keyof typeof form.data;
        label: string;
        desc: string;
    }> = [
        {
            key: 'enable_organization',
            label: 'Organization Graph (@id: #organization)',
            desc: 'Publishes verified agency name, URL, confirmed email, approved logo, and verified social profiles.',
        },
        {
            key: 'enable_website',
            label: 'WebSite Graph (@id: #website)',
            desc: 'Links pages to Visual Vibe Media publisher identity without fabricated SearchAction widgets.',
        },
        {
            key: 'enable_breadcrumbs',
            label: 'BreadcrumbList Graph',
            desc: 'Emits ordered Schema.org breadcrumbs aligned with visible page navigation.',
        },
        {
            key: 'enable_services',
            label: 'Service Graph',
            desc: 'Emits typed Service metadata across all 9 services, preserving /film-promotions canonical authority.',
        },
        {
            key: 'enable_creative_work',
            label: 'CreativeWork Graph (Portfolio Projects)',
            desc: 'Published only on public, non-demo portfolio case study detail pages.',
        },
        {
            key: 'enable_video',
            label: 'VideoObject Graph',
            desc: 'Generated strictly when a published video asset or approved embed with verified metadata exists.',
        },
        {
            key: 'enable_faq',
            label: 'FAQPage Graph',
            desc: 'Includes only published, visible FAQs rendered on the public page.',
        },
        {
            key: 'include_phone',
            label: 'Include Confirmed Telephone in Organization Schema',
            desc: 'Only outputs telephone when a confirmed number exists in Company Settings.',
        },
        {
            key: 'include_address',
            label: 'Include Confirmed Postal Address in Organization Schema',
            desc: 'Only outputs PostalAddress when confirmed studio location fields exist.',
        },
    ];

    return (
        <AdminShell
            title="Structured Data (Schema.org JSON-LD)"
            subtitle="Controlled, typed JSON-LD configuration preventing arbitrary script injection and unconfirmed claims."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Structured Data' },
            ]}
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <form
                    onSubmit={submit}
                    className="space-y-4 rounded-xl border border-border bg-card p-6 lg:col-span-6"
                >
                    {items.map((item) => (
                        <label
                            key={item.key}
                            className="flex items-start justify-between gap-4 rounded-lg border border-border bg-background p-4"
                        >
                            <div>
                                <p className="text-sm font-medium text-obsidian">
                                    {item.label}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {item.desc}
                                </p>
                            </div>
                            <input
                                type="checkbox"
                                checked={form.data[item.key]}
                                disabled={!canEdit}
                                onChange={(e) =>
                                    form.setData(item.key, e.target.checked)
                                }
                                className="mt-1 h-4 w-4"
                            />
                        </label>
                    ))}

                    {canEdit ? (
                        <div className="flex justify-end pt-2">
                            <Button type="submit" disabled={form.processing}>
                                Save Structured Data Configuration
                            </Button>
                        </div>
                    ) : null}
                </form>

                <div className="space-y-4 rounded-xl border border-border bg-card p-6 lg:col-span-6">
                    <div className="border-b border-border pb-3">
                        <h2 className="font-display text-base font-semibold text-obsidian">
                            Effective Homepage JSON-LD Output Preview
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Serialized via typed server DTOs — zero arbitrary
                            HTML or unverified star ratings allowed.
                        </p>
                    </div>
                    <pre className="max-h-[540px] overflow-auto rounded-lg bg-obsidian p-4 text-xs text-ivory">
                        {JSON.stringify(previewGraphs, null, 2)}
                    </pre>
                </div>
            </div>
        </AdminShell>
    );
}
