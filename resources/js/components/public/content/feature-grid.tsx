import { ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicFeatureItem } from '@/types/public';

export type FeatureGridVariant = 'dividers' | 'bordered' | 'numbered';

export function FeatureGrid({
    items,
    variant = 'dividers',
    columns = 4,
    theme = 'dark',
    className,
}: {
    items: PublicFeatureItem[];
    variant?: FeatureGridVariant;
    columns?: 2 | 3 | 4;
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;
    if (items.length === 0) {
        return null;
    }

    const colClasses =
        columns === 2
            ? 'grid-cols-1 md:grid-cols-2'
            : columns === 3
              ? 'grid-cols-1 md:grid-cols-3'
              : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4';

    if (variant === 'dividers') {
        return (
            <div
                className={cn(
                    'grid divide-y divide-white/10 border-y border-white/10 sm:divide-y-0',
                    colClasses,
                    className,
                )}
            >
                {items.map((item, idx) => (
                    <Tilt3DCard
                        key={item.id ?? `${item.title}-${idx}`}
                        maxTilt={0}
                        className={cn(
                            'flex flex-col gap-4 px-2 py-8 transition-colors duration-300 hover:bg-[#141310] sm:px-7 lg:py-10',
                            idx > 0 && 'lg:border-l lg:border-gold/18',
                        )}
                    >
                        <div className="relative z-10 flex h-full flex-col gap-4">
                            {item.icon_key ? (
                                <span className="inline-flex h-11 w-11 items-center justify-center border border-gold/30 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                    <PublicIcon
                                        name={item.icon_key}
                                        className="h-5 w-5"
                                    />
                                </span>
                            ) : null}

                            <h3 className="font-display text-lg font-semibold text-ivory transition-colors group-hover:text-gold">
                                {item.title}
                            </h3>

                            {item.description ? (
                                <p className="text-sm leading-relaxed text-[#b8b2a6]">
                                    {item.description}
                                </p>
                            ) : null}

                            {item.href ? (
                                <PublicLink
                                    href={item.href}
                                    available={item.available !== false}
                                    className="mt-auto inline-flex items-center gap-1.5 pt-2 font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase"
                                >
                                    <span>Learn more</span>
                                    <ArrowUpRight
                                        className="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                </PublicLink>
                            ) : null}
                        </div>
                    </Tilt3DCard>
                ))}
            </div>
        );
    }

    return (
        <div className={cn('grid gap-5 lg:gap-6', colClasses, className)}>
            {items.map((item, idx) => (
                <Tilt3DCard
                    key={item.id ?? `${item.title}-${idx}`}
                    maxTilt={4}
                    showReticle
                    className="flex flex-col gap-4 border border-white/12 bg-[#12110f] p-6 transition-colors duration-300 hover:border-gold/55 sm:p-7"
                >
                    <div className="relative z-10 flex flex-col gap-4">
                        <div className="flex items-center justify-between gap-3">
                            {variant === 'numbered' ? (
                                <span className="font-display text-xs font-bold tracking-[0.24em] text-gold tabular-nums">
                                    {String(idx + 1).padStart(2, '0')}
                                </span>
                            ) : null}
                            {item.icon_key ? (
                                <span className="inline-flex h-10 w-10 items-center justify-center border border-gold/30 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                    <PublicIcon
                                        name={item.icon_key}
                                        className="h-5 w-5"
                                    />
                                </span>
                            ) : null}
                        </div>

                        <h3 className="font-display text-lg font-semibold text-ivory transition-colors group-hover:text-gold">
                            {item.title}
                        </h3>

                        {item.description ? (
                            <p className="text-sm leading-relaxed text-[#b8b2a6]">
                                {item.description}
                            </p>
                        ) : null}
                    </div>
                </Tilt3DCard>
            ))}
        </div>
    );
}
