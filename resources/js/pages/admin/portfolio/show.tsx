import { Link, router, useForm } from '@inertiajs/react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import EditorialWorkflowBar from '@/components/admin/editorial-workflow-bar';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import RichTextEditor from '@/components/admin/rich-text-editor';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { EditorialContext, MediaAssignmentView } from '@/types/admin';

type ProjectDetail = {
    id: number;
    title: string;
    slug: string;
    client_id: number | null;
    display_client_name: string | null;
    project_type: string;
    short_description: string | null;
    overview: string | null;
    location: string | null;
    project_date: string | null;
    external_project_url: string | null;
    confidentiality_level: string;
    is_featured: boolean;
    is_demo: boolean;
    status: string;
    lock_version: number;
    category_ids: number[];
    service_ids: number[];
    industry_ids: number[];
    media_assignments: MediaAssignmentView[];
    case_study: {
        id: number;
        challenge: string | null;
        objectives: string | null;
        strategy: string | null;
        execution: string | null;
        outcomes: string | null;
        conclusion: string | null;
        status: string;
        lock_version: number;
    } | null;
    metrics: Array<{
        id: number;
        label: string;
        numeric_value: string | number | null;
        display_value: string | null;
        unit: string | null;
        measurement_period: string | null;
        source_description: string | null;
        verification_status: string;
        is_public: boolean;
    }>;
};

