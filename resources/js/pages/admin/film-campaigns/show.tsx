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

type CampaignDetail = {
    id: number;
    title: string;
    slug: string;
    film_title: string;
    production_house: string | null;
    client_id: number | null;
    portfolio_project_id: number | null;
    language: string | null;
    genre: string | null;
    release_date: string | null;
    campaign_overview: string | null;
    campaign_objectives: string | null;
    distribution_notes: string | null;
    campaign_status: string;
    publication_status: string;
    is_featured: boolean;
    is_demo: boolean;
    lock_version: number;
    service_ids: number[];
    stages: Array<{
        id: number;
        stage_type: string;
        title: string;
        description: string | null;
        start_date: string | null;
        end_date: string | null;
        status: string;
    }>;
    activities: Array<{
        id: number;
        film_campaign_stage_id: number | null;
        stage_title: string | null;
        activity_type: string;
        title: string;
        description: string | null;
        status: string;
        external_url: string | null;
        is_public: boolean;
    }>;
    metrics: Array<{
        id: number;
        label: string;
        display_value: string | null;
        unit: string | null;
        verification_status: string;
        is_public: boolean;
    }>;
    media_assignments: MediaAssignmentView[];
};

export default function FilmCampaignShow({
    campaign,
    editorial,
    options,
}: {
    campaign: CampaignDetail;
    editorial: EditorialContext;
    options: {
        clients: Array<{ id: number; name: string }>;
        projects: Array<{ id: number; title: string }>;
        services: Array<{ id: number; name: string }>;
        campaignStatuses: string[];
        workStatuses: string[];
        activityTypes: string[];
    };
}) {
    const canEdit = useAdminPermissions().has('film-campaigns.update');

    const form = useForm({
        title: campaign.title,
        film_title: campaign.film_title,
        production_house: campaign.production_house ?? '',
        client_id: campaign.client_id ? String(campaign.client_id) : '',
        portfolio_project_id: campaign.portfolio_project_id
            ? String(campaign.portfolio_project_id)
            : '',
        language: campaign.language ?? '',
        genre: campaign.genre ?? '',
        release_date: campaign.release_date ?? '',
        campaign_overview: campaign.campaign_overview ?? '',
        campaign_objectives: campaign.campaign_objectives ?? '',
        distribution_notes: campaign.distribution_notes ?? '',
        campaign_status: campaign.campaign_status,
        is_featured: campaign.is_featured,
        is_demo: campaign.is_demo,
        lock_version: campaign.lock_version,
        service_ids: campaign.service_ids,
    });

    const actForm = useForm({
        film_campaign_stage_id: campaign.stages[0]
            ? String(campaign.stages[0].id)
            : '',
        activity_type: options.activityTypes[0] ?? 'trailer_promotion',
        title: '',
        description: '',
        status: 'planned',
        external_url: '',
        is_public: false,
    });

    const metricForm = useForm({
        label: '',
        display_value: '',
        unit: '',
        is_public: true,
    });

    return (
        <AdminShell
            title={campaign.title}
            subtitle={`Film: ${campaign.film_title} • Operational status (${campaign.campaign_status}) is completely independent from public publication (${campaign.publication_status}).`}
            breadcrumbs={[
                { label: 'Film Campaigns', href: '/admin/film-campaigns' },
                { label: campaign.title },
            ]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" asChild>
                        <Link
                            href={`/admin/film-campaigns/${campaign.id}/preview`}
                        >
                            Preview Draft
                        </Link>
                    </Button>
                    <Button size="sm" variant="outline" asChild>
                        <Link
                            href={`/admin/film-campaigns/${campaign.id}/collaborations`}
                        >
                            Collaborations
                        </Link>
                    </Button>
                    <Button size="sm" variant="outline" asChild>
                        <Link
                            href={`/admin/film-campaigns/${campaign.id}/coverage`}
                        >
                            Media Coverage
                        </Link>
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">
                <EditorialWorkflowBar editorial={editorial} />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/film-campaigns/${campaign.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-5 rounded-xl border border-border bg-card p-5"
                >
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Campaign Overview & Operational Metadata
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Campaign Title"
                            required
                            disabled={!canEdit}
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                        />
                        <Field
                            label="Film Title"
                            required
                            disabled={!canEdit}
                            value={form.data.film_title}
                            onChange={(e) =>
                                form.setData('film_title', e.target.value)
                            }
                        />
                        <Field
                            label="Production House"
                            disabled={!canEdit}
                            value={form.data.production_house}
                            onChange={(e) =>
                                form.setData('production_house', e.target.value)
                            }
                        />
                        <div className="grid gap-2">
                            <Label>Operational Campaign Status</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.campaign_status}
                                onChange={(e) =>
                                    form.setData(
                                        'campaign_status',
                                        e.target.value,
                                    )
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                {options.campaignStatuses.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid gap-2">
                            <Label>Client</Label>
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
                            <Label>Linked Portfolio Project</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.portfolio_project_id}
                                onChange={(e) =>
                                    form.setData(
                                        'portfolio_project_id',
                                        e.target.value,
                                    )
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="">None</option>
                                {options.projects.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.title}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <RichTextEditor
                        label="Public Presentation Overview"
                        value={form.data.campaign_overview}
                        disabled={!canEdit}
                        onChange={(v) => form.setData('campaign_overview', v)}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="dist-notes">
                            Internal Distribution & Operational Notes (Private —
                            never published)
                        </Label>
                        <textarea
                            id="dist-notes"
                            rows={3}
                            disabled={!canEdit}
                            value={form.data.distribution_notes}
                            onChange={(e) =>
                                form.setData(
                                    'distribution_notes',
                                    e.target.value,
                                )
                            }
                            className="w-full rounded-md border border-input bg-background p-3 text-sm"
                        />
                    </div>

                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Campaign Details
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Lifecycle Stages ({campaign.stages.length})
                    </h2>
                    <div className="grid gap-3 md:grid-cols-3">
                        {campaign.stages.map((stage) => (
                            <div
                                key={stage.id}
                                className="space-y-2 rounded-lg border border-border bg-background p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-sm font-semibold text-obsidian">
                                        {stage.title}
                                    </p>
                                    <StatusBadge value={stage.status} />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    <code>{stage.stage_type}</code>
                                </p>
                                {canEdit ? (
                                    <select
                                        aria-label={`Status for ${stage.title}`}
                                        value={stage.status}
                                        onChange={(e) =>
                                            router.patch(
                                                `/admin/film-campaigns/${campaign.id}/stages/${stage.id}`,
                                                {
                                                    title: stage.title,
                                                    status: e.target.value,
                                                },
                                                { preserveScroll: true },
                                            )
                                        }
                                        className="h-8 w-full rounded border border-input bg-card px-2 text-xs"
                                    >
                                        {options.workStatuses.map((ws) => (
                                            <option key={ws} value={ws}>
                                                {ws}
                                            </option>
                                        ))}
                                    </select>
                                ) : null}
                            </div>
                        ))}
                    </div>
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Promotional Activities ({campaign.activities.length})
                    </h2>
                    {campaign.activities.length > 0 ? (
                        <div className="divide-y divide-border rounded-lg border border-border">
                            {campaign.activities.map((a) => (
                                <div
                                    key={a.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {a.title}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {a.stage_title ?? 'Unstaged'} •{' '}
                                            {a.activity_type} •{' '}
                                            {a.is_public
                                                ? 'Public eligible'
                                                : 'Private operational'}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge value={a.status} />
                                        {canEdit ? (
                                            <ConfirmAction
                                                label="Delete"
                                                message="Delete this campaign activity?"
                                                onConfirm={() =>
                                                    router.delete(
                                                        `/admin/film-campaigns/${campaign.id}/activities/${a.id}`,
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
                                actForm.post(
                                    `/admin/film-campaigns/${campaign.id}/activities`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () =>
                                            actForm.reset(
                                                'title',
                                                'description',
                                                'external_url',
                                            ),
                                    },
                                );
                            }}
                            className="grid gap-3 rounded-lg border border-border bg-background p-4 md:grid-cols-4"
                        >
                            <Field
                                label="Activity Title"
                                required
                                value={actForm.data.title}
                                onChange={(e) =>
                                    actForm.setData('title', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Stage</Label>
                                <select
                                    value={actForm.data.film_campaign_stage_id}
                                    onChange={(e) =>
                                        actForm.setData(
                                            'film_campaign_stage_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-2 text-xs"
                                >
                                    {campaign.stages.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Activity Type</Label>
                                <select
                                    value={actForm.data.activity_type}
                                    onChange={(e) =>
                                        actForm.setData(
                                            'activity_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-2 text-xs"
                                >
                                    {options.activityTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex flex-col justify-end gap-2">
                                <label className="inline-flex items-center gap-1.5 text-xs">
                                    <input
                                        type="checkbox"
                                        checked={actForm.data.is_public}
                                        onChange={(e) =>
                                            actForm.setData(
                                                'is_public',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    Public eligible
                                </label>
                                <Button
                                    type="submit"
                                    disabled={actForm.processing}
                                >
                                    Add Activity
                                </Button>
                            </div>
                        </form>
                    ) : null}
                </section>

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Campaign Metrics ({campaign.metrics.length})
                    </h2>
                    {campaign.metrics.map((m) => (
                        <div
                            key={m.id}
                            className="flex items-center justify-between rounded-lg border border-border bg-background px-3 py-2 text-xs"
                        >
                            <span>
                                <strong>{m.label}:</strong> {m.display_value}{' '}
                                {m.unit ?? ''}
                            </span>
                            <div className="flex items-center gap-2">
                                <StatusBadge value={m.verification_status} />
                                {m.verification_status !== 'verified' ? (
                                    <Can permission="film-campaigns.verify-metrics">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            onClick={() =>
                                                router.post(
                                                    `/admin/film-campaigns/${campaign.id}/metrics/${m.id}/verify`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Verify
                                        </Button>
                                    </Can>
                                ) : null}
                            </div>
                        </div>
                    ))}
                    {canEdit ? (
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                metricForm.post(
                                    `/admin/film-campaigns/${campaign.id}/metrics`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => metricForm.reset(),
                                    },
                                );
                            }}
                            className="grid gap-3 md:grid-cols-4"
                        >
                            <Field
                                label="Label"
                                required
                                value={metricForm.data.label}
                                onChange={(e) =>
                                    metricForm.setData('label', e.target.value)
                                }
                            />
                            <Field
                                label="Value"
                                required
                                value={metricForm.data.display_value}
                                onChange={(e) =>
                                    metricForm.setData(
                                        'display_value',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Unit"
                                value={metricForm.data.unit}
                                onChange={(e) =>
                                    metricForm.setData('unit', e.target.value)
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

                <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                    <h2 className="font-heading text-base font-semibold text-obsidian">
                        Campaign Media & Posters
                    </h2>
                    <div className="grid gap-4 lg:grid-cols-2">
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="poster"
                            label="Official Campaign Poster"
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="hero"
                            label="Hero Banner"
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="gallery"
                            label="Campaign Stills & Gallery"
                            multiple
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="press"
                            label="Press & Premiere Stills"
                            multiple
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="video"
                            label="Campaign Video"
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                        <MediaAssignmentPicker
                            assignableType="film-campaign"
                            assignableId={campaign.id}
                            collectionKey="thumbnail"
                            label="Video Poster"
                            assignments={campaign.media_assignments}
                            readOnly={!canEdit}
                        />
                    </div>
                </section>
            </div>
        </AdminShell>
    );
}
