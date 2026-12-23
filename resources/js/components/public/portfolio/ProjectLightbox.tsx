import { ChevronLeft, ChevronRight, X } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { useFocusTrap } from '@/hooks/public/use-focus-trap';
import type { ProjectGalleryItem } from '@/types/portfolio';

export function ProjectLightbox({
    items,
    activeIndex,
    onChangeIndex,
    onClose,
    projectTitle,
}: {
    items: ProjectGalleryItem[];
    activeIndex: number | null;
    onChangeIndex: (nextIndex: number) => void;
    onClose: () => void;
    projectTitle: string;
}) {
    const dialogRef = useRef<HTMLDivElement | null>(null);
    const touchStartX = useRef<number | null>(null);
    const isOpen =
        activeIndex !== null && activeIndex >= 0 && activeIndex < items.length;
    const current = isOpen ? items[activeIndex] : null;

    useFocusTrap({
        active: isOpen,
        containerRef: dialogRef,
        onClose,
        lockScroll: true,
    });

    useEffect(() => {
        if (!isOpen || activeIndex === null || items.length < 2) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                onChangeIndex((activeIndex + 1) % items.length);
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                onChangeIndex((activeIndex - 1 + items.length) % items.length);
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isOpen, activeIndex, items.length, onChangeIndex]);

    if (!isOpen || !current || activeIndex === null) {
        return null;
    }

    const fullSrc = current.media.variants?.hero ?? current.media.src;
    const alt =
        current.media.alt ||
        `${projectTitle} exhibition image ${activeIndex + 1}`;
    const counter = `${String(activeIndex + 1).padStart(2, '0')} / ${String(items.length).padStart(2, '0')}`;

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={`${projectTitle} image viewer`}
            className="fixed inset-0 z-50 flex flex-col bg-black/92 text-ivory"
            onClick={onClose}
            onTouchStart={(e) => {
                touchStartX.current = e.touches[0]?.clientX ?? null;
            }}
            onTouchEnd={(e) => {
                if (touchStartX.current === null || items.length < 2) return;
                const endX =
                    e.changedTouches[0]?.clientX ?? touchStartX.current;
                const delta = endX - touchStartX.current;
                touchStartX.current = null;
                if (Math.abs(delta) > 48) {
                    onChangeIndex(
                        delta < 0
                            ? (activeIndex + 1) % items.length
                            : (activeIndex - 1 + items.length) % items.length,
                    );
                }
            }}
        >
            <div
                ref={dialogRef}
                tabIndex={-1}
                onClick={(e) => e.stopPropagation()}
                className="flex h-full w-full flex-col outline-none"
            >
                <div className="flex items-center justify-between border-b border-white/10 px-5 py-4 sm:px-8">
                    <div className="flex items-center gap-4">
                        <span className="font-display text-xs font-semibold tracking-[0.18em] text-gold tabular-nums">
                            {counter}
                        </span>
                        <span className="hidden text-xs text-silver sm:inline">
                            {projectTitle}
                        </span>
                    </div>

                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Close image lightbox"
                        className="inline-flex h-10 w-10 items-center justify-center rounded-md border border-white/20 text-ivory transition-colors hover:border-gold hover:text-gold"
                    >
                        <X className="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <div className="relative flex min-h-0 flex-1 items-center justify-center p-4 sm:p-10">
                    {items.length > 1 ? (
                        <button
                            type="button"
                            onClick={() =>
                                onChangeIndex(
                                    (activeIndex - 1 + items.length) %
                                        items.length,
                                )
                            }
                            aria-label="Previous image"
                            className="absolute left-3 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-obsidian/80 text-ivory transition-colors hover:border-gold hover:text-gold sm:left-6"
                        >
                            <ChevronLeft
                                className="h-5 w-5"
                                aria-hidden="true"
                            />
                        </button>
                    ) : null}

                    <img
                        src={fullSrc}
                        alt={alt}
                        className="max-h-full max-w-full rounded-sm object-contain select-none"
                    />

                    {items.length > 1 ? (
                        <button
                            type="button"
                            onClick={() =>
                                onChangeIndex((activeIndex + 1) % items.length)
                            }
                            aria-label="Next image"
                            className="absolute right-3 z-10 inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-obsidian/80 text-ivory transition-colors hover:border-gold hover:text-gold sm:right-6"
                        >
                            <ChevronRight
                                className="h-5 w-5"
                                aria-hidden="true"
                            />
                        </button>
                    ) : null}
                </div>

                {current.caption || current.credit ? (
                    <div className="border-t border-white/10 px-5 py-3.5 text-center sm:px-8">
                        {current.caption ? (
                            <p className="font-sans text-sm text-ivory">
                                {current.caption}
                            </p>
                        ) : null}
                        {current.credit ? (
                            <p className="mt-1 font-sans text-xs text-silver">
                                Credit: {current.credit}
                            </p>
                        ) : null}
                    </div>
                ) : null}
            </div>
        </div>
    );
}
