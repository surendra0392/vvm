import { Maximize2 } from 'lucide-react';
import { useCallback, useState } from 'react';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { ProjectLightbox } from '@/components/public/portfolio/ProjectLightbox';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { cn } from '@/lib/utils';
import type { ProjectGalleryItem } from '@/types/portfolio';

export function ProjectGallery({
    items,
    projectTitle,
    layout = 'two-col',
}: {
    items: ProjectGalleryItem[];
    projectTitle: string;
    layout?: 'single' | 'two-col' | 'three-col' | 'editorial-mixed';
}) {
    const [activeIndex, setActiveIndex] = useState<number | null>(null);
    const handleClose = useCallback(() => setActiveIndex(null), []);

    if (items.length === 0) {
        return null;
    }

    const gridClass =
        layout === 'single' || items.length === 1
            ? 'grid-cols-1'
            : layout === 'three-col'
              ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'
              : 'grid-cols-1 md:grid-cols-2';

    return (
        <PublicSection id="project-gallery" theme="dark" spacing="lg" borderTop>
            <SectionHeading
                eyebrow="VISUAL EXHIBITION"
                heading="Project Gallery"
                description="Select any frame to inspect deliverables, artwork and visual details at high resolution."
                theme="dark"
                className="mb-10"
            />

            <div className={cn('grid gap-6 lg:gap-8', gridClass)}>
                {items.map((item, idx) => {
                    const spanFull =
                        layout === 'editorial-mixed' && idx % 3 === 0;
                    const isContain = item.fit === 'contain';
                    const aspectClass = isContain
                        ? 'aspect-[4/3]'
                        : spanFull
                          ? 'aspect-[16/9]'
                          : 'aspect-[16/10]';

                    return (
                        <figure
                            key={`${item.media.id}-${idx}`}
                            className={cn(
                                'group flex flex-col',
                                spanFull && 'md:col-span-2',
                            )}
                        >
                            <button
                                type="button"
                                onClick={() => setActiveIndex(idx)}
                                aria-label={`Inspect gallery item ${idx + 1}: ${item.caption ?? item.media.alt ?? projectTitle}`}
                                className={cn(
                                    'relative w-full overflow-hidden rounded-md border border-white/12 bg-[#141414] text-left transition-colors hover:border-gold/55 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold',
                                    aspectClass,
                                )}
                            >
                                <ImageReveal
                                    variant="scale-settle"
                                    delay={Math.min(idx, 5) * 0.05}
                                    className="h-full w-full"
                                >
                                    <ResponsiveImage
                                        media={item.media}
                                        altOverride={
                                            item.media.alt ||
                                            `${projectTitle} deliverable ${idx + 1}`
                                        }
                                        fallbackLabel={projectTitle}
                                        objectFit={item.fit}
                                        sizes={
                                            spanFull || items.length === 1
                                                ? '(min-width: 1024px) 1200px, 100vw'
                                                : '(min-width: 1024px) 600px, 100vw'
                                        }
                                        className={cn(
                                            'h-full w-full',
                                            isContain && 'p-4',
                                        )}
                                        imgClassName={cn(
                                            'transition-transform duration-500 ease-[var(--ease-editorial)]',
                                            !isContain &&
                                                'group-hover:scale-[1.02]',
                                        )}
                                    />
                                </ImageReveal>

                                <span
                                    aria-hidden="true"
                                    className="absolute right-3 bottom-3 inline-flex h-9 w-9 items-center justify-center rounded-full border border-gold/40 bg-obsidian/80 text-gold transition-colors group-hover:bg-gold group-hover:text-obsidian"
                                >
                                    <Maximize2 className="h-4 w-4" />
                                </span>
                            </button>

                            {item.caption || item.credit ? (
                                <figcaption className="mt-3 flex flex-wrap items-baseline justify-between gap-2 text-xs text-silver">
                                    <span>{item.caption}</span>
                                    {item.credit ? (
                                        <span className="text-silver/75">
                                            Credit: {item.credit}
                                        </span>
                                    ) : null}
                                </figcaption>
                            ) : null}
                        </figure>
                    );
                })}
            </div>

            {activeIndex !== null ? (
                <ProjectLightbox
                    items={items}
                    activeIndex={activeIndex}
                    onChangeIndex={setActiveIndex}
                    onClose={handleClose}
                    projectTitle={projectTitle}
                />
            ) : null}
        </PublicSection>
    );
}
