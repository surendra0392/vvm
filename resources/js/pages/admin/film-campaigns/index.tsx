import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type CampaignRow = {
    id: number;
    title: string;
    slug: string;
    film_title: string;
    production_house: string | null;
    client_name: string | null;
    release_date: string | null;
    campaign_status: string;
    publication_status: string;
    is_demo: boolean;
    stages_count: number;
    activities_count: number;
    metrics_count: number;
};

export default function FilmCampaignsIndex({
    campaigns,
    clients,
    filters,
}: {
    campaigns: Paginated<CampaignRow>;
    clients: Array<{ id: number; name: string }>;
    filters: {
        search: string;
        campaign_status: string;
        publication_status: string;
    };
}) {
    const [search, setSearch] = useState(filters.search);
    const [campaignStatus, setCampaignStatus] = useState(
        filters.campaign_status,
    );
    const [pubStatus, setPubStatus] = useState(filters.publication_status);
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        title: '',
        film_title: '',
        production_house: '',
        client_id: '',
        language: '',
        genre: '',
        release_date: '',
        campaign_status: 'planned',
    });

    return (
        <AdminShell
            title="Film Campaigns"
            subtitle="Manage theatrical & OTT film promotional campaigns with operational lifecycle stages decoupled from public publication."
            breadcrumbs={[{ label: 'Film Campaigns' }]}
            actions={
                <Can permission="film-campaigns.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Film Campaign'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/film-campaigns', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Create Private Film Campaign (auto-provisions 3
                            standard stages)
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Campaign Title"
                                required
                                value={form.data.title}
                                error={form.errors.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            <Field
                                label="Film Title"
                                required
                                value={form.data.film_title}
                                error={form.errors.film_title}
                                onChange={(e) =>
                                    form.setData('film_title', e.target.value)
                                }
                            />
                            <Field
                                label="Production House"
                                value={form.data.production_house}
                                onChange={(e) =>
                                    form.setData(
                                        'production_house',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Client (optional)</Label>
                                <select
                                    value={form.data.client_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'client_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">None</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Language"
                                value={form.data.language}
                                onChange={(e) =>
                                    form.setData('language', e.target.value)
                                }
                            />
                            <Field
                                label="Release Date"
                                type="date"
                                value={form.data.release_date}
                                onChange={(e) =>
                                    form.setData('release_date', e.target.value)
                                }
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowCreate(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Create Campaign
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/film-campaigns',
                            {
                                search,
                                campaign_status: campaignStatus,
                                publication_status: pubStatus,
                            },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search campaign or film title..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        value={campaignStatus}
                        onChange={(e) => setCampaignStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All operational statuses</option>
                        <option value="planned">Planned</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="archived">Archived</option>
                    </select>
                    <select
                        value={pubStatus}
                        onChange={(e) => setPubStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All publication statuses</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Campaign / Film</th>
                                <th className="px-4 py-3">Operational</th>
                                <th className="px-4 py-3">
                                    Public Presentation
                                </th>
                                <th className="px-4 py-3">Execution</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {campaigns.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No film campaigns recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                campaigns.data.map((c) => (
                                    <tr key={c.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/film-campaigns/${c.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {c.title}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                Film: {c.film_title}
                                                {c.release_date
                                                    ? ` • Release: ${c.release_date}`
                                                    : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={c.campaign_status}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={c.publication_status}
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {c.stages_count} stages •{' '}
                                            {c.activities_count} activities •{' '}
                                            {c.metrics_count} metrics
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/film-campaigns/${c.id}`}
                                                >
                                                    Manage
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={campaigns} />
            </div>
        </AdminShell>
    );
}
