import { Link } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssignmentView } from '@/types/admin';

export default function FilmCampaignCoverage({
    campaign,
    coverage,
    pressMedia,
}: {
    campaign: { id: number; title: string; film_title: string };
    coverage: Array<{
        id: number;
        stage_title: string | null;
        activity_type: string;
        title: string;
        status: string;
        external_url: string | null;
    }>;
    pressMedia: MediaAssignmentView[];
}) {
    const canEdit = useAdminPermissions().has('film-campaigns.update');

    return (
        <AdminShell
            title={`Media Coverage: ${campaign.title}`}
            subtitle={`Press meets, media interviews, premiere events, and press kit assets for ${campaign.film_title}.`}
            breadcrumbs={[
                { label: 'Film Campaigns', href: '/admin/film-campaigns' },
                {
                    label: campaign.title,
                    href: `/admin/film-campaigns/${campaign.id}`,
                },
                { label: 'Media Coverage' },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/film-campaigns/${campaign.id}`}>
                        Back to Campaign
                    </Link>
                </Button>
            }
        >
            <div className="space-y-6">
                <section className="rounded-xl border border-border bg-card p-5">
                    <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                        Press & Premiere Coverage ({coverage.length})
                    </h2>
                    {coverage.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No press or media coverage activities logged yet.
                        </p>
                    ) : (
                        <div className="divide-y divide-border">
                            {coverage.map((c) => (
                                <div
                                    key={c.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {c.title}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {c.activity_type} •{' '}
                                            {c.stage_title ?? 'Unstaged'}
                                        </p>
                                    </div>
                                    <StatusBadge value={c.status} />
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <section className="rounded-xl border border-border bg-card p-5">
                    <MediaAssignmentPicker
                        assignableType="film-campaign"
                        assignableId={campaign.id}
                        collectionKey="press"
                        label="Press Clippings & Media Kit Assets"
                        multiple
                        assignments={pressMedia}
                        readOnly={!canEdit}
                    />
                </section>
            </div>
        </AdminShell>
    );
}
