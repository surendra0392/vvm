import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import EditorialWorkflowBar from '@/components/admin/editorial-workflow-bar';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import RichTextEditor from '@/components/admin/rich-text-editor';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { EditorialContext, MediaAssignmentView } from '@/types/admin';

type IndustryDetail = {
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
    is_featured: boolean;
    sort_order: number;
    status: string;
    lock_version: number;
    service_ids: number[];
    faq_ids: number[];
    media_assignments: MediaAssignmentView[];
};

export default function IndustryShow({
    industry,
    editorial,
    options,
}: {
    industry: IndustryDetail;
    editorial: EditorialContext;
    options: {
        services: Array<{ id: number; name: string }>;
        faqs: Array<{ id: number; question: string; status: string }>;
    };
}) {
    const canEdit = useAdminPermissions().has('industries.update');

    const form = useForm({
        name: industry.name,
        slug: industry.slug,
        short_description: industry.short_description ?? '',
        introduction: industry.introduction ?? '',
        description: industry.description ?? '',
        eyebrow: industry.eyebrow ?? '',
        hero_heading: industry.hero_heading ?? '',
        hero_description: industry.hero_description ?? '',
        icon_key: industry.icon_key ?? '',
        is_featured: industry.is_featured,
        sort_order: industry.sort_order,
        lock_version: industry.lock_version,
        faq_ids: industry.faq_ids,
    });

    const [serviceIds, setServiceIds] = useState<number[]>(
        industry.service_ids,
    );

    const toggle = (list: number[], id: number) =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    return (
        <AdminShell
            title={industry.name}
            subtitle={`Canonical destination: /industries/${industry.slug}`}
            breadcrumbs={[
                { label: 'Industries', href: '/admin/industries' },
                { label: industry.name },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/industries/${industry.id}/preview`}>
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
                        form.patch(`/admin/industries/${industry.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-5"
                >
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Industry Working Draft
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Industry Name"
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
                    <RichTextEditor
                        label="Industry Detailed Overview"
                        value={form.data.description}
                        disabled={!canEdit}
                        error={form.errors.description}
                        onChange={(html) => form.setData('description', html)}
                    />
                    <fieldset className="space-y-2">
                        <legend className="text-xs font-semibold text-obsidian">
                            Assigned FAQs ({form.data.faq_ids.length})
                        </legend>
                        <div className="max-h-48 space-y-1.5 overflow-y-auto rounded-lg border border-border bg-background p-3">
                            {options.faqs.map((faq) => (
                                <label
                                    key={faq.id}
                                    className="flex items-start gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={form.data.faq_ids.includes(
                                            faq.id,
                                        )}
                                        onChange={() =>
                                            form.setData(
                                                'faq_ids',
                                                toggle(
                                                    form.data.faq_ids,
                                                    faq.id,
                                                ),
                                            )
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>{faq.question}</span>
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Industry Draft
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="space-y-3 rounded-xl border border-border bg-card p-5">
                    <div className="flex items-center justify-between">
                        <h2 className="font-heading text-sm font-semibold text-obsidian">
                            Authoritative Relevant Services ({serviceIds.length}
                            )
                        </h2>
                        {canEdit ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                onClick={() =>
                                    router.post(
                                        `/admin/industries/${industry.id}/services`,
                                        { service_ids: serviceIds },
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Sync Services
                            </Button>
                        ) : null}
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {options.services.map((s) => (
                            <label
                                key={s.id}
                                className="inline-flex items-center gap-1.5 rounded border border-border bg-background px-2.5 py-1.5 text-xs"
                            >
                                <input
                                    type="checkbox"
                                    disabled={!canEdit}
                                    checked={serviceIds.includes(s.id)}
                                    onChange={() =>
                                        setServiceIds(toggle(serviceIds, s.id))
                                    }
                                />
                                <span>{s.name}</span>
                            </label>
                        ))}
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Industry Media Assignments
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-2">
                        <MediaAssignmentPicker
                            assignableType="industry"
                            assignableId={industry.id}
                            collectionKey="hero"
                            label="Industry Hero Image"
                            assignments={industry.media_assignments}
                            visibilityFilter="public"
                            mimePrefix="image/"
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="industry"
                            assignableId={industry.id}
                            collectionKey="card"
                            label="Industry Card Thumbnail"
                            assignments={industry.media_assignments}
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
