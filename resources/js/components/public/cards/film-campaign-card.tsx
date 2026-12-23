import { ArrowUpRight, Calendar, Film } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { CardHeading } from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { PublicFilmCampaignPresentation } from '@/types/public';

/**
 * Film & Entertainment campaign presentation card with 3D poster tilt and champagne sheen.
 * Defaults to `poster` (3:4 portrait) so theatrical posters are never distorted.
 */
export function FilmCampaignCard({
    campaign,
    format = 'poster',
    available,
    className,
}: {
    campaign: PublicFilmCampaignPresentation;
    format?: 'poster' | 'landscape';
    available?: boolean;
    className?: string;
}) {
    const href = campaign.href ?? '/film-promotions';
    const isClickable = available ?? campaign.available !== false;
    const media =
        format === 'poster'
            ? (campaign.poster_media ?? campaign.banner_media)
            : (campaign.banner_media ?? campaign.poster_media);

    return (
        <Tilt3DCard
            maxTilt={7}
            showReticle
            cursorLabel="OPEN"
            className={cn(
                'flex h-full flex-col border border-white/12 bg-[#12110f] transition-colors duration-300 hover:border-gold/55',
                className,
            )}
        >
            <article className="flex h-full flex-col">
                <PublicLink
                    href={href}
                    available={isClickable}
                    dimWhenDisabled={false}
                    className="relative z-10 flex h-full flex-col"
                >
                    <div
                        className={cn(
                            'vvm-sheen relative w-full overflow-hidden bg-[#0a0a0a]',
                            format === 'poster'
                                ? 'aspect-[3/4]'
                                : 'aspect-[16/10]',
                        )}
                    >
                        <ResponsiveImage
                            media={media}
                            altOverride={campaign.film_title}
                            fallbackLabel={campaign.film_title}
                            sizes={
                                format === 'poster'
                                    ? '(min-width: 1280px) 320px, (min-width: 768px) 45vw, 100vw'
                                    : '(min-width: 1024px) 540px, 100vw'
                            }
                            className="h-full w-full"
                            imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.06]"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 bg-gradient-to-t from-[#080808]/92 via-[#080808]/20 to-transparent"
                        />
                        {campaign.stage_label ? (
                            <span className="absolute top-3.5 left-3.5 border border-gold/45 bg-[#0a0a0a]/88 px-2.5 py-1 font-display text-[10px] font-semibold tracking-[0.18em] text-gold uppercase backdrop-blur-xs">
                                {campaign.stage_label}
                            </span>
                        ) : null}
                    </div>

                    <div className="flex flex-1 flex-col justify-between gap-4 p-5">
                        <div>
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#a9a398]">
                                {campaign.language || campaign.genre ? (
                                    <span className="inline-flex items-center gap-1">
                                        <Film
                                            className="h-3.5 w-3.5 text-gold"
                                            aria-hidden="true"
                                        />
                                        {[campaign.language, campaign.genre]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                ) : null}
                                {campaign.release_date ? (
                                    <span className="inline-flex items-center gap-1 tabular-nums">
                                        <Calendar
                                            className="h-3.5 w-3.5 text-gold"
                                            aria-hidden="true"
                                        />
                                        {campaign.release_date}
                                    </span>
                                ) : null}
                            </div>

                            <CardHeading className="mt-2 text-ivory transition-colors group-hover:text-gold">
                                {campaign.film_title}
                            </CardHeading>

                            {campaign.title &&
                            campaign.title !== campaign.film_title ? (
                                <p className="mt-1 text-xs font-medium text-gold/90">
                                    {campaign.title}
                                </p>
                            ) : null}

                            {campaign.short_description ? (
                                <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-[#b8b2a6]">
                                    {campaign.short_description}
                                </p>
                            ) : null}
                        </div>

                        <div
                            className={cn(
                                'flex items-center justify-between border-t border-white/10 pt-3.5 font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase',
                                !isClickable && 'opacity-55',
                            )}
                        >
                            <span>Campaign Details</span>
                            <ArrowUpRight
                                className="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                aria-hidden="true"
                            />
                        </div>
                    </div>
                </PublicLink>
            </article>
        </Tilt3DCard>
    );
}
