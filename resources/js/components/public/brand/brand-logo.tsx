import { cn } from '@/lib/utils';

export type BrandLogoProps = {
    surface?: 'dark' | 'light';
    size?: 'sm' | 'md' | 'lg';
    imageSrc?: string | null;
    lightSurfaceAsset?: string | null;
    brandName?: string;
    showTagline?: boolean;
    className?: string;
};

const IMAGE_HEIGHT: Record<'sm' | 'md' | 'lg', string> = {
    sm: 'h-6 sm:h-7',
    md: 'h-7 sm:h-8',
    lg: 'h-9 sm:h-11',
};

const WORDMARK_SIZE: Record<'sm' | 'md' | 'lg', { top: string; sub: string }> =
    {
        sm: {
            top: 'text-sm tracking-[0.18em]',
            sub: 'text-[9px] tracking-[0.34em]',
        },
        md: {
            top: 'text-base sm:text-lg tracking-[0.18em]',
            sub: 'text-[10px] tracking-[0.36em]',
        },
        lg: {
            top: 'text-xl sm:text-2xl tracking-[0.18em]',
            sub: 'text-[11px] tracking-[0.38em]',
        },
    };

/**
 * Approved Visual Vibe Media logo presentation.
 *
 * - Renders official uploaded Media Library logo artwork when configured (`imageSrc`).
 * - On light surfaces (`surface="light"`), renders the approved owner-supplied
 *   `vvm-logo-light.png` raster lockup (`640×388`, exact original proportions) when present.
 * - On dark surfaces where the dark-background vector/PNG export from `Logo VVM Main.ai`
 *   has not yet been supplied, renders the approved Montserrat typographic fallback
 *   (never invents SVG bird paths or substitutes unrelated icons).
 */
export function BrandLogo({
    surface = 'dark',
    size = 'md',
    imageSrc,
    lightSurfaceAsset,
    brandName = 'Visual Vibe Media',
    showTagline = false,
    className,
}: BrandLogoProps) {
    const resolvedImage =
        imageSrc ?? (surface === 'light' ? lightSurfaceAsset : null) ?? null;

    if (resolvedImage) {
        return (
            <span
                className={cn(
                    'vvm-emblem-3d inline-flex items-center',
                    className,
                )}
            >
                <img
                    src={resolvedImage}
                    alt={brandName}
                    width={1810}
                    height={289}
                    decoding="async"
                    className={cn(
                        'w-auto max-w-full object-contain transition-transform duration-300 ease-[var(--ease-cinema)] select-none hover:scale-[1.02]',
                        IMAGE_HEIGHT[size],
                    )}
                />
            </span>
        );
    }

    const isDark = surface === 'dark';
    const sizes = WORDMARK_SIZE[size];

    return (
        <span
            className={cn(
                'inline-flex flex-col leading-none select-none',
                className,
            )}
        >
            <span
                className={cn(
                    'font-display font-bold uppercase',
                    sizes.top,
                    isDark ? 'text-ivory' : 'text-obsidian',
                )}
            >
                Visual Vibe
            </span>
            <span
                className={cn(
                    'mt-1 flex items-center gap-2 font-display font-medium uppercase',
                    sizes.sub,
                    isDark ? 'text-gold' : 'text-[#71511d]',
                )}
            >
                <span
                    className={cn(
                        'inline-block h-px w-4',
                        isDark ? 'bg-gold/75' : 'bg-[#71511d]/70',
                    )}
                    aria-hidden="true"
                />
                Media
                <span
                    className={cn(
                        'inline-block h-px w-4',
                        isDark ? 'bg-gold/75' : 'bg-[#71511d]/70',
                    )}
                    aria-hidden="true"
                />
            </span>
            {showTagline ? (
                <span
                    className={cn(
                        'mt-2 text-[10px] tracking-[0.16em] uppercase',
                        isDark ? 'text-silver' : 'text-[#59554d]',
                    )}
                >
                    We Create. We Connect. We Make Brands Visible.
                </span>
            ) : null}
        </span>
    );
}
