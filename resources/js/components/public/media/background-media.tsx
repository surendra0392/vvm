import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { cn } from '@/lib/utils';
import type { PublicMediaDescriptor } from '@/types/public';

export type BackgroundOverlayPreset =
    'editorial-left' | 'vignette' | 'subtle' | 'strong' | 'none';

const OVERLAY_CLASSES: Record<BackgroundOverlayPreset, string> = {
    'editorial-left':
        'bg-gradient-to-r from-obsidian/92 via-obsidian/68 to-obsidian/22',
    vignette:
        'bg-[radial-gradient(ellipse_at_center,rgba(14,14,14,0.28)_0%,rgba(14,14,14,0.86)_100%)]',
    subtle: 'bg-obsidian/45',
    strong: 'bg-obsidian/78',
    none: '',
};

/**
 * Semantic full-bleed background media layer.
 * Uses `<ResponsiveImage decorative>` rather than CSS `background-image` so browsers
 * retain native `srcset`, `fetchPriority`, and progressive loading control.
 */
export function BackgroundMedia({
    desktopMedia,
    mobileMedia,
    overlay = 'editorial-left',
    priority = false,
    loadingOverride,
    decodingOverride,
    texture = 'obsidian-matte',
    className,
}: {
    desktopMedia?: PublicMediaDescriptor | null;
    mobileMedia?: PublicMediaDescriptor | null;
    overlay?: BackgroundOverlayPreset;
    priority?: boolean;
    loadingOverride?: 'eager' | 'lazy';
    decodingOverride?: 'sync' | 'async' | 'auto';
    texture?: 'obsidian-matte' | 'graphite-atmosphere' | 'none';
    className?: string;
}) {
    const hasDesktop = Boolean(desktopMedia?.src);
    const hasMobile = Boolean(mobileMedia?.src);

    return (
        <div
            aria-hidden="true"
            className={cn(
                'pointer-events-none absolute inset-0 overflow-hidden bg-obsidian',
                texture === 'obsidian-matte' && 'public-bg-obsidian-matte',
                texture === 'graphite-atmosphere' &&
                    'public-bg-graphite-atmosphere',
                className,
            )}
        >
            {hasDesktop ? (
                <ResponsiveImage
                    media={desktopMedia}
                    decorative
                    priority={priority}
                    loadingOverride={loadingOverride}
                    decodingOverride={decodingOverride}
                    sizes="100vw"
                    className={cn(
                        'h-full w-full',
                        hasMobile ? 'hidden md:block' : 'block',
                    )}
                />
            ) : null}

            {hasMobile ? (
                <ResponsiveImage
                    media={mobileMedia}
                    decorative
                    priority={priority}
                    loadingOverride={loadingOverride}
                    decodingOverride={decodingOverride}
                    sizes="100vw"
                    className="block h-full w-full md:hidden"
                />
            ) : null}

            {overlay !== 'none' ? (
                <div
                    className={cn('absolute inset-0', OVERLAY_CLASSES[overlay])}
                />
            ) : null}
        </div>
    );
}
