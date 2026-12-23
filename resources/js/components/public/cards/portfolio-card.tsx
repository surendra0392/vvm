import { ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { CardHeading } from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { PublicPortfolioSummary } from '@/types/public';

export function PortfolioCard({
    project,
    available,
    className,
}: {
    project: PublicPortfolioSummary;
    available?: boolean;
    className?: string;
}) {
    const isClickable = available ?? project.available !== false;
    const primaryCategory =
        project.categories?.[0]?.name ?? project.project_type;

    return (
        <Tilt3DCard
            maxTilt={5}
            showReticle
            cursorLabel="VIEW"
            className={cn(
                'flex h-full flex-col border border-white/12 bg-[#12110f] transition-colors duration-300 hover:border-gold/55',
                className,
            )}
        >
            <article className="flex h-full flex-col">
                <PublicLink
                    href={project.href}
                    available={isClickable}
                    dimWhenDisabled={false}
                    className="relative z-10 flex h-full flex-col"
                >
                    <div className="vvm-sheen relative aspect-[16/10] w-full overflow-hidden bg-[#0a0a0a]">
                        <ResponsiveImage
                            media={project.card_media}
                            altOverride={project.title}
                            fallbackLabel={project.title}
                            sizes="(min-width: 1024px) 580px, 100vw"
                            className="h-full w-full"
                            imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.07]"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 bg-gradient-to-t from-[#080808]/88 via-transparent to-transparent"
                        />
                        {primaryCategory ? (
                            <span className="absolute top-4 left-4 border border-gold/40 bg-[#0a0a0a]/88 px-3 py-1 font-display text-[10px] font-semibold tracking-[0.18em] text-gold uppercase backdrop-blur-xs">
                                {primaryCategory}
                            </span>
                        ) : null}
                    </div>

                    <div className="flex flex-1 flex-col justify-between gap-5 p-6">
                        <div>
                            <div className="flex items-center justify-between gap-3 text-xs text-[#a9a398]">
                                <span>
                                    {project.client_name ??
                                        'Selected Commission'}
                                </span>
                                {project.year ? (
                                    <span className="font-display tabular-nums">
                                        {project.year}
                                    </span>
                                ) : null}
                            </div>

                            <CardHeading className="mt-2.5 text-ivory transition-colors group-hover:text-gold">
                                {project.title}
                            </CardHeading>

                            {project.short_description ? (
                                <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-[#b8b2a6]">
                                    {project.short_description}
                                </p>
                            ) : null}
                        </div>

                        <div className="flex items-center justify-between gap-3 border-t border-white/10 pt-4">
                            <span className="truncate text-xs text-[#a9a398]">
                                {project.services && project.services.length > 0
                                    ? project.services.join(' · ')
                                    : 'Case Study'}
                            </span>
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gold/40 text-gold transition-all duration-300 group-hover:rotate-45 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian',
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
