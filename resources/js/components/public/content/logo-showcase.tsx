import { PublicLink } from '@/components/public/buttons/public-link';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { cn } from '@/lib/utils';
import type { PublicLogoItem } from '@/types/public';

/**
 * Approved client and partner logo showcase in unified dark gallery framing.
 */
export function LogoShowcase({
    items,
    theme = 'dark',
    ariaLabel = 'Approved clients and partners',
    className,
}: {
    items: PublicLogoItem[];
    theme?: 'dark' | 'light';
    ariaLabel?: string;
    className?: string;
}) {
    void theme;
    if (items.length === 0) {
        return null;
    }

    return (
        <ul
            aria-label={ariaLabel}
            className={cn(
                'grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5',
                className,
            )}
        >
            {items.map((item) => {
                const inner = item.logo ? (
                    <ResponsiveImage
                        media={item.logo}
                        altOverride={item.name}
                        objectFit="contain"
                        sizes="180px"
                        className="h-10 w-full max-w-[160px]"
                    />
                ) : (
                    <span className="font-display text-sm font-semibold tracking-[0.14em] text-ivory/85 uppercase transition-colors group-hover:text-gold">
                        {item.name}
                    </span>
                );

                const tileClasses =
                    'flex min-h-24 items-center justify-center border border-white/10 bg-[#12110f] px-5 py-4 transition-colors duration-300 hover:border-gold/45';

                return (
                    <li key={item.slug ?? item.name}>
                        <Tilt3DCard maxTilt={3}>
                            {item.website_url ? (
                                <PublicLink
                                    href={item.website_url}
                                    external
                                    aria-label={`Visit ${item.name}`}
                                    className={cn(tileClasses, 'relative z-10')}
                                >
                                    {inner}
                                </PublicLink>
                            ) : (
                                <div
                                    className={cn(tileClasses, 'relative z-10')}
                                >
                                    {inner}
                                </div>
                            )}
                        </Tilt3DCard>
                    </li>
                );
            })}
        </ul>
    );
}
