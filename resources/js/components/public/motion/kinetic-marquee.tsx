import { BrandEmblem } from '@/components/public/brand/brand-emblem';
import { cn } from '@/lib/utils';

/**
 * Single-per-page infinite editorial capability marquee ribbon.
 * Pauses gracefully on hover and freezes cleanly under `prefers-reduced-motion`.
 */
export function KineticMarquee({
    items,
    className,
}: {
    items: string[];
    className?: string;
}) {
    if (items.length === 0) {
        return null;
    }

    const renderTrack = (keyPrefix: string, ariaHidden: boolean) => (
        <div
            aria-hidden={ariaHidden || undefined}
            className="flex shrink-0 items-center"
        >
            {items.map((item, idx) => (
                <span
                    key={`${keyPrefix}-${idx}`}
                    className="inline-flex items-center gap-8 pr-8 sm:gap-12 sm:pr-12"
                >
                    <span
                        className={cn(
                            'font-display text-2xl font-bold tracking-[0.06em] whitespace-nowrap uppercase transition-colors duration-300 sm:text-3xl lg:text-4xl',
                            idx % 2 === 0
                                ? 'text-ivory/90 hover:text-gold'
                                : 'vvm-text-stroke hover:text-gold',
                        )}
                    >
                        {item}
                    </span>
                    <BrandEmblem
                        variant="gold"
                        className="h-5 w-auto shrink-0 opacity-85 transition-transform duration-500 hover:scale-110 sm:h-6"
                    />
                </span>
            ))}
        </div>
    );

    return (
        <div
            className={cn(
                'vvm-marquee-container vvm-gold-beam relative w-full overflow-hidden border-y border-white/10 bg-[#0d0c0a] py-6 sm:py-7',
                className,
            )}
        >
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 left-0 z-10 w-20 bg-gradient-to-r from-[#0d0c0a] to-transparent sm:w-32"
            />
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 right-0 z-10 w-20 bg-gradient-to-l from-[#0d0c0a] to-transparent sm:w-32"
            />
            <div className="vvm-marquee-track">
                {renderTrack('a', false)}
                {renderTrack('b', true)}
            </div>
        </div>
    );
}
