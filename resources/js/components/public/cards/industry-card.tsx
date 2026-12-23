import { ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { CardHeading } from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicIndustrySummary } from '@/types/public';

export function IndustryCard({
    industry,
    variant = 'editorial',
    available,
    indexNumber,
    className,
}: {
    industry: PublicIndustrySummary;
    variant?: 'editorial' | 'overlay';
    available?: boolean;
    indexNumber?: string;
    className?: string;
}) {
    const isClickable = available ?? industry.available !== false;

    if (variant === 'overlay') {
        return (
            <Tilt3DCard
                maxTilt={6}
                showReticle
                cursorLabel="VIEW"
                className={cn(
                    'h-full border border-white/12 bg-[#11100f] transition-colors duration-300 hover:border-gold/55',
                    className,
                )}
            >
                <article className="h-full">
                    <PublicLink
                        href={industry.href}
                        available={isClickable}
                        dimWhenDisabled={false}
                        className="block h-full"
                    >
                        <div className="vvm-sheen relative h-full min-h-[20rem] w-full overflow-hidden bg-[#0a0a0a] sm:min-h-[23rem] lg:min-h-[25rem]">
                            <ResponsiveImage
                                media={industry.card_media}
                                altOverride={industry.name}
                                fallbackLabel={industry.name}
                                loadingOverride="eager"
                                sizes="(min-width: 1280px) 620px, (min-width: 768px) 50vw, 100vw"
                                className="h-full w-full"
                                imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.08]"
                            />
                            <div
                                aria-hidden="true"
                                className="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#080808]/45 to-[#080808]/25 transition-opacity duration-500 group-hover:via-[#080808]/32"
                            />
                            {indexNumber ? (
                                <span
                                    aria-hidden="true"
                                    className="absolute top-5 left-5 z-10 border border-gold/25 bg-[#0a0a0a]/65 px-2 py-0.5 font-display text-[11px] font-bold tracking-[0.22em] text-gold tabular-nums backdrop-blur-[4px]"
                                >
                                    {indexNumber}
                                </span>
                            ) : null}
                            <div className="absolute inset-x-0 bottom-0 z-10 flex items-end justify-between gap-4 p-5 sm:p-6">
                                <div>
                                    <CardHeading className="text-ivory transition-colors duration-300 group-hover:text-gold">
                                        {industry.name}
                                    </CardHeading>
                                    {industry.short_description ? (
                                        <p className="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[#d4cec2] transition-colors sm:text-sm">
                                            {industry.short_description}
                                        </p>
                                    ) : null}
                                </div>
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold/45 bg-[#0a0a0a]/75 text-gold transition-all duration-300 group-hover:rotate-45 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian',
                                        !isClickable && 'opacity-55',
                                    )}
                                >
                                    <ArrowUpRight className="h-4 w-4" />
                                </span>
                            </div>
                        </div>
                    </PublicLink>
                </article>
            </Tilt3DCard>
        );
    }

    return (
        <Tilt3DCard
            maxTilt={5}
            showReticle
            cursorLabel="VIEW"
            className={cn(
                'flex h-full flex-col border border-white/12 bg-[#12110f] transition-colors duration-300 hover:border-gold/55 sm:flex-row',
                className,
            )}
        >
            <article className="flex h-full w-full flex-col sm:flex-row">
                <PublicLink
                    href={industry.href}
                    available={isClickable}
                    dimWhenDisabled={false}
                    className="relative z-10 flex h-full w-full flex-col sm:flex-row"
                >
                    <div className="vvm-sheen relative aspect-[16/10] w-full shrink-0 overflow-hidden bg-[#0a0a0a] sm:aspect-auto sm:w-2/5">
                        <ResponsiveImage
                            media={industry.card_media}
                            altOverride={industry.name}
                            fallbackLabel={industry.name}
                            loadingOverride="eager"
                            sizes="(min-width: 1280px) 220px, (min-width: 640px) 40vw, 100vw"
                            className="h-full w-full"
                            imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.07]"
                        />
                    </div>
                    <div className="flex flex-1 flex-col justify-between gap-4 p-5">
                        <div>
                            <span className="inline-flex h-8 w-8 items-center justify-center border border-gold/30 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:bg-gold group-hover:text-obsidian">
                                <PublicIcon
                                    name={industry.icon_key ?? 'briefcase'}
                                    className="h-4 w-4"
                                />
                            </span>
                            <CardHeading className="mt-3 text-ivory transition-colors group-hover:text-gold">
                                {industry.name}
                            </CardHeading>
                            {industry.short_description ? (
                                <p className="mt-1.5 text-sm leading-relaxed text-[#b8b2a6]">
                                    {industry.short_description}
                                </p>
                            ) : null}
                        </div>
                        <div className="flex items-center justify-end">
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'inline-flex h-9 w-9 items-center justify-center rounded-full border border-gold/40 text-gold transition-all duration-300 group-hover:rotate-45 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian',
                                    !isClickable && 'opacity-55',
                                )}
                            >
                                <ArrowUpRight className="h-4 w-4" />
                            </span>
                        </div>
                    </div>
                </PublicLink>
            </article>
        </Tilt3DCard>
    );
}
