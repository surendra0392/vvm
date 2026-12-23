import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import EditorialWorkflowBar from '@/components/admin/editorial-workflow-bar';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import RichTextEditor from '@/components/admin/rich-text-editor';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { EditorialContext, MediaAssignmentView } from '@/types/admin';

type ServiceDetail = {
    id: number;
    name: string;
    slug: string;
    short_description: string | null;
    introduction: string | null;
    description: string | null;
    eyebrow: string | null;
    hero_heading: string | null;
    hero_description: string | null;
    icon_key: string | null;
    template_key: string | null;
    destination_type: string;
    destination_url: string | null;
    is_featured: boolean;
    sort_order: number;
    status: string;
    lock_version: number;
    industry_ids: number[];
    related_service_ids: number[];
    faq_ids: number[];
    portfolio_projects: Array<{
        id: number;
        title: string;
        status: string;
        confidentiality_level: string;
    }>;
    media_assignments: MediaAssignmentView[];
};

export default function ServiceShow({
    service,
    editorial,
    options,
}: {
    service: ServiceDetail;
    editorial: EditorialContext;
    options: {
        industries: Array<{ id: number; name: string }>;
        services: Array<{ id: number; name: string }>;
        faqs: Array<{ id: number; question: string; status: string }>;
    };
}) {
    const canEdit = useAdminPermissions().has('services.update');

    const form = useForm({
        name: service.name,
        slug: service.slug,
        short_description: service.short_description ?? '',
        introduction: service.introduction ?? '',
        description: service.description ?? '',
        eyebrow: service.eyebrow ?? '',
        hero_heading: service.hero_heading ?? '',
        hero_description: service.hero_description ?? '',
        icon_key: service.icon_key ?? '',
        template_key: service.template_key ?? '',
        is_featured: service.is_featured,
        sort_order: service.sort_order,
        lock_version: service.lock_version,
        related_service_ids: service.related_service_ids,
    });

    const [industryIds, setIndustryIds] = useState<number[]>(
        service.industry_ids,
    );
    const [faqIds, setFaqIds] = useState<number[]>(service.faq_ids);

    const toggle = (list: number[], id: number) =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    return (
        <AdminShell
            title={service.name}
            subtitle={
                service.destination_type === 'dedicated_page'
                    ? `Canonical destination: ${service.destination_url ?? '/film-promotions'} (Dedicated Page — no duplicate service detail route)`
                    : `Canonical destination: /services/${service.slug}`
            }
            breadcrumbs={[
                { label: 'Services', href: '/admin/services' },
                { label: service.name },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/services/${service.id}/preview`}>
                        Preview Draft
                    </Link>
                </Button>
            }
        >
            <div className="space-y-6">
                <EditorialWorkflowBar editorial={editorial} />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/services/${service.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-5"
                >
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Service Working Draft
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Service Name"
                            required
                            disabled={!canEdit}
                            value={form.data.name}
                            error={form.errors.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <Field
                            label="Slug"
                            required
                            disabled={!canEdit}
                            value={form.data.slug}
                            error={form.errors.slug}
                            onChange={(e) =>
                                form.setData('slug', e.target.value)
                            }
                        />
                        <Field
                            label="Eyebrow"
                            disabled={!canEdit}
                            value={form.data.eyebrow}
                            onChange={(e) =>
                                form.setData('eyebrow', e.target.value)
                            }
                        />
                        <Field
                            label="Hero Heading"
                            disabled={!canEdit}
                            value={form.data.hero_heading}
                            onChange={(e) =>
                                form.setData('hero_heading', e.target.value)
                            }
                        />
                        <Field
                            label="Short Description"
                            disabled={!canEdit}
                            value={form.data.short_description}
                            onChange={(e) =>
                                form.setData(
                                    'short_description',
                                    e.target.value,
                                )
                            }
                        />
                        <Field
                            label="Display Order"
                            type="number"
                            disabled={!canEdit}
                            value={String(form.data.sort_order)}
                            onChange={(e) =>
                                form.setData(
                                    'sort_order',
                                    Number(e.target.value),
                                )
                            }
                        />
                    </div>
                    <Field
                        label="Hero Description"
                        disabled={!canEdit}
                        value={form.data.hero_description}
                        onChange={(e) =>
                            form.setData('hero_description', e.target.value)
                        }
                    />
                    <RichTextEditor
                        label="Service Detailed Description"
                        value={form.data.description}
                        disabled={!canEdit}
                        error={form.errors.description}
                        onChange={(html) => form.setData('description', html)}
                    />
                    <label className="inline-flex items-center gap-2 text-xs font-medium">
                        <input
                            type="checkbox"
                            disabled={!canEdit}
                            checked={form.data.is_featured}
                            onChange={(e) =>
                                form.setData('is_featured', e.target.checked)
                            }
                        />
                        Feature service on homepage / overview
                    </label>
                    <fieldset className="space-y-2">
                        <legend className="text-xs font-semibold text-obsidian">
                            Related Services
                        </legend>
                        <div className="flex flex-wrap gap-2">
                            {options.services.map((rel) => (
                                <label
                                    key={rel.id}
                                    className="inline-flex items-center gap-1.5 rounded border border-border bg-background px-2.5 py-1 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={form.data.related_service_ids.includes(
                                            rel.id,
                                        )}
                                        onChange={() =>
                                            form.setData(
                                                'related_service_ids',
                                                toggle(
                                                    form.data
                                                        .related_service_ids,
                                                    rel.id,
                                                ),
                                            )
                                        }
                                    />
                                    <span>{rel.name}</span>
                                </label>
                            ))}
                        </div>
                    </fieldset>

                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Service Draft
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="grid gap-5 lg:grid-cols-2">
                    <div className="space-y-3 rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="font-heading text-sm font-semibold text-obsidian">
                                Authoritative Industry Assignments (
                                {industryIds.length})
                            </h2>
                            {canEdit ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="secondary"
                                    onClick={() =>
                                        router.post(
                                            `/admin/services/${service.id}/industries`,
                                            { industry_ids: industryIds },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Sync Industries
                                </Button>
                            ) : null}
                        </div>
                        <div className="space-y-2">
                            {options.industries.map((ind) => (
                                <label
                                    key={ind.id}
                                    className="flex items-center gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={industryIds.includes(ind.id)}
                                        onChange={() =>
                                            setIndustryIds(
                                                toggle(industryIds, ind.id),
                                            )
                                        }
                                    />
                                    <span>{ind.name}</span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <div className="space-y-3 rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="font-heading text-sm font-semibold text-obsidian">
                                Assigned FAQs ({faqIds.length})
                            </h2>
                            {canEdit ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="secondary"
                                    onClick={() =>
                                        router.post(
                                            `/admin/services/${service.id}/faqs`,
                                            { faq_ids: faqIds },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Sync FAQs
                                </Button>
                            ) : null}
                        </div>
                        <div className="max-h-56 space-y-2 overflow-y-auto">
                            {options.faqs.map((faq) => (
                                <label
                                    key={faq.id}
                                    className="flex items-start gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={faqIds.includes(faq.id)}
                                        onChange={() =>
                                            setFaqIds(toggle(faqIds, faq.id))
                                        }
                                        className="mt-0.5"
                                    />
                                    <span className="flex-1">
                                        {faq.question}
                                    </span>
                                    <StatusBadge value={faq.status} />
                                </label>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Service Media Assignments
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-2">
                        <MediaAssignmentPicker
                            assignableType="service"
                            assignableId={service.id}
                            collectionKey="hero"
                            label="Service Hero Image"
                            assignments={service.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="service"
                            assignableId={service.id}
                            collectionKey="card"
                            label="Service Card Thumbnail"
                            assignments={service.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                    </div>
                </section>
            </div>
        </AdminShell>
    );
}
