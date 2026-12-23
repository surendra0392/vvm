import type { PropsWithChildren, ReactNode } from 'react';
import { PublicContainer } from '@/components/public/layout/container';
import { cn } from '@/lib/utils';
import type {
    PublicContainerVariant,
    PublicSectionTheme,
    PublicSpacingPreset,
} from '@/types/public';

export type PublicSectionProps = PropsWithChildren<{
    id?: string;
    theme?: PublicSectionTheme;
    container?: PublicContainerVariant;
    spacing?: PublicSpacingPreset;
    texture?:
        | 'none'
        | 'obsidian-matte'
        | 'graphite-atmosphere'
        | 'champagne-satin'
        | 'grid';
    borderTop?: boolean;
    borderBottom?: boolean;
    ariaLabel?: string;
    ariaLabelledBy?: string;
    backgroundSlot?: ReactNode;
    className?: string;
    containerClassName?: string;
}>;

// Unified Full Cinematic Dark Gallery surface depths — smooth studio tonal shifts without jarring white bands.
const THEME_CLASSES: Record<PublicSectionTheme, string> = {
    dark: 'bg-[#0a0a0a] text-ivory public-bg-obsidian-matte',
    light: 'public-surface-light bg-[#11100f] text-ivory public-bg-charcoal-studio',
    graphite: 'bg-[#141312] text-ivory public-bg-graphite-atmosphere',
    champagne: 'public-surface-champagne public-bg-champagne-satin text-ivory',
    media: 'bg-[#090909] text-ivory',
};

const SPACING_CLASSES: Record<PublicSpacingPreset, string> = {
    lg: 'py-20 sm:py-24 lg:py-32 xl:py-36',
    md: 'py-14 sm:py-20 lg:py-26',
    sm: 'py-10 sm:py-14 lg:py-18',
    none: 'py-0',
};

const TEXTURE_CLASSES: Record<
    NonNullable<PublicSectionProps['texture']>,
    string
> = {
    none: '',
    'obsidian-matte': 'public-bg-obsidian-matte',
    'graphite-atmosphere': 'public-bg-graphite-atmosphere',
    'champagne-satin': 'public-bg-champagne-satin',
    grid: 'vvm-atelier-grid',
};

export function PublicSection({
    id,
    theme = 'dark',
    container = 'standard',
    spacing = 'md',
    texture = 'none',
    borderTop = false,
    borderBottom = false,
    ariaLabel,
    ariaLabelledBy,
    backgroundSlot,
    className,
    containerClassName,
    children,
}: PublicSectionProps) {
    return (
        <section
            id={id}
            aria-label={ariaLabel}
            aria-labelledby={ariaLabelledBy}
            data-section-theme={theme}
            className={cn(
                'relative overflow-x-clip',
                THEME_CLASSES[theme],
                texture !== 'none' && TEXTURE_CLASSES[texture],
                SPACING_CLASSES[spacing],
                borderTop && 'vvm-gold-beam border-t border-white/[0.06]',
                borderBottom && 'border-b border-white/[0.06]',
                className,
            )}
        >
            {backgroundSlot ? (
                <div
                    className="pointer-events-none absolute inset-0 overflow-hidden"
                    aria-hidden="true"
                >
                    {backgroundSlot}
                </div>
            ) : null}
            <PublicContainer
                variant={container}
                className={cn('relative z-10', containerClassName)}
            >
                {children}
            </PublicContainer>
        </section>
    );
}
