import { router, useForm } from '@inertiajs/react';
import { RefreshCw, ShieldAlert } from 'lucide-react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type SitemapMeta = {
    sitemap_url: string;
    url_count: number;
    generated_at: string;
    by_type: Record<string, number>;
    excluded_summary: Record<string, number>;
    entries: Array<{
        loc: string;
        path: string;
        type: string;
        title: string;
        lastmod: string | null;
    }>;
};

export default function SitemapAndRobotsPage({
    sitemap,
    sitemapXmlPreview,
    robots,
}: {
    sitemap: SitemapMeta;
    sitemapXmlPreview: string;
    robots: {
        allow_indexing: boolean;
        robots_custom_rules: string;
        environment: string;
        is_production: boolean;
        effective_robots_txt: string;
    };
}) {
    const canRegenerate = useAdminPermissions().has('seo.sitemap.manage');
    const canManageIndexing = useAdminPermissions().has('seo.indexing.manage');

    const form = useForm({
        allow_indexing: robots.allow_indexing,
        robots_custom_rules: robots.robots_custom_rules,
    });

    const regenerate = () => {
        router.post('/admin/seo/sitemap/regenerate');
    };

    const submitRobots = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/admin/seo/robots');
    };

    return (
        <AdminShell
            title="XML Sitemap & Robots.txt Policy"
            subtitle="Inspect eligible sitemap URLs, invalidate cached XML, and control the production search indexing release gate."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Sitemap & Robots' },
            ]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <a href="/sitemap.xml" target="_blank" rel="noreferrer">
                            Open /sitemap.xml
                        </a>
                    </Button>
                    <Button size="sm" variant="outline" asChild>
                        <a href="/robots.txt" target="_blank" rel="noreferrer">
                            Open /robots.txt
                        </a>
                    </Button>
                    {canRegenerate ? (
                        <Button size="sm" onClick={regenerate}>
                            <RefreshCw className="mr-1.5 h-3.5 w-3.5" />
                            Regenerate Sitemap
                        </Button>
                    ) : null}
                </div>
            }
        >
            <div className="grid gap-6 lg:grid-cols-12">
                <div className="space-y-6 lg:col-span-7">
                    <div className="rounded-xl border border-border bg-card p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-4">
                            <div>
                                <h2 className="font-display text-base font-semibold text-obsidian">
                                    Eligible Sitemap Entries (
                                    {sitemap.url_count})
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Last generated: {sitemap.generated_at} ·
                                    Only published, indexable, non-confidential
                                    URLs included.
                                </p>
                            </div>
                        </div>

                        <div className="mt-4 grid grid-cols-2 gap-3 text-xs sm:grid-cols-5">
                            {Object.entries(sitemap.by_type).map(
                                ([k, count]) => (
                                    <div
                                        key={k}
                                        className="rounded-lg border border-border bg-background p-3"
                                    >
                                        <p className="text-muted-foreground uppercase">
                                            {k}
                                        </p>
                                        <p className="mt-1 font-display text-lg font-semibold text-obsidian">
                                            {count}
                                        </p>
                                    </div>
                                ),
                            )}
                        </div>

                        {sitemap.entries.length === 0 ? (
                            <p className="mt-4 text-sm text-muted-foreground">
                                No eligible published indexable URLs currently
                                qualify for sitemap emission.
                            </p>
                        ) : (
                            <div className="mt-4 max-h-72 overflow-auto rounded-lg border border-border">
                                <table className="w-full text-left text-xs">
                                    <thead className="border-b border-border bg-muted/40">
                                        <tr>
                                            <th className="px-3 py-2">URL</th>
                                            <th className="px-3 py-2">Type</th>
                                            <th className="px-3 py-2">
                                                Lastmod
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {sitemap.entries.map((entry) => (
                                            <tr key={entry.loc}>
                                                <td className="px-3 py-2 font-mono text-obsidian">
                                                    {entry.loc}
                                                </td>
                                                <td className="px-3 py-2 uppercase">
                                                    {entry.type}
                                                </td>
                                                <td className="px-3 py-2 text-muted-foreground">
                                                    {entry.lastmod ?? '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        <div className="mt-4 rounded-lg bg-muted/50 p-3 text-xs text-muted-foreground">
                            <strong className="text-obsidian">
                                Exclusions enforced:
                            </strong>{' '}
                            {sitemap.excluded_summary.unpublished_pages}{' '}
                            unpublished page(s),{' '}
                            {sitemap.excluded_summary.unpublished_services}{' '}
                            unpublished service(s),{' '}
                            {sitemap.excluded_summary.unpublished_industries}{' '}
                            unpublished industry(ies),{' '}
                            {sitemap.excluded_summary.private_or_demo_projects}{' '}
                            private/demo project(s),{' '}
                            {
                                sitemap.excluded_summary
                                    .dedicated_film_service_alias
                            }{' '}
                            dedicated Film Promotions alias,{' '}
                            {sitemap.excluded_summary.redirect_sources}{' '}
                            redirected source(s).
                        </div>
                    </div>

                    <div className="rounded-xl border border-border bg-card p-6">
                        <h3 className="font-display text-sm font-semibold text-obsidian">
                            XML Document Preview
                        </h3>
                        <pre className="mt-3 max-h-64 overflow-auto rounded-lg bg-obsidian p-4 text-xs text-ivory">
                            {sitemapXmlPreview}
                        </pre>
                    </div>
                </div>

                <div className="space-y-6 lg:col-span-5">
                    <form
                        onSubmit={submitRobots}
                        className="space-y-4 rounded-xl border border-border bg-card p-6"
                    >
                        <div className="flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3.5 text-xs text-amber-950">
                            <ShieldAlert className="mt-0.5 h-4 w-4 shrink-0" />
                            <div>
                                <p className="font-semibold">
                                    Environment: {robots.environment}
                                </p>
                                <p className="mt-1">
                                    {robots.is_production
                                        ? 'Production mode: indexing depends on the master release gate below.'
                                        : 'Non-production safeguard active: /robots.txt and X-Robots-Tag block search indexing automatically.'}
                                </p>
                            </div>
                        </div>

                        <label className="flex items-start gap-3 rounded-lg border border-border bg-background p-4 text-sm">
                            <input
                                type="checkbox"
                                checked={form.data.allow_indexing}
                                disabled={!canManageIndexing}
                                onChange={(e) =>
                                    form.setData(
                                        'allow_indexing',
                                        e.target.checked,
                                    )
                                }
                                className="mt-1 h-4 w-4"
                            />
                            <span>
                                <strong className="block text-obsidian">
                                    Allow Public Production Search Indexing
                                </strong>
                                <span className="text-xs text-muted-foreground">
                                    Super Admin only (requires recent password
                                    confirmation). Keep disabled until Phase 10
                                    launch approval.
                                </span>
                            </span>
                        </label>

                        <div className="grid gap-2">
                            <Label htmlFor="robots-rules">
                                Additional Production Robots Directives (Allow /
                                Disallow lines)
                            </Label>
                            <textarea
                                id="robots-rules"
                                rows={4}
                                value={form.data.robots_custom_rules}
                                disabled={!canManageIndexing}
                                onChange={(e) =>
                                    form.setData(
                                        'robots_custom_rules',
                                        e.target.value,
                                    )
                                }
                                placeholder="Disallow: /internal-only-path"
                                className="w-full rounded-md border border-input bg-card px-3 py-2 text-sm text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-50"
                            />
                            {form.errors.robots_custom_rules ? (
                                <p className="text-xs text-error">
                                    {form.errors.robots_custom_rules}
                                </p>
                            ) : null}
                        </div>

                        {canManageIndexing ? (
                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="w-full"
                            >
                                Save Indexing Release Gate
                            </Button>
                        ) : (
                            <p className="text-xs text-muted-foreground">
                                Super Administrator privilege
                                (`seo.indexing.manage`) required to unlock
                                indexing settings.
                            </p>
                        )}
                    </form>

                    <div className="rounded-xl border border-border bg-card p-6">
                        <h3 className="font-display text-sm font-semibold text-obsidian">
                            Effective /robots.txt Response
                        </h3>
                        <pre className="mt-3 rounded-lg bg-obsidian p-4 text-xs text-ivory">
                            {robots.effective_robots_txt}
                        </pre>
                    </div>
                </div>
            </div>
        </AdminShell>
    );
}
