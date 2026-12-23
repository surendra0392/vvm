import { Link } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';

export default function FilmCampaignCollaborations({
    campaign,
    collaborations,
}: {
    campaign: { id: number; title: string; film_title: string };
    collaborations: Array<{
        id: number;
        stage_title: string | null;
        activity_type: string;
        title: string;
        description: string | null;
        status: string;
        is_public: boolean;
    }>;
}) {
    return (
        <AdminShell
            title={`Collaborations: ${campaign.title}`}
            subtitle={`Influencer and celebrity collaboration activities for ${campaign.film_title}.`}
            breadcrumbs={[
                { label: 'Film Campaigns', href: '/admin/film-campaigns' },
                {
                    label: campaign.title,
                    href: `/admin/film-campaigns/${campaign.id}`,
                },
                { label: 'Collaborations' },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/film-campaigns/${campaign.id}`}>
                        Back to Campaign
                    </Link>
                </Button>
            }
        >
            <div className="rounded-xl border border-border bg-card p-5">
                {collaborations.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No influencer or celebrity collaborations recorded yet.
                        Add them under Campaign Activities.
                    </p>
                ) : (
                    <div className="divide-y divide-border">
                        {collaborations.map((c) => (
                            <div
                                key={c.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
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
            </div>
        </AdminShell>
    );
}
