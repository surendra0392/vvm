import { ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { CardHeading } from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicServiceSummary } from '@/types/public';

export type ServiceCardVariant =
    'image-led' | 'overlay' | 'compact' | 'featured';

export function ServiceCard({
    service,
    variant = 'image-led',
    theme = 'dark',
    indexNumber,
    available,
    className,
}: {
    service: PublicServiceSummary;
    variant?: ServiceCardVariant;
    theme?: 'dark' | 'light';
    indexNumber?: string;
    available?: boolean;
    className?: string;
}) {
    void theme;
    const isClickable = available ?? service.available !== false;

    if (variant === 'featured') {
        return (
            <Tilt3DCard
                maxTilt={4}
                showReticle
                cursorLabel="EXPLORE"
                className={cn(
                    'h-full border border-gold/25 bg-[#12110f] transition-colors duration-300 hover:border-gold/65',
                    className,
                )}
            >
                <article className="h-full">
                    <PublicLink
                        href={service.href}
                        available={isClickable}
                        dimWhenDisabled={false}
                        className="relative grid h-full grid-cols-1 overflow-hidden md:grid-cols-12"
                    >
                        <div className="vvm-sheen relative aspect-[16/10] w-full overflow-hidden bg-[#0a0a0a] md:col-span-7 md:aspect-auto md:min-h-[22rem]">
                            <ResponsiveImage
                                media={service.card_media}
                                altOverride={service.name}
                                fallbackLabel={service.name}
                                loadingOverride="eager"
                                sizes="(min-width: 1280px) 640px, (min-width: 768px) 60vw, 100vw"
                                className="h-full w-full"
                                imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.06]"
                            />
                            <div
                                aria-hidden="true"
                                className="absolute inset-0 bg-gradient-to-r from-transparent via-[#12110f]/20 to-[#12110f]/95 max-md:bg-gradient-to-t"
                            />
                            {indexNumber ? (
                                <span
                                    aria-hidden="true"
                                    className="vvm-text-stroke-subtle pointer-events-none absolute bottom-4 left-5 font-display text-6xl leading-none font-black select-none"
                                >
                                    {indexNumber}
                                </span>
                            ) : null}
                        </div>

                        <div className="relative z-10 flex flex-col justify-between gap-6 p-7 sm:p-9 md:col-span-5">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <span className="font-display text-[11px] font-semibold tracking-[0.22em] text-gold uppercase">
                                        {indexNumber
                                            ? `${indexNumber} · Featured`
                                            : 'Featured Service'}
                                    </span>
                                    {service.icon_key ? (
                                        <span className="inline-flex h-10 w-10 items-center justify-center border border-gold/35 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                            <PublicIcon
                                                name={service.icon_key}
                                                className="h-4.5 w-4.5"
                                            />
                                        </span>
                                    ) : null}
                                </div>

                                <CardHeading className="mt-6 text-2xl text-ivory transition-colors duration-300 group-hover:text-gold sm:text-3xl">
                                    {service.name}
                                </CardHeading>

                                {service.short_description ? (
                                    <p className="mt-3 text-sm leading-relaxed text-[#c6c0b4] sm:text-[15px]">
                                        {service.short_description}
                                    </p>
                                ) : null}
                            </div>

                            <div className="flex items-center justify-between border-t border-white/10 pt-5 font-display text-xs font-semibold tracking-[0.16em] text-gold uppercase">
                                <span>
                                    {service.destination_type ===
                                    'dedicated_page'
                                        ? 'Explore Film Promotions'
                                        : 'View Service'}
                                </span>
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gold/45 transition-all duration-300 group-hover:rotate-45 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian"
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

    if (variant === 'overlay') {
        return (
            <Tilt3DCard
                maxTilt={6}
                showReticle
                cursorLabel="EXPLORE"
                className={cn(
                    'h-full border border-white/12 bg-[#11100f] transition-colors duration-300 hover:border-gold/55',
                    className,
                )}
            >
                <article className="h-full">
                    <PublicLink
                        href={service.href}
                        available={isClickable}
                        dimWhenDisabled={false}
                        className="block h-full focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-gold"
                    >
                        <div className="vvm-sheen relative aspect-[16/10] w-full overflow-hidden bg-[#0a0a0a]">
                            <ResponsiveImage
                                media={service.card_media}
                                altOverride={service.name}
                                fallbackLabel={service.name}
                                sizes="(min-width: 1280px) 380px, (min-width: 768px) 50vw, 100vw"
                                className="h-full w-full"
                                imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.07]"
                            />
                            <div
                                aria-hidden="true"
                                className="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#080808]/58 to-transparent"
                            />
                            <div className="relative z-10 absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-5 sm:p-6">
                                <div className="min-w-0">
                                    {service.icon_key ? (
                                        <span className="mb-3 inline-flex h-9 w-9 items-center justify-center border border-gold/40 bg-[#0a0a0a]/85 text-gold transition-colors duration-300 group-hover:bg-gold group-hover:text-obsidian">
                                            <PublicIcon
                                                name={service.icon_key}
                                                className="h-4 w-4"
                                            />
                                        </span>
                                    ) : null}
                                    <CardHeading className="text-ivory transition-colors group-hover:text-gold">
                                        {service.name}
                                    </CardHeading>
                                    {service.short_description ? (
                                        <p className="mt-1.5 line-clamp-2 text-sm text-[#d4cec2]">
                                            {service.short_description}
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

    if (variant === 'compact') {
        return (
            <Tilt3DCard
                maxTilt={5}
                showReticle
                cursorLabel="EXPLORE"
                className={cn(
                    'h-full border border-white/12 bg-[#12110f] transition-colors duration-300 hover:border-gold/55',
                    className,
                )}
            >
                <article className="h-full">
                    <PublicLink
                        href={service.href}
                        available={isClickable}
                        dimWhenDisabled={false}
                        className="relative z-10 flex h-full flex-col justify-between gap-6 p-6"
                    >
                        <div>
                            <div className="flex items-center justify-between gap-3">
                                <span className="inline-flex h-10 w-10 items-center justify-center border border-gold/30 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                    <PublicIcon
                                        name={service.icon_key ?? 'sparkles'}
                                        className="h-5 w-5"
                                    />
                                </span>
                                {indexNumber ? (
                                    <span className="font-display text-xs font-semibold tracking-[0.2em] text-gold/70 tabular-nums">
                                        {indexNumber}
                                    </span>
                                ) : null}
                            </div>
                            <CardHeading className="mt-5 text-ivory transition-colors group-hover:text-gold">
                                {service.name}
                            </CardHeading>
                            {service.short_description ? (
                                <p className="mt-2.5 text-sm leading-relaxed text-[#b8b2a6]">
                                    {service.short_description}
                                </p>
                            ) : null}
                        </div>
                        <span
                            className={cn(
                                'inline-flex items-center gap-2 font-display text-[11px] font-semibold tracking-[0.18em] text-gold uppercase',
                                !isClickable && 'opacity-55',
                            )}
                        >
                            <span>Explore</span>
                            <ArrowUpRight
                                className="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                aria-hidden="true"
                            />
                        </span>
                    </PublicLink>
                </article>
            </Tilt3DCard>
        );
    }

    // Default: sharp architectural image-led 3D-tilt gallery card
    return (
        <Tilt3DCard
            maxTilt={6}
            showReticle
            cursorLabel="EXPLORE"
            className={cn(
                'flex h-full flex-col border border-white/12 bg-[#12110f] transition-colors duration-300 hover:border-gold/55',
                className,
            )}
        >
            <article className="flex h-full flex-col">
                <PublicLink
                    href={service.href}
                    available={isClickable}
                    dimWhenDisabled={false}
                    className="relative z-10 flex h-full flex-col"
                >
                    <div className="vvm-sheen relative aspect-[16/10] w-full overflow-hidden border-b border-white/10 bg-[#0a0a0a]">
                        <ResponsiveImage
                            media={service.card_media}
                            altOverride={service.name}
                            fallbackLabel={service.name}
                            fallbackTone="dark"
                            loadingOverride="eager"
                            sizes="(min-width: 1280px) 420px, (min-width: 768px) 50vw, 100vw"
                            className="h-full w-full"
                            imgClassName="transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:scale-[1.07]"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 bg-gradient-to-t from-[#12110f]/70 via-transparent to-[#080808]/28"
                        />
                        {indexNumber ? (
                            <span
                                aria-hidden="true"
                                className="absolute top-3.5 left-4 z-10 border border-gold/25 bg-[#0a0a0a]/70 px-2 py-0.5 font-display text-[11px] font-bold tracking-[0.22em] text-gold tabular-nums backdrop-blur-[4px]"
                            >
                                {indexNumber}
                            </span>
                        ) : null}
                    </div>

                    <div className="flex flex-1 flex-col justify-between gap-6 p-6">
                        <div>
                            <div className="flex items-start justify-between gap-3">
                                <CardHeading className="text-ivory transition-colors duration-300 group-hover:text-gold">
                                    {service.name}
                                </CardHeading>
                                {service.icon_key ? (
                                    <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center border border-gold/30 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                        <PublicIcon
                                            name={service.icon_key}
                                            className="h-4 w-4"
                                        />
                                    </span>
                                ) : null}
                            </div>

                            {service.short_description ? (
                                <p className="mt-3 text-sm leading-relaxed text-[#b8b2a6]">
                                    {service.short_description}
                                </p>
                            ) : null}
                        </div>

                        <div
                            className={cn(
                                'flex items-center justify-between gap-2 border-t border-white/10 pt-4 font-display text-[11px] font-semibold tracking-[0.16em] whitespace-nowrap text-gold uppercase',
                                !isClickable && 'opacity-55',
                            )}
                        >
                            <span>
                                {service.destination_type === 'dedicated_page'
                                    ? 'Film Promotions'
                                    : 'View Service'}
                            </span>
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
