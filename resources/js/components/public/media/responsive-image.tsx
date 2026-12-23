import { useState } from 'react';
import { cn } from '@/lib/utils';
import type { PublicMediaDescriptor } from '@/types/public';

export type ResponsiveImageProps = {
    media?: PublicMediaDescriptor | null;
    sizes?: string;
    priority?: boolean;
    loadingOverride?: 'eager' | 'lazy';
    decodingOverride?: 'sync' | 'async' | 'auto';
    decorative?: boolean;
    altOverride?: string;
    objectFit?: 'cover' | 'contain';
    aspectClassName?: string;
    fallbackLabel?: string;
    fallbackTone?: 'dark' | 'light';
    className?: string;
    imgClassName?: string;
};

function buildSrcSet(media: PublicMediaDescriptor): string | undefined {
    if (media.srcset && media.srcset.length > 0) {
        return media.srcset
            .filter((entry) => Boolean(entry.url) && entry.width > 0)
            .map((entry) => `${entry.url} ${entry.width}w`)
            .join(', ');
    }

    if (media.variants) {
        const entries: string[] = [];
        const baseWidth = media.width ?? 1600;
        if (media.variants.thumb) {
            entries.push(
                `${media.variants.thumb} ${Math.min(baseWidth, 360)}w`,
            );
        }
        if (media.variants.card) {
            entries.push(`${media.variants.card} ${Math.min(baseWidth, 960)}w`);
        }
        if (media.variants.hero) {
            entries.push(
                `${media.variants.hero} ${Math.min(baseWidth, 1600)}w`,
            );
        }
        if (entries.length > 0) {
            return entries.join(', ');
        }
    }

    return undefined;
}

/**
 * Production-oriented responsive image primitive consuming server-side `PublicMediaDescriptor`.
 *
 * Guarantees:
 * - Emits `srcSet` strictly from verified existing responsive derivatives.
 * - Preserves natural dimensions (`width`/`height`) and container aspect ratio to prevent CLS.
 * - Applies CMS focal points via `objectPosition` without destructive cropping.
 * - Renders an intentional architectural fallback surface when media is null or fails to load.
 */
export function ResponsiveImage({
    media,
    sizes = '(min-width: 1280px) 1280px, 100vw',
    priority = false,
    loadingOverride,
    decodingOverride,
    decorative,
    altOverride,
    objectFit = 'cover',
    aspectClassName,
    fallbackLabel,
    fallbackTone = 'dark',
    className,
    imgClassName,
}: ResponsiveImageProps) {
    const [failed, setFailed] = useState(false);
    void fallbackTone;

    if (!media || !media.src || failed) {
        return (
            <div
                aria-hidden={decorative ? 'true' : undefined}
                role={decorative ? undefined : 'img'}
                aria-label={
                    decorative
                        ? undefined
                        : (altOverride ?? fallbackLabel ?? 'Visual frame')
                }
                className={cn(
                    'public-bg-graphite-atmosphere relative flex items-center justify-center overflow-hidden bg-[#12110f] text-silver',
                    aspectClassName,
                    className,
                )}
            >
                <div
                    className="pointer-events-none absolute inset-0 border border-gold/18"
                    aria-hidden="true"
                />
                {!decorative && fallbackLabel ? (
                    <span className="px-4 text-center font-display text-[11px] font-medium tracking-[0.22em] uppercase opacity-75">
                        {fallbackLabel}
                    </span>
                ) : null}
            </div>
        );
    }

    const isDecorative = decorative ?? Boolean(media.is_decorative);
    const resolvedAlt = isDecorative ? '' : (altOverride ?? media.alt ?? '');
    const srcSet = buildSrcSet(media);
    const focalX = media.focal_point?.x ?? 0.5;
    const focalY = media.focal_point?.y ?? 0.5;

    return (
        <div
            className={cn(
                'relative overflow-hidden bg-[#151412]',
                aspectClassName,
                className,
            )}
        >
            <img
                src={media.src}
                srcSet={srcSet}
                sizes={srcSet ? sizes : undefined}
                width={media.width ?? undefined}
                height={media.height ?? undefined}
                alt={resolvedAlt}
                aria-hidden={isDecorative ? 'true' : undefined}
                loading={loadingOverride ?? (priority ? 'eager' : 'lazy')}
                decoding={decodingOverride ?? (priority ? 'sync' : 'async')}
                fetchPriority={priority ? 'high' : 'auto'}
                onError={() => setFailed(true)}
                style={{
                    objectPosition: `${Math.round(focalX * 100)}% ${Math.round(focalY * 100)}%`,
                }}
                className={cn(
                    'h-full w-full',
                    objectFit === 'contain' ? 'object-contain' : 'object-cover',
                    imgClassName,
                )}
            />
        </div>
    );
}
