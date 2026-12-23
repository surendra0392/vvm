import { BrandEmblem } from '@/components/public/brand/brand-emblem';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { CinematicHeading } from '@/components/public/motion/cinematic-heading';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { ParallaxMedia } from '@/components/public/motion/parallax-media';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import {
    EyebrowLabel,
    LeadText,
    SectionHeadingText,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { PublicSectionDto, PublicSectionTheme } from '@/types/public';

export function HomeIntroduction({
    section,
    theme = 'dark',
}: {
    section: PublicSectionDto;
    theme?: PublicSectionTheme;
}) {
    void theme;
    const media =
        section.media?.featured?.[0] ??
        section.media?.hero?.[0] ??
        section.media?.card?.[0] ??
        section.media?.gallery?.[0] ??
        null;
    const cta = (section.items ?? []).find((item) => item.cta)?.cta ?? null;

    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
            texture="grid"
        >
            <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-16">
                <ScrollReveal className="relative lg:col-span-6">
                    <span
                        aria-hidden="true"
                        className="vvm-text-stroke-subtle pointer-events-none absolute -top-14 -left-3 font-display text-[clamp(3.8rem,6.5vw,5.75rem)] leading-none font-black select-none"
                    >
                        02
                    </span>

                    {section.eyebrow ? (
                        <EyebrowLabel
                            index="02"
                            tone="dark"
                            className="relative z-10 mb-5"
                        >
                            {section.eyebrow}
                        </EyebrowLabel>
                    ) : null}

                    <CinematicHeading>
                        <SectionHeadingText className="relative z-10 text-ivory">
                            <span>{section.heading}</span>
                            {section.config?.highlighted_phrase ? (
                                <>
                                    {' '}
                                    <span className="vvm-text-gold-foil italic">
                                        {section.config.highlighted_phrase}
                                    </span>
                                </>
                            ) : null}
                        </SectionHeadingText>
                    </CinematicHeading>

                    {section.body_nodes && section.body_nodes.length > 0 ? (
                        <RichTextRenderer
                            nodes={section.body_nodes}
                            theme="dark"
                            className="mt-6"
                        />
                    ) : section.description ? (
                        <LeadText className="mt-6 max-w-[58ch] text-[#cbc5b9]">
                            {section.description}
                        </LeadText>
                    ) : null}

                    {cta ? (
                        <div className="mt-9">
                            <MagneticWrapper>
                                <PublicButton
                                    href={cta.href}
                                    available={cta.available !== false}
                                    external={cta.is_external}
                                    variant="primary"
                                    size="lg"
                                    showArrow
                                >
                                    {cta.label}
                                </PublicButton>
                            </MagneticWrapper>
                        </div>
                    ) : null}
                </ScrollReveal>

                <ScrollReveal
                    preset="tiltUp"
                    delay={0.1}
                    className="lg:col-span-6"
                >
                    {media ? (
                        <Tilt3DCard
                            maxTilt={5}
                            showReticle
                            cursorLabel="VIEW"
                            className="border border-gold/25 bg-[#0e0d0b] p-2 shadow-[0_24px_70px_rgba(0,0,0,0.55)]"
                        >
                            <ImageReveal variant="mask-up" delay={0.08}>
                                <ParallaxMedia percent={6}>
                                    <ResponsiveImage
                                        media={media}
                                        altOverride={
                                            section.heading ??
                                            'Visual Vibe Media'
                                        }
                                        fallbackLabel="Visual Vibe Media"
                                        fallbackTone="dark"
                                        aspectClassName="aspect-[16/10]"
                                        sizes="(min-width: 1024px) 580px, 100vw"
                                    />
                                </ParallaxMedia>
                            </ImageReveal>
                        </Tilt3DCard>
                    ) : (
                        /* Sculptural 3D perspective brand atelier monolith */
                        <Tilt3DCard
                            maxTilt={6}
                            showReticle
                            className="vvm-3d-stage border border-gold/30 bg-[#0b0a08] p-8 text-ivory shadow-[0_32px_90px_rgba(0,0,0,0.65)] sm:p-11 lg:p-13"
                        >
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-gold/14 blur-3xl"
                            />
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute -bottom-20 -left-20 h-56 w-56 rounded-full bg-champagne/8 blur-3xl"
                            />
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute -right-14 -bottom-10 w-80 opacity-[0.055] sm:w-96"
                            >
                                <BrandEmblem
                                    variant="gold"
                                    className="vvm-crest-float w-full"
                                />
                            </div>
                            <div className="vvm-3d-preserve relative z-10 flex flex-col justify-between gap-10">
                                <div className="flex items-center justify-between border-b border-gold/20 pb-5">
                                    <span className="font-display text-[11px] font-semibold tracking-[0.26em] text-gold uppercase">
                                        VISUAL VIBE MEDIA
                                    </span>
                                    <BrandEmblem
                                        variant="gold"
                                        interactive3d
                                        className="h-6 w-auto"
                                    />
                                </div>

                                <p className="font-display text-3xl leading-[1.18] font-bold tracking-tight text-ivory sm:text-4xl">
                                    We Create.{' '}
                                    <span className="vvm-text-gold-foil italic">
                                        We Connect.
                                    </span>{' '}
                                    We Make Brands Visible.
                                </p>

                                <dl className="grid grid-cols-1 gap-6 border-t border-white/10 pt-7 sm:grid-cols-3">
                                    <div className="space-y-1.5">
                                        <dt className="font-display text-[11px] font-semibold tracking-[0.2em] text-gold uppercase">
                                            01 Strategy
                                        </dt>
                                        <dd className="text-xs leading-relaxed text-[#c6c0b4]">
                                            Audience positioning &amp; digital
                                            visibility
                                        </dd>
                                    </div>
                                    <div className="space-y-1.5">
                                        <dt className="font-display text-[11px] font-semibold tracking-[0.2em] text-gold uppercase">
                                            02 Craft
                                        </dt>
                                        <dd className="text-xs leading-relaxed text-[#c6c0b4]">
                                            Design, video &amp; studio
                                            production
                                        </dd>
                                    </div>
                                    <div className="space-y-1.5">
                                        <dt className="font-display text-[11px] font-semibold tracking-[0.2em] text-gold uppercase">
                                            03 Cinema
                                        </dt>
                                        <dd className="text-xs leading-relaxed text-[#c6c0b4]">
                                            Film publicity &amp; release
                                            campaigns
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </Tilt3DCard>
                    )}
                </ScrollReveal>
            </div>
        </PublicSection>
    );
}
