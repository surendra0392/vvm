import { BrandEmblem } from '@/components/public/brand/brand-emblem';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicSection } from '@/components/public/layout/public-section';
import { BackgroundMedia } from '@/components/public/media/background-media';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import {
    EyebrowLabel,
    LeadText,
    SectionHeadingText,
} from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { PublicCta, PublicMediaDescriptor } from '@/types/public';

export type CtaSectionVariant = 'dark' | 'light' | 'champagne' | 'media';

/**
 * Monumental dark-cinema finale CTA band with warm ambient champagne studio glow,
 * subtle architectural hairline horizon, and magnetic primary CTA.
 */
export function CtaSection({
    eyebrow,
    heading,
    highlightedPhrase,
    description,
    primaryCta,
    secondaryCta,
    variant = 'champagne',
    media,
    align = 'split',
    className,
}: {
    eyebrow?: string | null;
    heading: string;
    highlightedPhrase?: string | null;
    description?: string | null;
    primaryCta: PublicCta;
    secondaryCta?: PublicCta | null;
    variant?: CtaSectionVariant;
    media?: PublicMediaDescriptor | null;
    align?: 'split' | 'center';
    className?: string;
}) {
    return (
        <PublicSection
            theme={variant === 'media' ? 'media' : 'champagne'}
            spacing="lg"
            borderTop
            borderBottom
            backgroundSlot={
                <>
                    {variant === 'media' && media ? (
                        <BackgroundMedia
                            desktopMedia={media}
                            overlay="strong"
                            texture="graphite-atmosphere"
                        />
                    ) : null}
                    {/* Soft architectural champagne studio light bloom + subtle embossed 3D emblem */}
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_95%_at_76%_50%,rgba(217,185,120,0.14),rgba(217,185,120,0.03)_42%,transparent_72%)]"
                    />
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 right-[-2%] hidden w-[26rem] -translate-y-1/2 opacity-[0.065] lg:block xl:right-[4%] xl:w-[32rem]"
                    >
                        <BrandEmblem
                            variant="gold"
                            className="vvm-crest-float w-full"
                        />
                    </div>
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/40 to-transparent"
                    />
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-gold/55 to-transparent"
                    />
                </>
            }
            className={cn('relative overflow-hidden', className)}
        >
            <div
                className={cn(
                    align === 'center'
                        ? 'mx-auto max-w-3xl text-center'
                        : 'flex flex-col items-start justify-between gap-10 lg:flex-row lg:items-center',
                )}
            >
                <div className={cn(align === 'split' && 'max-w-2xl')}>
                    {eyebrow ? (
                        <EyebrowLabel
                            tone="dark"
                            className={cn(
                                'mb-5',
                                align === 'center' && 'justify-center',
                            )}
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

                    {description ? (
                        <LeadText
                            className={cn(
                                'mt-4 text-[#d2ccbf]',
                                align === 'center' && 'mx-auto',
                            )}
                        >
                            {description}
                        </LeadText>
                    ) : null}
                </div>

                <div
                    className={cn(
                        'flex shrink-0 flex-wrap items-center gap-4',
                        align === 'center' && 'mt-8 justify-center',
                    )}
                >
                    <MagneticWrapper>
                        <PublicButton
                            href={primaryCta.href}
                            available={primaryCta.available !== false}
                            external={primaryCta.is_external}
                            variant="primary"
                            surface="dark"
                            size="lg"
                            showArrow
                        >
                            {primaryCta.label}
                        </PublicButton>
                    </MagneticWrapper>

                    {secondaryCta ? (
                        <MagneticWrapper strength={0.18}>
                            <PublicButton
                                href={secondaryCta.href}
                                available={secondaryCta.available !== false}
                                external={secondaryCta.is_external}
                                variant="outline"
                                surface="dark"
                                size="lg"
                            >
                                {secondaryCta.label}
                            </PublicButton>
                        </MagneticWrapper>
                    ) : null}
                </div>
            </div>
        </PublicSection>
    );
}
