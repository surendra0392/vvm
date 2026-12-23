export function SocialSharePreview({
    title,
    description,
    imageUrl,
    imageAlt,
    domain = 'visualvibemedia.in',
    cardType = 'summary_large_image',
}: {
    title: string;
    description: string;
    imageUrl?: string | null;
    imageAlt?: string;
    domain?: string;
    cardType?: string;
}) {
    return (
        <div className="space-y-3 rounded-xl border border-border bg-white p-5">
            <div className="flex items-center justify-between border-b border-border pb-2.5">
                <p className="text-xs font-semibold tracking-wider text-obsidian uppercase">
                    Illustrative Social Card Preview
                </p>
                <span className="rounded bg-muted px-2 py-0.5 text-[11px] font-medium text-obsidian">
                    {cardType}
                </span>
            </div>

            <div className="max-w-md overflow-hidden rounded-lg border border-border bg-card">
                {imageUrl ? (
                    <img
                        src={imageUrl}
                        alt={imageAlt || title}
                        className="h-44 w-full border-b border-border object-cover"
                    />
                ) : (
                    <div className="flex h-36 w-full items-center justify-center border-b border-border bg-obsidian text-xs font-medium tracking-widest text-gold uppercase">
                        No Social Image Selected
                    </div>
                )}
                <div className="space-y-1 p-3.5">
                    <p className="text-[11px] tracking-wider text-muted-foreground uppercase">
                        {domain}
                    </p>
                    <p className="line-clamp-2 text-sm font-semibold text-obsidian">
                        {title || 'Visual Vibe Media'}
                    </p>
                    <p className="line-clamp-2 text-xs text-muted-foreground">
                        {description || 'Social sharing description preview.'}
                    </p>
                </div>
            </div>

            <p className="text-[11px] leading-relaxed text-muted-foreground">
                Approximation only: third-party social platforms render and
                cache Open Graph cards independently.
            </p>
        </div>
    );
}
