import {
    ArrowRight,
    Eye,
    EyeOff,
    Image as ImageIcon,
    Layers,
    Link2,
    Minus,
    Pencil,
    Plus,
    RefreshCw,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/status-badge';
import type { FieldDiff, MediaDiff, RevisionDiff } from '@/types/admin';

function ChangeMarker({ status }: { status: string }) {
    if (status === 'added') {
        return (
            <span className="inline-flex items-center gap-1 rounded border border-success/30 bg-success/10 px-2 py-0.5 text-xs font-medium text-success">
                <Plus size={12} aria-hidden /> Added
            </span>
        );
    }
    if (status === 'removed') {
        return (
            <span className="inline-flex items-center gap-1 rounded border border-error/30 bg-error/10 px-2 py-0.5 text-xs font-medium text-error">
                <Minus size={12} aria-hidden /> Removed
            </span>
        );
    }
    if (status === 'reordered') {
        return (
            <span className="inline-flex items-center gap-1 rounded border border-info/30 bg-info/10 px-2 py-0.5 text-xs font-medium text-info">
                <RefreshCw size={12} aria-hidden /> Reordered
            </span>
        );
    }
    if (status === 'visibility_changed') {
        return (
            <span className="inline-flex items-center gap-1 rounded border border-warning/40 bg-warning/10 px-2 py-0.5 text-xs font-medium text-warning">
                <Eye size={12} aria-hidden /> Visibility
            </span>
        );
    }
    return (
        <span className="inline-flex items-center gap-1 rounded border border-primary/40 bg-secondary px-2 py-0.5 text-xs font-medium text-obsidian">
            <Pencil size={12} aria-hidden /> Modified
        </span>
    );
}

function FieldDiffList({ items }: { items: FieldDiff[] }) {
    if (items.length === 0) return null;

    return (
        <div className="space-y-3">
            {items.map((item) => (
                <div
                    key={item.field}
                    className="rounded-lg border border-border bg-background p-3"
                >
                    <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span className="text-sm font-semibold text-obsidian">
                            {item.label}
                        </span>
                        <ChangeMarker status={item.status} />
                    </div>
                    <div className="grid gap-3 md:grid-cols-2">
                        <div className="rounded border border-error/25 bg-error/5 p-2.5">
                            <p className="mb-1 text-[11px] font-semibold tracking-wide text-error uppercase">
                                Before
                            </p>
                            <pre className="font-sans text-xs whitespace-pre-wrap break-words text-foreground">
                                {item.before || '— (empty)'}
                            </pre>
                        </div>
                        <div className="rounded border border-success/25 bg-success/5 p-2.5">
                            <p className="mb-1 text-[11px] font-semibold tracking-wide text-success uppercase">
                                After
                            </p>
                            <pre className="font-sans text-xs whitespace-pre-wrap break-words text-foreground">
                                {item.after || '— (empty)'}
                            </pre>
                        </div>
                    </div>
                </div>
            ))}
        </div>
    );
}

function MediaDiffList({ items }: { items: MediaDiff[] }) {
    if (items.length === 0) return null;

    return (
        <div className="space-y-3">
            {items.map((media) => (
                <div
                    key={media.collection_key}
                    className="rounded-lg border border-border bg-background p-3"
                >
                    <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span className="inline-flex items-center gap-1.5 text-sm font-semibold text-obsidian">
                            <ImageIcon size={14} aria-hidden />
                            {media.label} ({media.collection_key})
                        </span>
                        <ChangeMarker status={media.status} />
                    </div>
                    <div className="grid gap-3 md:grid-cols-2">
                        <div className="space-y-2 rounded border border-error/20 bg-error/5 p-2.5">
                            <p className="text-[11px] font-semibold tracking-wide text-error uppercase">
                                Previous Media
                            </p>
                            {media.before.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    None assigned
                                </p>
                            ) : (
                                media.before.map((asset) => (
                                    <div
                                        key={`b-${asset.id}`}
                                        className="flex items-center gap-2.5 rounded border border-border bg-card p-2"
                                    >
                                        {asset.thumbnail_url ? (
                                            <img
                                                src={asset.thumbnail_url}
                                                alt={asset.title}
                                                className="size-10 rounded object-cover"
                                            />
                                        ) : (
                                            <div className="grid size-10 place-items-center rounded bg-muted text-muted-foreground">
                                                <ImageIcon
                                                    size={16}
                                                    aria-hidden
                                                />
                                            </div>
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium text-obsidian">
                                                {asset.title}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {asset.filename}
                                            </p>
                                        </div>
                                        <StatusBadge value={asset.visibility} />
                                    </div>
                                ))
                            )}
                        </div>
                        <div className="space-y-2 rounded border border-success/20 bg-success/5 p-2.5">
                            <p className="text-[11px] font-semibold tracking-wide text-success uppercase">
                                Updated Media
                            </p>
                            {media.after.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    None assigned
                                </p>
                            ) : (
                                media.after.map((asset) => (
                                    <div
                                        key={`a-${asset.id}`}
                                        className="flex items-center gap-2.5 rounded border border-border bg-card p-2"
                                    >
                                        {asset.thumbnail_url ? (
                                            <img
                                                src={asset.thumbnail_url}
                                                alt={asset.title}
                                                className="size-10 rounded object-cover"
                                            />
                                        ) : (
                                            <div className="grid size-10 place-items-center rounded bg-muted text-muted-foreground">
                                                <ImageIcon
                                                    size={16}
                                                    aria-hidden
                                                />
                                            </div>
                                        )}
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-medium text-obsidian">
                                                {asset.title}
                                            </p>
                                            <p className="truncate text-[11px] text-muted-foreground">
                                                {asset.filename}
                                            </p>
                                        </div>
                                        <StatusBadge value={asset.visibility} />
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            ))}
        </div>
    );
}

export default function RevisionDiffView({ diff }: { diff: RevisionDiff }) {
    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div className="flex flex-wrap items-center gap-2 text-sm font-semibold text-obsidian">
                    <span className="rounded bg-muted px-2.5 py-1">
                        {diff.from_label}
                    </span>
                    <ArrowRight
                        size={16}
                        aria-hidden
                        className="text-muted-foreground"
                    />
                    <span className="rounded bg-secondary px-2.5 py-1 text-obsidian">
                        {diff.to_label}
                    </span>
                </div>
                <div className="flex flex-wrap gap-2 text-xs text-muted-foreground">
                    <span>
                        <strong className="text-obsidian">
                            {diff.summary.total_changes}
                        </strong>{' '}
                        total changes
                    </span>
                    <span>•</span>
                    <span>{diff.summary.attribute_changes} fields</span>
                    <span>•</span>
                    <span>{diff.summary.section_changes} sections</span>
                    <span>•</span>
                    <span>{diff.summary.media_changes} media</span>
                    <span>•</span>
                    <span>{diff.summary.relationship_changes} relations</span>
                    <span>•</span>
                    <span>{diff.summary.seo_changes} SEO</span>
                </div>
            </div>

            {diff.summary.total_changes === 0 ? (
                <div className="rounded-xl border border-border bg-card p-6 text-center text-sm text-muted-foreground">
                    No differences detected between {diff.from_label} and{' '}
                    {diff.to_label}.
                </div>
            ) : null}

            {diff.attributes.length > 0 ? (
                <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                    <h3 className="font-heading text-sm font-semibold tracking-wide text-obsidian uppercase">
                        Content Fields ({diff.attributes.length})
                    </h3>
                    <FieldDiffList items={diff.attributes} />
                </section>
            ) : null}

            {diff.sections.length > 0 ? (
                <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                    <h3 className="flex items-center gap-2 font-heading text-sm font-semibold tracking-wide text-obsidian uppercase">
                        <Layers size={15} aria-hidden />
                        Structured Sections ({diff.sections.length})
                    </h3>
                    <div className="space-y-4">
                        {diff.sections.map((section) => (
                            <div
                                key={section.section_key}
                                className="space-y-3 rounded-lg border border-border bg-background p-4"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p className="text-sm font-semibold text-obsidian">
                                            {section.label}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Key:{' '}
                                            <code>{section.section_key}</code>
                                            {section.reordered
                                                ? ` • Order #${(section.before_order ?? 0) + 1} → #${(section.after_order ?? 0) + 1}`
                                                : ''}
                                            {section.visibility_changed ? (
                                                <span className="ml-2 inline-flex items-center gap-1">
                                                    {section.after_enabled ? (
                                                        <>
                                                            <Eye
                                                                size={12}
                                                                aria-hidden
                                                            />{' '}
                                                            Enabled
                                                        </>
                                                    ) : (
                                                        <>
                                                            <EyeOff
                                                                size={12}
                                                                aria-hidden
                                                            />{' '}
                                                            Disabled
                                                        </>
                                                    )}
                                                </span>
                                            ) : null}
                                        </p>
                                    </div>
                                    <ChangeMarker status={section.status} />
                                </div>

                                <FieldDiffList items={section.field_changes} />
                                <MediaDiffList items={section.media_changes} />

                                {section.item_changes.length > 0 ? (
                                    <div className="space-y-2 border-t border-border pt-3">
                                        <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                            Repeatable Items / Slides (
                                            {section.item_changes.length})
                                        </p>
                                        {section.item_changes.map((item) => (
                                            <div
                                                key={`${section.section_key}-item-${item.index}`}
                                                className="space-y-2 rounded border border-border bg-card p-3"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="text-xs font-semibold text-obsidian">
                                                        Item #{item.index + 1}:{' '}
                                                        {item.label}
                                                    </span>
                                                    <ChangeMarker
                                                        status={item.status}
                                                    />
                                                </div>
                                                <FieldDiffList
                                                    items={item.field_changes}
                                                />
                                                {item.media_changes ? (
                                                    <MediaDiffList
                                                        items={
                                                            item.media_changes
                                                        }
                                                    />
                                                ) : null}
                                            </div>
                                        ))}
                                    </div>
                                ) : null}
                            </div>
                        ))}
                    </div>
                </section>
            ) : null}

            {diff.media.length > 0 ? (
                <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                    <h3 className="flex items-center gap-2 font-heading text-sm font-semibold tracking-wide text-obsidian uppercase">
                        <ImageIcon size={15} aria-hidden />
                        Media Assignments ({diff.media.length})
                    </h3>
                    <MediaDiffList items={diff.media} />
                </section>
            ) : null}

            {diff.relationships.length > 0 ? (
                <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                    <h3 className="flex items-center gap-2 font-heading text-sm font-semibold tracking-wide text-obsidian uppercase">
                        <Link2 size={15} aria-hidden />
                        Related Records ({diff.relationships.length})
                    </h3>
                    <div className="grid gap-3 md:grid-cols-2">
                        {diff.relationships.map((rel) => (
                            <div
                                key={rel.relation}
                                className="rounded-lg border border-border bg-background p-3 text-xs"
                            >
                                <p className="font-semibold text-obsidian">
                                    {rel.label}
                                </p>
                                {rel.added_ids.length > 0 ? (
                                    <p className="mt-1 text-success">
                                        + Added IDs: {rel.added_ids.join(', ')}
                                    </p>
                                ) : null}
                                {rel.removed_ids.length > 0 ? (
                                    <p className="mt-1 text-error">
                                        − Removed IDs:{' '}
                                        {rel.removed_ids.join(', ')}
                                    </p>
                                ) : null}
                            </div>
                        ))}
                    </div>
                </section>
            ) : null}

            {diff.seo.length > 0 ? (
                <section className="space-y-3 rounded-xl border border-border bg-card p-4">
                    <h3 className="font-heading text-sm font-semibold tracking-wide text-obsidian uppercase">
                        SEO Metadata ({diff.seo.length})
                    </h3>
                    <FieldDiffList items={diff.seo} />
                </section>
            ) : null}
        </div>
    );
}
