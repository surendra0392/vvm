import { cn } from '@/lib/utils';

const STATUS_STYLES: Record<string, string> = {
    published: 'border-success/30 bg-success/10 text-success',
    active: 'border-success/30 bg-success/10 text-success',
    approved: 'border-success/30 bg-success/10 text-success',
    verified: 'border-success/30 bg-success/10 text-success',
    ready: 'border-success/30 bg-success/10 text-success',
    completed: 'border-success/30 bg-success/10 text-success',
    accepted: 'border-success/30 bg-success/10 text-success',
    won: 'border-success/30 bg-success/10 text-success',
    public: 'border-success/30 bg-success/10 text-success',
    in_review: 'border-info/30 bg-info/10 text-info',
    pending: 'border-warning/40 bg-warning/10 text-warning',
    pending_import: 'border-warning/40 bg-warning/10 text-warning',
    changes_requested: 'border-warning/40 bg-warning/10 text-warning',
    processing: 'border-info/30 bg-info/10 text-info',
    in_progress: 'border-info/30 bg-info/10 text-info',
    qualified: 'border-info/30 bg-info/10 text-info',
    proposal_sent: 'border-info/30 bg-info/10 text-info',
    negotiation: 'border-warning/40 bg-warning/10 text-warning',
    sent: 'border-info/30 bg-info/10 text-info',
    revised: 'border-warning/40 bg-warning/10 text-warning',
    new: 'border-primary/40 bg-secondary text-obsidian',
    contacted: 'border-info/30 bg-info/10 text-info',
    draft: 'border-border bg-muted text-muted-foreground',
    planned: 'border-border bg-muted text-muted-foreground',
    private: 'border-border bg-muted text-obsidian',
    confidential: 'border-error/30 bg-error/10 text-error',
    archived: 'border-border bg-muted text-muted-foreground',
    inactive: 'border-border bg-muted text-muted-foreground',
    superseded: 'border-border bg-muted text-muted-foreground',
    cancelled: 'border-border bg-muted text-muted-foreground',
    expired: 'border-border bg-muted text-muted-foreground',
    suspended: 'border-error/30 bg-error/10 text-error',
    rejected: 'border-error/30 bg-error/10 text-error',
    revoked: 'border-error/30 bg-error/10 text-error',
    failed: 'border-error/30 bg-error/10 text-error',
    lost: 'border-error/30 bg-error/10 text-error',
    spam: 'border-error/30 bg-error/10 text-error',
    urgent: 'border-error/40 bg-error/15 text-error',
    high: 'border-warning/40 bg-warning/15 text-warning',
};

export function StatusBadge({
    value,
    className,
}: {
    value: string;
    className?: string;
}) {
    const normalized = value.toLowerCase();
    const label = value.replace(/_/g, ' ');
    const style =
        STATUS_STYLES[normalized] ?? 'border-border bg-muted text-obsidian';

    return (
        <span
            className={cn(
                'inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium capitalize',
                style,
                className,
            )}
        >
            {label}
        </span>
    );
}