export default function PortfolioShow({
    project,
    editorial,
    caseStudyEditorial,
    options,
}: {
    project: ProjectDetail;
    editorial: EditorialContext;
    caseStudyEditorial: EditorialContext | null;
    options: {
        clients: Array<{ id: number; name: string }>;
        categories: Array<{ id: number; name: string }>;
        services: Array<{ id: number; name: string }>;
        industries: Array<{ id: number; name: string }>;
    };
}) {
    const perms = useAdminPermissions();
    const canEdit = perms.has('portfolio.update');
    const canEditCaseStudy = perms.has('case-studies.update');

    const form = useForm({
        title: project.title,
        slug: project.slug,
        client_id: project.client_id ? String(project.client_id) : '',
        display_client_name: project.display_client_name ?? '',
        project_type: project.project_type,
        short_description: project.short_description ?? '',
        overview: project.overview ?? '',
        location: project.location ?? '',
        project_date: project.project_date ?? '',
        external_project_url: project.external_project_url ?? '',
        confidentiality_level: project.confidentiality_level,
        is_featured: project.is_featured,
        is_demo: project.is_demo,
        lock_version: project.lock_version,
        category_ids: project.category_ids,
        service_ids: project.service_ids,
        industry_ids: project.industry_ids,
    });

    const csForm = useForm({
        challenge: project.case_study?.challenge ?? '',
        objectives: project.case_study?.objectives ?? '',
        strategy: project.case_study?.strategy ?? '',
        execution: project.case_study?.execution ?? '',
        outcomes: project.case_study?.outcomes ?? '',
        conclusion: project.case_study?.conclusion ?? '',
        lock_version: project.case_study?.lock_version ?? 1,
    });

    const metricForm = useForm({
        label: '',
        display_value: '',
        unit: '',
        measurement_period: '',
        source_description: '',
        is_public: true,
    });

    const toggle = (list: number[], id: number) =>
        list.includes(id) ? list.filter((x) => x !== id) : [...list, id];

    return (
        <AdminShell
            title={project.title}
            subtitle={`Confidentiality: ${project.confidentiality_level} • ${project.is_demo ? 'Demo record (never publicly visible)' : 'Client portfolio project'}`}
            breadcrumbs={[
                { label: 'Portfolio', href: '/admin/portfolio' },
                { label: project.title },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/portfolio/${project.id}/preview`}>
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
                        form.patch(`/admin/portfolio/${project.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-5"
                >
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Project Details & Governance
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Title"
                            required
                            disabled={!canEdit}
                            value={form.data.title}
                            error={form.errors.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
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
                        <div className="grid gap-2">
                            <Label>Associated Client</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.client_id}
                                onChange={(e) =>
                                    form.setData('client_id', e.target.value)
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="">None</option>
                                {options.clients.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-2">
                            <Label>Confidentiality Level</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.confidentiality_level}
                                onChange={(e) =>
                                    form.setData(
                                        'confidentiality_level',
                                        e.target.value,
                                    )
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="public">Public Eligible</option>
                                <option value="internal">Internal</option>
                                <option value="confidential">
                                    Confidential
                                </option>
                            </select>
                        </div>
                        <Field
                            label="Project Type"
                            disabled={!canEdit}
                            value={form.data.project_type}
                            onChange={(e) =>
                                form.setData('project_type', e.target.value)
                            }
                        />
                        <Field
                            label="External Project URL (HTTPS only)"
                            disabled={!canEdit}
                            value={form.data.external_project_url}
                            onChange={(e) =>
                                form.setData(
                                    'external_project_url',
                                    e.target.value,
                                )
                            }
                        />
                    </div>
                    <Field
                        label="Short Description"
                        disabled={!canEdit}
                        value={form.data.short_description}
                        onChange={(e) =>
                            form.setData('short_description', e.target.value)
                        }
                    />
                    <RichTextEditor
                        label="Project Overview"
                        value={form.data.overview}
                        disabled={!canEdit}
                        onChange={(html) => form.setData('overview', html)}
                    />
                    <div className="grid gap-4 md:grid-cols-3">
                        <fieldset className="space-y-1.5">
                            <legend className="text-xs font-semibold text-obsidian">
                                Categories
                            </legend>
                            {options.categories.map((c) => (
                                <label
                                    key={c.id}
                                    className="flex items-center gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={form.data.category_ids.includes(
                                            c.id,
                                        )}
                                        onChange={() =>
                                            form.setData(
                                                'category_ids',
                                                toggle(
                                                    form.data.category_ids,
                                                    c.id,
                                                ),
                                            )
                                        }
                                    />
                                    <span>{c.name}</span>
                                </label>
                            ))}
                        </fieldset>
                        <fieldset className="space-y-1.5">
                            <legend className="text-xs font-semibold text-obsidian">
                                Services
                            </legend>
                            {options.services.map((s) => (
                                <label
                                    key={s.id}
                                    className="flex items-center gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={form.data.service_ids.includes(
                                            s.id,
                                        )}
                                        onChange={() =>
                                            form.setData(
                                                'service_ids',
                                                toggle(
                                                    form.data.service_ids,
                                                    s.id,
                                                ),
                                            )
                                        }
                                    />
                                    <span>{s.name}</span>
                                </label>
                            ))}
                        </fieldset>
                        <fieldset className="space-y-1.5">
                            <legend className="text-xs font-semibold text-obsidian">
                                Industries
                            </legend>
                            {options.industries.map((ind) => (
                                <label
                                    key={ind.id}
                                    className="flex items-center gap-2 text-xs"
                                >
                                    <input
                                        type="checkbox"
                                        disabled={!canEdit}
                                        checked={form.data.industry_ids.includes(
                                            ind.id,
                                        )}
                                        onChange={() =>
                                            form.setData(
                                                'industry_ids',
                                                toggle(
                                                    form.data.industry_ids,
                                                    ind.id,
                                                ),
                                            )
                                        }
                                    />
                                    <span>{ind.name}</span>
                                </label>
                            ))}
                        </fieldset>
                    </div>
                    <div className="flex flex-wrap gap-5 text-xs">
                        <label className="inline-flex items-center gap-2">
                            <input
                                type="checkbox"
                                disabled={!canEdit}
                                checked={form.data.is_featured}
                                onChange={(e) =>
                                    form.setData(
                                        'is_featured',
                                        e.target.checked,
                                    )
                                }
                            />
                            Featured project
                        </label>
                        <label className="inline-flex items-center gap-2">
                            <input
                                type="checkbox"
                                disabled={!canEdit}
                                checked={form.data.is_demo}
                                onChange={(e) =>
                                    form.setData('is_demo', e.target.checked)
                                }
                            />
                            Mark as demo record (blocks public publication)
                        </label>
                    </div>
                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Project Draft
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Project Media & Gallery
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-2">
                        <MediaAssignmentPicker
                            assignableType="portfolio-project"
                            assignableId={project.id}
                            collectionKey="hero"
                            label="Hero / Cover Image"
                            assignments={project.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="portfolio-project"
                            assignableId={project.id}
                            collectionKey="card"
                            label="Card Thumbnail"
                            assignments={project.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="portfolio-project"
                            assignableId={project.id}
                            collectionKey="gallery"
                            label="Project Gallery"
                            multiple
                            assignments={project.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="portfolio-project"
                            assignableId={project.id}
                            collectionKey="video"
                            label="Project Video"
                            assignments={project.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="portfolio-project"
                            assignableId={project.id}
                            collectionKey="poster"
                            label="Video Poster"
                            assignments={project.media_assignments}
                            readOnly={!canEdit}
                        />
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Structured Case Study
                    </h2>
                    {caseStudyEditorial ? (
                        <EditorialWorkflowBar editorial={caseStudyEditorial} />
                    ) : null}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            csForm.post(
                                `/admin/portfolio/${project.id}/case-study`,
                                { preserveScroll: true },
                            );
                        }}
                        className="space-y-4"
                    >
                        <RichTextEditor
                            label="Challenge"
                            value={csForm.data.challenge}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('challenge', v)}
                        />
                        <RichTextEditor
                            label="Objectives"
                            value={csForm.data.objectives}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('objectives', v)}
                        />
                        <RichTextEditor
                            label="Strategy"
                            value={csForm.data.strategy}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('strategy', v)}
                        />
                        <RichTextEditor
                            label="Execution"
                            value={csForm.data.execution}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('execution', v)}
                        />
                        <RichTextEditor
                            label="Outcomes"
                            value={csForm.data.outcomes}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('outcomes', v)}
                        />
                        <RichTextEditor
                            label="Conclusion"
                            value={csForm.data.conclusion}
                            disabled={!canEditCaseStudy}
                            onChange={(v) => csForm.setData('conclusion', v)}
                        />
                        {canEditCaseStudy ? (
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={csForm.processing}
                                >
                                    Save Case Study Draft
                                </Button>
                            </div>
                        ) : null}
                    </form>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Project Metrics ({project.metrics.length})
                    </h2>
                    <p className="text-xs text-muted-foreground">
                        Unverified metrics never appear publicly even when the
                        project is published.
                    </p>
                    {project.metrics.length > 0 ? (
                        <div className="divide-y divide-border rounded-lg border border-border">
                            {project.metrics.map((m) => (
                                <div
                                    key={m.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {m.label}:{' '}
                                            {m.display_value ??
                                                m.numeric_value ??
                                                '—'}{' '}
                                            {m.unit ?? ''}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {m.measurement_period ?? ''}
                                            {m.source_description
                                                ? ` • Source: ${m.source_description}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge
                                            value={m.verification_status}
                                        />
                                        <Can permission="portfolio.verify-metrics">
                                            {m.verification_status !==
                                            'verified' ? (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="secondary"
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/portfolio/${project.id}/metrics/${m.id}/verify`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    Verify
                                                </Button>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/portfolio/${project.id}/metrics/${m.id}/revoke`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    Revoke
                                                </Button>
                                            )}
                                        </Can>
                                        {canEdit ? (
                                            <ConfirmAction
                                                label="Delete"
                                                message="Delete this metric?"
                                                onConfirm={() =>
                                                    router.delete(
                                                        `/admin/portfolio/${project.id}/metrics/${m.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        ) : null}
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : null}

                    {canEdit ? (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                metricForm.post(
                                    `/admin/portfolio/${project.id}/metrics`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => metricForm.reset(),
                                    },
                                );
                            }}
                            className="grid gap-3 rounded-lg border border-border bg-background p-4 md:grid-cols-4"
                        >
                            <Field
                                label="Metric Label"
                                required
                                value={metricForm.data.label}
                                onChange={(e) =>
                                    metricForm.setData('label', e.target.value)
                                }
                            />
                            <Field
                                label="Display Value"
                                required
                                placeholder="e.g. 2.4M"
                                value={metricForm.data.display_value}
                                onChange={(e) =>
                                    metricForm.setData(
                                        'display_value',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Measurement Period"
                                placeholder="e.g. Q1 2026"
                                value={metricForm.data.measurement_period}
                                onChange={(e) =>
                                    metricForm.setData(
                                        'measurement_period',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="flex items-end">
                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={metricForm.processing}
                                >
                                    Add Metric
                                </Button>
                            </div>
                        </form>
                    ) : null}
                </section>
            </div>
        </AdminShell>
    );
}
