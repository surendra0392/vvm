import { ChevronDown } from 'lucide-react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicContainer } from '@/components/public/layout/container';
import {
    BackgroundMedia,
    type BackgroundOverlayPreset,
} from '@/components/public/media/background-media';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { MaskTextReveal } from '@/components/public/motion/mask-text-reveal';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import {
    EyebrowLabel,
    HeroHeading,
    LeadText,
} from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type {
    PublicBreadcrumbItem,
    PublicCta,
    PublicMediaDescriptor,
} from '@/types/public';

export type CinematicHeroHeight = 'full' | 'standard' | 'compact' | 'media';

export type CinematicHeroProps = {
    eyebrow?: string | null;
    heading: string;
    highlightedPhrase?: string | null;
    description?: string | null;
    primaryCta?: PublicCta | null;
    secondaryCta?: PublicCta | null;
    desktopMedia?: PublicMediaDescriptor | null;
    mobileMedia?: PublicMediaDescriptor | null;
    overlay?: BackgroundOverlayPreset;
    height?: CinematicHeroHeight;
    align?: 'left' | 'center';
    breadcrumbs?: PublicBreadcrumbItem[];
    showScrollCue?: boolean;
    scrollTargetId?: string;
    headingTag?: 'h1' | 'h2';
    priorityMedia?: boolean;
    withTransparentHeaderOffset?: boolean;
    className?: string;
};

const HEIGHT_CLASSES: Record<CinematicHeroHeight, string> = {
    full: 'min-h-[min(92dvh,56rem)] py-20 lg:py-24',
    standard: 'min-h-[min(70svh,42rem)] py-18 lg:py-24',
    compact: 'min-h-[min(56svh,34rem)] py-16 lg:py-20',
    media: 'min-h-[min(80svh,48rem)] py-20 lg:py-28',
};

export function CinematicHero({
    eyebrow,
    heading,
    highlightedPhrase,
    description,
    primaryCta,
    secondaryCta,
    desktopMedia,
    mobileMedia,
    overlay = 'editorial-left',
    height = 'standard',
    align = 'left',
    breadcrumbs,
    showScrollCue = false,
    scrollTargetId,
    headingTag = 'h1',
    priorityMedia = true,
    withTransparentHeaderOffset = false,
    className,
}: CinematicHeroProps) {
    return (
        <section
            className={cn(
                'relative flex w-full items-center overflow-hidden bg-[#080808] text-ivory',
                HEIGHT_CLASSES[height],
                withTransparentHeaderOffset && 'pt-28 lg:pt-34',
                className,
            )}
        >
            <div className="vvm-ken-burns absolute inset-0">
                <BackgroundMedia
                    desktopMedia={desktopMedia}
                    mobileMedia={mobileMedia}
                    overlay={overlay}
                    priority={priorityMedia}
                    texture="obsidian-matte"
                />
            </div>

            {/* Ambient radial gold studio beam */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-[radial-gradient(58%_60%_at_80%_40%,rgba(217,185,120,0.14),transparent_68%),linear-gradient(180deg,rgba(8,8,8,0.5)_0%,transparent_25%,rgba(8,8,8,0.92)_100%)]"
            />

            {/* Crisp gold horizon hairline */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-gold/55 via-champagne/25 to-transparent"
            />

            <PublicContainer variant="wide" className="relative z-10">
                <div
                    className={cn(
                        'max-w-3xl',
                        align === 'center' && 'mx-auto text-center',
                    )}
                >
                    {breadcrumbs && breadcrumbs.length > 0 ? (
                        <Breadcrumbs
                            items={breadcrumbs}
                            tone="dark"
                            className="mb-6"
                        />
                    ) : null}

                    {eyebrow ? (
                        <EyebrowLabel tone="dark" className="mb-5">
                            {eyebrow}
                        </EyebrowLabel>
                    ) : null}

                    <MaskTextReveal aboveFold>
                        <HeroHeading
                            as={headingTag}
                            className="text-ivory drop-shadow-[0_4px_24px_rgba(0,0,0,0.6)]"
                        >
                            <span>{heading}</span>
                            {highlightedPhrase ? (
                                <>
                                    {' '}
                                    <span className="vvm-text-gold-foil italic">
                                        {highlightedPhrase}
                                    </span>
                                </>
                            ) : null}
                        </HeroHeading>
                    </MaskTextReveal>

                    {description ? (
                        <LeadText
                            className={cn(
                                'mt-5 text-[#dbd5c9]',
                                align === 'center' && 'mx-auto',
                            )}
                        >
                            {description}
                        </LeadText>
                    ) : null}

                    {primaryCta || secondaryCta ? (
                        <div
                            className={cn(
                                'mt-8 flex flex-wrap items-center gap-4',
                                align === 'center' && 'justify-center',
                            )}
                        >
                            {primaryCta ? (
                                <MagneticWrapper>
                                    <PublicButton
                                        href={primaryCta.href}
                                        available={
                                            primaryCta.available !== false
                                        }
                                        external={primaryCta.is_external}
                                        variant="primary"
                                        size="lg"
                                        showArrow
                                    >
                                        {primaryCta.label}
                                    </PublicButton>
                                </MagneticWrapper>
                            ) : null}
                            {secondaryCta ? (
                                <MagneticWrapper strength={0.18}>
                                    <PublicButton
                                        href={secondaryCta.href}
                                        available={
                                            secondaryCta.available !== false
                                        }
                                        external={secondaryCta.is_external}
                                        variant="outline"
                                        size="lg"
                                    >
                                        {secondaryCta.label}
                                    </PublicButton>
                                </MagneticWrapper>
                            ) : null}
                        </div>
                    ) : null}
                </div>
            </PublicContainer>

            {showScrollCue ? (
                <div className="absolute right-6 bottom-6 z-10 hidden sm:block lg:right-12">
                    <a
                        href={
                            scrollTargetId
                                ? `#${scrollTargetId}`
                                : '#main-content'
                        }
                        aria-label="Scroll to content"
                        className="inline-flex items-center gap-2 font-display text-[11px] font-medium tracking-[0.22em] text-[#b5afa3] uppercase transition-colors hover:text-gold"
                    >
                        <span>Scroll</span>
                        <ChevronDown className="h-4 w-4" aria-hidden="true" />
                    </a>
                </div>
            ) : null}
        </section>
    );
}
