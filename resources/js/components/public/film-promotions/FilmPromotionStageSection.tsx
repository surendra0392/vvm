import { Check } from 'lucide-react';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { ParallaxMedia } from '@/components/public/motion/parallax-media';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { EyebrowLabel } from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicSectionDto } from '@/types/public';

export function FilmPromotionStageSection({
    section,
    stageOrder,
}: {
    section: PublicSectionDto;
    stageOrder: number;
}) {
    const stageVariant =
        section.layout_variant ??
        (section.config?.stage_key === 'theatrical_release'
            ? 'theatrical'
            : section.config?.stage_key === 'post_release'
              ? 'post-release'
              : 'pre-release');

    const media =
        section.media?.featured?.[0] ?? section.media?.hero?.[0] ?? null;
    const allItems = section.items ?? [];
    const deliverables = allItems.filter(
        (item) =>
            item.subtitle?.toLowerCase() === 'deliverable' ||
            item.subtitle?.toLowerCase() === 'reporting scope',
    );
    const capabilities = allItems.filter(
        (item) => !deliverables.includes(item),
    );
    const sectionNum = String(stageOrder).padStart(2, '0');

    if (stageVariant === 'theatrical') {
        return (
            <PublicSection
                id={section.section_key}
                theme="dark"
                spacing="lg"
                borderTop
                className="scroll-mt-24"
            >
                <ScrollReveal>
                    <SectionHeading
                        eyebrow={
                            section.eyebrow ?? 'STAGE 02 — THEATRICAL RELEASE'
                        }
                        sectionNumber={sectionNum}
                        heading={section.heading ?? 'Amplify Visibility.'}
                        highlightedPhrase={
                            section.config?.highlighted_phrase ??
                            'Connect With Audiences.'
                        }
                        description={section.description}
                        align="split"
                        theme="dark"
                        className="mb-10"
                    />

                    {media ? (
                        <ImageReveal
                            variant="mask-up"
                            className="relative mb-12 aspect-[16/9] w-full rounded-md border border-gold/20 bg-obsidian lg:aspect-[21/9]"
                        >
                            <ParallaxMedia
                                percent={8}
                                className="h-full w-full"
                            >
                                <ResponsiveImage
                                    media={media}
                                    altOverride={
                                        media.alt ||
                                        'Theatrical release film promotion visual'
                                    }
                                    fallbackLabel={
                                        section.heading ?? 'Theatrical Release'
                                    }
                                    sizes="(min-width: 1280px) 1280px, 100vw"
                                    className="h-full w-full"
                                />
                            </ParallaxMedia>
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute inset-0 bg-gradient-to-t from-obsidian/85 via-obsidian/15 to-transparent"
                            />
                            {section.subheading ? (
                                <p className="absolute right-6 bottom-5 left-6 font-display text-xs font-semibold tracking-[0.2em] text-gold uppercase">
                                    {section.subheading}
                                </p>
                            ) : null}
                        </ImageReveal>
                    ) : null}

                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {capabilities.map((cap, idx) => (
                            <div
                                key={`${section.section_key}-cap-${idx}`}
                                className="vvm-spotlight-card flex items-start gap-4 border border-white/12 bg-[#12110f] p-5 transition-colors hover:border-gold/50"
                            >
                                {cap.icon_key ? (
                                    <span className="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-sm border border-gold/30 bg-obsidian text-gold">
                                        <PublicIcon
                                            name={cap.icon_key}
                                            className="h-4 w-4"
                                        />
                                    </span>
                                ) : null}
                                <div>
                                    <p className="font-display text-sm font-semibold text-ivory">
                                        {cap.title}
                                    </p>
                                    {cap.description ? (
                                        <p className="mt-1.5 text-sm leading-relaxed text-[#d8d3c8]">
                                            {cap.description}
                                        </p>
                                    ) : null}
                                </div>
                            </div>
                        ))}
                    </div>
                </ScrollReveal>
            </PublicSection>
        );
    }

    if (stageVariant === 'post-release') {
        return (
            <PublicSection
                id={section.section_key}
                theme="light"
                spacing="lg"
                borderTop
                className="scroll-mt-24"
            >
                <ScrollReveal>
                    <div className="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-14">
                        <div className="lg:col-span-6">
                            <SectionHeading
                                eyebrow={
                                    section.eyebrow ?? 'STAGE 03 — POST-RELEASE'
                                }
                                sectionNumber={sectionNum}
                                heading={
                                    section.heading ?? 'Sustain the Momentum.'
                                }
                                highlightedPhrase={
                                    section.config?.highlighted_phrase ??
                                    'Keep the Story Visible.'
                                }
                                description={section.description}
                                theme="light"
                            />

                            {capabilities.length > 0 ? (
                                <ul className="mt-8 divide-y divide-white/10 border-t border-b border-white/10">
                                    {capabilities.map((cap, idx) => (
                                        <li
                                            key={`${section.section_key}-post-${idx}`}
                                            className="flex items-start gap-3.5 py-4"
                                        >
                                            {cap.icon_key ? (
                                                <span className="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center border border-gold/30 bg-[#0d0c0a] text-gold">
                                                    <PublicIcon
                                                        name={cap.icon_key}
                                                        className="h-4 w-4"
                                                    />
                                                </span>
                                            ) : null}
                                            <span className="text-sm font-medium text-ivory sm:text-base">
                                                {cap.title}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            ) : null}
                        </div>

                        <div className="lg:col-span-6">
                            {media ? (
                                <ImageReveal
                                    variant="scale-settle"
                                    className="aspect-[4/3] border border-gold/25 bg-[#0a0a0a]"
                                >
                                    <ParallaxMedia
                                        percent={6}
                                        className="h-full w-full"
                                    >
                                        <ResponsiveImage
                                            media={media}
                                            altOverride={
                                                media.alt ||
                                                'Post-release film communication visual'
                                            }
                                            fallbackLabel={
                                                section.heading ??
                                                'Post-Release'
                                            }
                                            sizes="(min-width: 1024px) 600px, 100vw"
                                            className="h-full w-full"
                                        />
                                    </ParallaxMedia>
                                </ImageReveal>
                            ) : null}

                            {deliverables.length > 0 ? (
                                <div className="mt-6 border border-gold/25 bg-[#12110f] p-6">
                                    <EyebrowLabel
                                        tone="dark"
                                        className="text-gold"
                                    >
                                        Post-Release Campaign Reporting
                                    </EyebrowLabel>
                                    <p className="mt-1.5 text-xs leading-relaxed text-[#b8b2a6]">
                                        Verified outcomes are published only
                                        within approved campaign case studies:
                                    </p>
                                    <ul className="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        {deliverables.map((item, idx) => (
                                            <li
                                                key={`${section.section_key}-rep-${idx}`}
                                                className="flex items-start gap-2 text-sm text-[#e4decb]"
                                            >
                                                <Check
                                                    className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                                                    aria-hidden="true"
                                                />
                                                <span>{item.title}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ) : null}
                        </div>
                    </div>
                </ScrollReveal>
            </PublicSection>
        );
    }

    // Default / Stage 01: Pre-Release (Graphite architectural split + deliverable footer)
    return (
        <PublicSection
            id={section.section_key}
            theme="graphite"
            spacing="lg"
            borderTop
            className="scroll-mt-24"
        >
            <ScrollReveal>
                <div className="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-12">
                    <div className="lg:col-span-5">
                        {media ? (
                            <ImageReveal
                                variant="mask-up"
                                className="aspect-[4/3] rounded-md border border-white/12 bg-obsidian"
                            >
                                <ParallaxMedia
                                    percent={6}
                                    className="h-full w-full"
                                >
                                    <ResponsiveImage
                                        media={media}
                                        altOverride={
                                            media.alt ||
                                            'Pre-release film promotion strategy visual'
                                        }
                                        fallbackLabel={
                                            section.heading ?? 'Pre-Release'
                                        }
                                        sizes="(min-width: 1024px) 520px, 100vw"
                                        className="h-full w-full"
                                    />
                                </ParallaxMedia>
                            </ImageReveal>
                        ) : null}

                        {deliverables.length > 0 ? (
                            <div className="mt-6 border border-gold/28 bg-[#0c0b09]/85 p-5">
                                <EyebrowLabel tone="dark" className="text-gold">
                                    Pre-Release Deliverables
                                </EyebrowLabel>
                                <ul className="mt-3.5 space-y-2.5">
                                    {deliverables.map((item, idx) => (
                                        <li
                                            key={`${section.section_key}-deliv-${idx}`}
                                            className="flex items-start gap-2.5 text-sm text-[#d8d3c8]"
                                        >
                                            <Check
                                                className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                                                aria-hidden="true"
                                            />
                                            <span>{item.title}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ) : null}
                    </div>

                    <div className="lg:col-span-7">
                        <SectionHeading
                            eyebrow={
                                section.eyebrow ?? 'STAGE 01 — PRE-RELEASE'
                            }
                            sectionNumber={sectionNum}
                            heading={section.heading ?? 'Build Anticipation.'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase ??
                                'Start the Conversation.'
                            }
                            description={section.description}
                            theme="dark"
                            className="mb-8"
                        />

                        <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            {capabilities.map((cap, idx) => (
                                <div
                                    key={`${section.section_key}-cap-${idx}`}
                                    className={cn(
                                        'vvm-spotlight-card flex items-start gap-3.5 border border-white/12 bg-[#0c0b09]/80 p-4 transition-colors hover:border-gold/50',
                                    )}
                                >
                                    {cap.icon_key ? (
                                        <span className="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-sm border border-gold/30 bg-[#141414] text-gold">
                                            <PublicIcon
                                                name={cap.icon_key}
                                                className="h-4 w-4"
                                            />
                                        </span>
                                    ) : null}
                                    <p className="text-sm leading-snug font-medium text-ivory">
                                        {cap.title}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </ScrollReveal>
        </PublicSection>
    );
}
