import { Link } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';

export default function SeoIssuesPage({
    issues,
    brokenLinks,
}: {
    issues: Array<{
        severity: string;
        code: string;
        title: string;
        description: string;
        action_label: string;
        action_href: string;
    }>;
    brokenLinks: Array<{
        status: string;
        source: string;
        label: string;
        target: string;
        message: string;
    }>;
}) {
    return (
        <AdminShell
            title="Technical SEO Issues & Internal Link Monitor"
            subtitle="Deterministic sitewide inspection of metadata completeness, redirect conflicts, and navigation target health."
            breadcrumbs={[
                { label: 'SEO Overview', href: '/admin/seo' },
                { label: 'Issues & Links' },
            ]}
        >
            <div className="space-y-6">
                <div className="rounded-xl border border-border bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="font-display text-base font-semibold text-obsidian">
                            Detected Findings ({issues.length})
                        </h2>
                    </div>
                    {issues.length === 0 ? (
                        <div className="flex items-center gap-3 p-6 text-sm text-muted-foreground">
                            <CheckCircle2 className="h-5 w-5 text-emerald-700" />
                            All audited SEO metadata and canonical rules pass.
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {issues.map((issue, idx) => (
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
                                            {issue.action_label}
                                        </Link>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="rounded-xl border border-border bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="font-display text-base font-semibold text-obsidian">
                            Internal Navigation Link Health (
                            {brokenLinks.length} finding(s))
                        </h2>
                    </div>
                    {brokenLinks.length === 0 ? (
                        <p className="p-6 text-sm text-muted-foreground">
                            Every enabled navigation item points to a valid
                            canonical destination.
                        </p>
                    ) : (
                        <ul className="divide-y divide-border text-xs">
                            {brokenLinks.map((link, idx) => (
                                <li key={idx} className="px-5 py-3">
                                    <div className="flex items-center gap-2">
                                        <StatusBadge value={link.status} />
                                        <strong className="text-obsidian">
                                            {link.label}
                                        </strong>
                                        <span className="text-muted-foreground">
                                            ({link.source} → {link.target})
                                        </span>
                                    </div>
                                    <p className="mt-1 text-muted-foreground">
                                        {link.message}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </AdminShell>
    );
}
