import { Play, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { useFocusTrap } from '@/hooks/public/use-focus-trap';
import {
    isSafeManagedVideoSrc,
    resolveApprovedVideoEmbedUrl,
} from '@/lib/public/links';
import { cn } from '@/lib/utils';
import type { PublicMediaDescriptor, PublicVideoSource } from '@/types/public';

export type VideoPresentationProps = {
    source?: PublicVideoSource | null;
    poster?: PublicMediaDescriptor | null;
    title: string;
    caption?: string | null;
    presentation?: 'inline' | 'modal';
    aspectClassName?: string;
    className?: string;
};

/**
 * Safe public video presentation component.
 *
 * Security guarantees:
 * - Permits ONLY validated managed video files or strictly parsed YouTube/Vimeo embed URLs.
 * - Rejects raw iframe HTML, unsafe schemes, or untrusted domains.
 * - Never autoplays with audio; modal mode traps keyboard focus and closes cleanly on Escape.
 */
export function VideoPresentation({
    source,
    poster,
    title,
    caption,
    presentation = 'inline',
    aspectClassName = 'aspect-video',
    className,
}: VideoPresentationProps) {
    const [playing, setPlaying] = useState(false);
    const modalRef = useRef<HTMLDivElement | null>(null);

    const isModalActive = presentation === 'modal' && playing;

    useFocusTrap({
        active: isModalActive,
        containerRef: modalRef,
        onClose: () => setPlaying(false),
        lockScroll: true,
    });

    const embedUrl =
        source && source.provider !== 'managed'
            ? resolveApprovedVideoEmbedUrl(source.provider, source.url)
            : null;
    const managedSrc =
        source &&
        source.provider === 'managed' &&
        isSafeManagedVideoSrc(source.src)
            ? source.src
            : null;

    const isPlayable = Boolean(embedUrl || managedSrc);

    const renderPlayer = () => {
        if (managedSrc) {
            return (
                <video
                    controls
                    playsInline
                    preload="metadata"
                    poster={poster?.src}
                    aria-label={title}
                    className="h-full w-full bg-obsidian object-cover"
                >
                    <source
                        src={managedSrc}
                        type={
                            source?.provider === 'managed'
                                ? (source.mimeType ?? 'video/mp4')
                                : 'video/mp4'
                        }
                    />
                    Your browser does not support video playback.
                </video>
            );
        }

        if (embedUrl) {
            return (
                <iframe
                    src={embedUrl}
                    title={title}
                    loading="lazy"
                    allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowFullScreen
                    referrerPolicy="strict-origin-when-cross-origin"
                    className="h-full w-full border-0 bg-obsidian"
                />
            );
        }

        return null;
    };

    return (
        <figure className={cn('w-full', className)}>
            <div
                className={cn(
                    'group relative w-full overflow-hidden rounded-md border border-white/12 bg-[#141414]',
                    aspectClassName,
                )}
            >
                {presentation === 'inline' && playing && isPlayable ? (
                    renderPlayer()
                ) : (
                    <>
                        <ResponsiveImage
                            media={poster}
                            altOverride={title}
                            fallbackLabel={title}
                            className="h-full w-full"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute inset-0 bg-gradient-to-t from-obsidian/80 via-obsidian/30 to-transparent"
                        />

                        <div className="absolute inset-0 flex flex-col items-center justify-center p-4 text-center">
                            {isPlayable ? (
                                <button
                                    type="button"
                                    onClick={() => setPlaying(true)}
                                    aria-label={`Play video: ${title}`}
                                    className="inline-flex h-16 w-16 items-center justify-center rounded-full border border-gold bg-obsidian/80 text-gold transition-transform duration-200 hover:scale-105 hover:bg-gold hover:text-obsidian focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold"
                                >
                                    <Play
                                        className="ml-0.5 h-6 w-6 fill-current"
                                        aria-hidden="true"
                                    />
                                </button>
                            ) : (
                                <span className="rounded-sm border border-gold/30 bg-obsidian/85 px-3.5 py-1.5 font-display text-xs font-medium tracking-wider text-silver uppercase">
                                    Video preview unavailable
                                </span>
                            )}
                            <span className="mt-3 font-display text-sm font-semibold text-ivory">
                                {title}
                            </span>
                        </div>
                    </>
                )}
            </div>

            {caption ? (
                <figcaption className="mt-2.5 text-xs text-silver">
                    {caption}
                </figcaption>
            ) : null}

            {isModalActive ? (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={title}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/88 p-4 sm:p-8"
                    onClick={() => setPlaying(false)}
                >
                    <div
                        ref={modalRef}
                        tabIndex={-1}
                        onClick={(e) => e.stopPropagation()}
                        className="relative w-full max-w-5xl overflow-hidden rounded-md border border-gold/30 bg-obsidian shadow-2xl"
                    >
                        <div className="flex items-center justify-between border-b border-white/10 px-5 py-3.5">
                            <span className="font-display text-sm font-semibold text-ivory">
                                {title}
                            </span>
                            <button
                                type="button"
                                onClick={() => setPlaying(false)}
                                aria-label="Close video dialog"
                                className="inline-flex h-10 w-10 items-center justify-center rounded-md border border-white/15 text-ivory transition-colors hover:border-gold hover:text-gold"
                            >
                                <X className="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                        <div className="aspect-video w-full">
                            {renderPlayer()}
                        </div>
                    </div>
                </div>
            ) : null}
        </figure>
    );
}
