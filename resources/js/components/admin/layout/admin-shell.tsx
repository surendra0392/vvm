import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

type Breadcrumb = {
    label: string;
    href?: string;
};

type AdminShellProps = {
    title?: string;
    description?: string;
    subtitle?: string;
    breadcrumbs?: Breadcrumb[];
    actions?: ReactNode;
    children: ReactNode;
};

export function AdminShell({
    title,
    description,
    subtitle,
    breadcrumbs,
    actions,
    children,
}: AdminShellProps) {
    const lead = description ?? subtitle;
    return (
        <div className="space-y-6">
            {title && <Head title={`${title} — Administration`} />}

            {(title || breadcrumbs || actions) && (
                <div className="flex flex-col gap-3 border-b border-border pb-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0 space-y-1">
                        {breadcrumbs && breadcrumbs.length > 0 && (
                            <nav
                                aria-label="Breadcrumb"
                                className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                {breadcrumbs.map((crumb, idx) => (
                                    <span
                                        key={`${crumb.label}-${idx}`}
                                        className="inline-flex items-center gap-1.5"
                                    >
                                        {idx > 0 && (
                                            <span aria-hidden="true">/</span>
                                        )}
                                        {crumb.href ? (
                                            <Link
                                                href={crumb.href}
                                                className="hover:text-obsidian hover:underline"
                                            >
                                                {crumb.label}
                                            </Link>
                                        ) : (
                                            <span className="text-obsidian">
                                                {crumb.label}
                                            </span>
                                        )}
                                    </span>
                                ))}
                            </nav>
                        )}
                        {title && (
                            <h1 className="font-display text-2xl font-semibold tracking-tight text-obsidian">
                                {title}
                            </h1>
                        )}
                        {lead && (
                            <p className="text-sm text-muted-foreground">
                                {lead}
                            </p>
                        )}
                    </div>
                    {actions && (
                        <div className="flex flex-wrap items-center gap-2">
                            {actions}
                        </div>
                    )}
                </div>
            )}

            {children}
        </div>
    );
}
