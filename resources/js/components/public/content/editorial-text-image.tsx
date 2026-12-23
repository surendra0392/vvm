import { PublicButton } from '@/components/public/buttons/public-button';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { ParallaxMedia } from '@/components/public/motion/parallax-media';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import {
    EyebrowLabel,
    SectionHeadingText,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import { cn } from '@/lib/utils';
import type { RichTextNode } from '@/types/admin';
import type { PublicCta, PublicMediaDescriptor } from '@/types/public';

export type EditorialTextImageLayout =
    'image-left' | 'image-right' | 'asymmetric' | 'stacked';

export function EditorialTextImage({
    eyebrow,
    sectionNumber,
    heading,
    highlightedPhrase,
    bodyNodes,
    plainBody,
    media,
    cta,
    layout = 'image-right',
    theme = 'dark',
    className,
}: {
    eyebrow?: string | null;
    sectionNumber?: string | null;
    heading: string;
    highlightedPhrase?: string | null;
    bodyNodes?: RichTextNode[] | null;
    plainBody?: string | null;
    media?: PublicMediaDescriptor | null;
    cta?: PublicCta | null;
    layout?: EditorialTextImageLayout;
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;
    const isStacked = layout === 'stacked';
    const imageFirst = layout === 'image-left';

    const contentBlock = (
        <div
            className={cn(
                isStacked
                    ? 'max-w-3xl'
                    : layout === 'asymmetric'
                      ? 'lg:col-span-5'
                      : 'lg:col-span-6',
                imageFirst && !isStacked && 'lg:order-2',
            )}
        >
            {eyebrow ? (
                <EyebrowLabel
                    index={sectionNumber ?? undefined}
                    tone="dark"
                    className="mb-5"
                >
                    {eyebrow}
                </EyebrowLabel>
            ) : null}

            <SectionHeadingText className="text-ivory">
                <span>{heading}</span>
                {highlightedPhrase ? (
                    <>
                        {' '}
                        <span className="vvm-text-gold-foil italic">
                            {highlightedPhrase}
                        </span>
                    </>
                ) : null}
            </SectionHeadingText>

            {bodyNodes && bodyNodes.length > 0 ? (
                <RichTextRenderer
                    nodes={bodyNodes}
                    theme="dark"
                    className="mt-6"
                />
            ) : plainBody ? (
                <p className="mt-6 max-w-[60ch] text-base leading-relaxed text-[#c8c2b7]">
                    {plainBody}
                </p>
            ) : null}

            {cta ? (
                <div className="mt-9">
                    <MagneticWrapper>
                        <PublicButton
                            href={cta.href}
                            available={cta.available !== false}
                            external={cta.is_external}
                            variant="primary"
                            surface="dark"
                            showArrow
                        >
                            {cta.label}
                        </PublicButton>
                    </MagneticWrapper>
                </div>
            ) : null}
        </div>
    );

    const mediaBlock = (
        <div
            className={cn(
                isStacked
                    ? 'w-full'
                    : layout === 'asymmetric'
                      ? 'lg:col-span-7'
                      : 'lg:col-span-6',
                imageFirst && !isStacked && 'lg:order-1',
            )}
        >
            <Tilt3DCard
                maxTilt={5}
                showReticle
                cursorLabel="VIEW"
                className="border border-gold/25 bg-[#0c0b09] p-2"
            >
                <ImageReveal variant="mask-up">
                    <ParallaxMedia percent={5}>
                        <ResponsiveImage
                            media={media}
                            altOverride={heading}
                            fallbackLabel={heading}
                            fallbackTone="dark"
                            aspectClassName="aspect-[16/10]"
                            sizes={
                                isStacked
                                    ? '(min-width: 1280px) 1280px, 100vw'
                                    : '(min-width: 1024px) 50vw, 100vw'
                            }
                        />
                    </ParallaxMedia>
                </ImageReveal>
            </Tilt3DCard>
        </div>
    );

    return (
        <div
            className={cn(
                isStacked
                    ? 'flex flex-col gap-10'
                    : 'grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-16',
                className,
            )}
        >
            {contentBlock}
            {mediaBlock}
        </div>
    );
}
