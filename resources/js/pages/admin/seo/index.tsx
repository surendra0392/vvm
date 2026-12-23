import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    FileCode2,
    Globe,
    Link2,
    SearchCheck,
} from 'lucide-react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';

type OverviewData = {
    total_inventory_items: number;
    published_count: number;
    draft_count: number;
    published_indexable: number;
    published_non_indexable: number;
    missing_explicit_titles: number;
    missing_explicit_descriptions: number;
    using_fallback_metadata: number;
    duplicate_titles: number;
    missing_social_images: number;
    images_needing_alt: number;
    active_redirects: number;
    redirect_chains: number;
    broken_internal_links: number;
    sitemap_url_count: number;
    sitemap_generated_at: string | null;
    allow_indexing: boolean;
    environment_indexable: boolean;
    verification_configured: {
        google: boolean;
        bing: boolean;
    };
    configuration_completeness_pct: number;
    issue_counts: {
        critical: number;
        warning: number;
        improvement: number;
    };
};

type SeoIssue = {
    severity: 'critical' | 'warning' | 'improvement';
    code: string;
    title: string;
    description: string;
    action_label: string;
    action_href: string;
};

export default function SeoOverview({
    overview,
    topIssues,
}: {
    overview: OverviewData;
    topIssues: SeoIssue[];
}) {
    const indexingActive =
        overview.environment_indexable && overview.allow_indexing;

    return (
        <AdminShell
            title="SEO Management Overview"
            subtitle="Database-driven technical SEO inventory, metadata completeness, sitemap health, and indexing status."
            breadcrumbs={[{ label: 'SEO Overview' }]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/admin/seo/inventory">
                            Browse Content Inventory
                        </Link>
                    </Button>
                    <Button size="sm" asChild>
                        <Link href="/admin/seo/defaults">
                            Global SEO Defaults
                        </Link>
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border bg-card p-5">
                    <div className="space-y-1">
                        <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                            Search Indexing Gate
                        </p>
                        <p className="text-sm font-semibold text-obsidian">
                            {indexingActive
                                ? 'Production search indexing is ENABLED.'
                                : overview.environment_indexable
                                  ? 'Production indexing is LOCKED (enable via Sitemap & Robots when launch-ready).'
                                  : 'Non-production safeguard active (noindex / robots Disallow forced automatically).'}
                        </p>
                    </div>
                    <div className="flex items-center gap-3">
                        <span className="rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-medium text-obsidian">
                            Configuration Completeness:{' '}
                            {overview.configuration_completeness_pct}%{' '}
                            <span className="text-muted-foreground">
                                (internal check, not ranking)
                            </span>
                        </span>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Eligible Inventory</span>
                            <SearchCheck className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.published_count} /{' '}
                            {overview.total_inventory_items}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Published ({overview.published_indexable} configured
                            indexable, {overview.published_non_indexable}{' '}
                            noindex, {overview.draft_count} draft)
                        </p>
                    </div>

                    <div className="rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>XML Sitemap URLs</span>
                            <FileCode2 className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.sitemap_url_count}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            <Link
                                href="/admin/seo/sitemap-robots"
                                className="underline underline-offset-4 hover:text-obsidian"
                            >
                                Inspect sitemap & robots policy
                            </Link>
                        </p>
                    </div>

                    <div className="rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Active Redirects</span>
                            <Link2 className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.active_redirects}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {overview.redirect_chains} chain(s),{' '}
                            {overview.broken_internal_links} nav link finding(s)
                        </p>
                    </div>

                    <div className="rounded-xl border border-border bg-card p-5">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Search Verification</span>
                            <Globe className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 text-sm font-semibold text-obsidian">
                            Google:{' '}
                            {overview.verification_configured.google
                                ? 'Token Set'
                                : 'Not Set'}{' '}
                            · Bing:{' '}
                            {overview.verification_configured.bing
                                ? 'Token Set'
                                : 'Not Set'}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Fallback metadata in use:{' '}
                            {overview.using_fallback_metadata}
                        </p>
                    </div>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <div className="rounded-xl border border-border bg-card p-5">
                        <p className="text-xs font-semibold text-error uppercase">
                            Critical Technical Issues
                        </p>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.issue_counts.critical}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-5">
                        <p className="text-xs font-semibold text-[#9a6700] uppercase">
                            Editorial Warnings
                        </p>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.issue_counts.warning}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-5">
                        <p className="text-xs font-semibold text-muted-foreground uppercase">
                            Optional Improvements
                        </p>
                        <p className="mt-2 font-display text-2xl font-bold text-obsidian">
                            {overview.issue_counts.improvement}
                        </p>
                    </div>
                </div>

                <div className="rounded-xl border border-border bg-card">
                    <div className="flex items-center justify-between border-b border-border px-5 py-4">
                        <h2 className="font-display text-base font-semibold text-obsidian">
                            Actionable SEO Findings
                        </h2>
                        <Button size="sm" variant="outline" asChild>
                            <Link href="/admin/seo/issues">
                                View All Findings
                            </Link>
                        </Button>
                    </div>
                    {topIssues.length === 0 ? (
                        <div className="flex items-center gap-3 p-6 text-sm text-muted-foreground">
                            <CheckCircle2 className="h-5 w-5 text-emerald-700" />
                            No critical issues or metadata conflicts detected
                            across current public records.
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {topIssues.map((issue, idx) => (
                                <li
                                    key={`${issue.code}-${idx}`}
                                    className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <StatusBadge
                                                value={issue.severity}
                                            />
                                            <p className="text-sm font-medium text-obsidian">
                                                {issue.title}
                                            </p>
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {issue.description}
                                        </p>
                                    </div>
                                    <Button size="sm" variant="outline" asChild>
                                        <Link href={issue.action_href}>
                                            <AlertTriangle className="mr-1.5 h-3.5 w-3.5" />
                                            {issue.action_label}
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AdminShell>
    );
}
