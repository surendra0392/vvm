import { AnimatedCounter } from '@/components/public/motion/animated-counter';
import { StatValue } from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { PublicStatisticItem } from '@/types/public';

/**
 * Verified statistics band.
 * Gracefully renders null when no verified items are supplied (never displays fabricated metrics).
 */
export function StatisticsBand({
    items,
    theme = 'dark',
    illustrativeLabel,
    className,
}: {
    items: PublicStatisticItem[];
    theme?: 'dark' | 'light';
    illustrativeLabel?: string;
    className?: string;
}) {
    if (items.length === 0) {
        return null;
    }

    void theme;

    return (
        <div className={className}>
            {illustrativeLabel ? (
                <p className="mb-4 text-xs font-medium tracking-wider text-gold/85 uppercase">
                    {illustrativeLabel}
                </p>
            ) : null}

            <dl className="grid grid-cols-1 gap-6 divide-y divide-white/10 border-y border-gold/20 py-8 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
                {items.map((stat, idx) => (
                    <div
                        key={`${stat.label}-${idx}`}
                        className={cn(
                            'pt-5 first:pt-0 sm:pt-0',
                            idx > 0 && 'lg:border-l lg:border-gold/20 lg:pl-7',
                        )}
                    >
                        <dd className="flex items-baseline gap-1">
                            <StatValue className="vvm-text-gold-foil">
                                <AnimatedCounter value={stat.value} />
                            </StatValue>
                            {stat.unit ? (
                                <span className="font-display text-lg font-semibold text-champagne">
                                    {stat.unit}
                                </span>
                            ) : null}
                        </dd>
                        <dt className="mt-2 font-display text-sm font-semibold text-ivory">
                            {stat.label}
                        </dt>
                        {stat.description ? (
                            <p className="mt-1 text-xs leading-relaxed text-[#a9a398]">
                                {stat.description}
                            </p>
                        ) : null}
                    </div>
                ))}
            </dl>
        </div>
    );
}
