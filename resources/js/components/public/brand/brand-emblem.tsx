import { cn } from '@/lib/utils';

export type BrandEmblemVariant = 'gold' | 'dark' | 'champagne' | 'light';

const EMBLEM_SRC: Record<BrandEmblemVariant, string> = {
    gold: '/images/brand/vvm-symbol-gold.png',
    dark: '/images/brand/vvm-symbol-dark.png',
    champagne: '/images/brand/vvm-symbol-champagne.png',
    light: '/images/brand/vvm-symbol-light.png',
};

/**
 * Approved Visual Vibe Media bird emblem mark (derived from official branding PNGs).
 * Decorative by default (`aria-hidden="true"`) with optional subtle CSS 3D depth hover.
 */
export function BrandEmblem({
    variant = 'gold',
    src,
    alt = '',
    interactive3d = false,
    className,
}: {
    variant?: BrandEmblemVariant;
    src?: string | null;
    alt?: string;
    interactive3d?: boolean;
    className?: string;
}) {
    const resolvedSrc = src ?? EMBLEM_SRC[variant];
    const decorative = alt.trim() === '';

    return (
        <img
            src={resolvedSrc}
            alt={alt}
            aria-hidden={decorative ? 'true' : undefined}
            width={623}
            height={289}
            decoding="async"
            loading="eager"
            className={cn(
                'h-auto w-auto object-contain select-none',
                interactive3d &&
                    'vvm-emblem-3d transition-transform duration-500 ease-[var(--ease-cinema)] group-hover:[transform:perspective(700px)_rotateY(-16deg)_rotateX(6deg)_translateZ(14px)_scale(1.06)]',
                className,
            )}
        />
    );
}
