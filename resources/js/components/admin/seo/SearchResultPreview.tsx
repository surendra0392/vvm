export function SearchResultPreview({
    title,
    url,
    description,
}: {
    title: string;
    url: string;
    description: string;
}) {
    const titleLen = title.trim().length;
    const descLen = description.trim().length;

    return (
        <div className="space-y-3 rounded-xl border border-border bg-white p-5">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2.5">
                <p className="text-xs font-semibold tracking-wider text-obsidian uppercase">
                    Illustrative Search Snippet Preview
                </p>
                <div className="flex items-center gap-3 text-[11px] text-muted-foreground">
                    <span>
                        Title: {titleLen}{' '}
                        <span className="text-muted-foreground/80">
                            (guide: 50–60 chars)
                        </span>
                    </span>
                    <span>
                        Description: {descLen}{' '}
                        <span className="text-muted-foreground/80">
                            (guide: 140–160 chars)
                        </span>
                    </span>
                </div>
            </div>

            <div className="max-w-xl space-y-1 font-sans">
                <p className="truncate text-xs text-[#202124]">{url}</p>
                <p className="text-lg leading-snug font-medium text-[#1a0dab]">
                    {title || 'Untitled Page'}
                </p>
                <p className="line-clamp-2 text-sm leading-relaxed text-[#4d5156]">
                    {description ||
                        'No meta description configured. Global fallback or page summary will apply if available.'}
                </p>
            </div>

            <p className="text-[11px] leading-relaxed text-muted-foreground">
                Approximation only: character length ranges are editorial
                heuristics, not hard limits. Search engines may rewrite or
                truncate snippets dynamically.
            </p>
        </div>
    );
}
