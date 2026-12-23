import { PublicButton } from '@/components/public/buttons/public-button';
import { FilmCampaignCard } from '@/components/public/cards/film-campaign-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { BackgroundMedia } from '@/components/public/media/background-media';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { StaggerItem } from '@/components/public/motion/stagger-group';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { PublicIcon } from '@/lib/public/icons';
import type {
    PublicFilmCampaignPresentation,
    PublicSectionDto,
    PublicSectionTheme,
} from '@/types/public';

export function HomeFilmPromotions({
    section,
    filmCampaigns = [],
    theme = 'media',
}: {
    section: PublicSectionDto;
    filmCampaigns?: PublicFilmCampaignPresentation[];
    theme?: PublicSectionTheme;
}) {
    void theme;
    const items = section.items ?? [];
    const stages = items.filter((item) => item.item_type === 'step');
    const cta = items.find((item) => item.cta)?.cta ?? null;
    const spotlightMedia =
        section.media?.hero?.[0] ?? section.media?.featured?.[0] ?? null;

    if (stages.length === 0 && filmCampaigns.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="media"
            spacing="lg"
            borderTop
            borderBottom
            backgroundSlot={
                <BackgroundMedia
                    desktopMedia={spotlightMedia}
                    overlay="editorial-left"
                    loadingOverride="eager"
                    texture="graphite-atmosphere"
                />
            }
        >
            <ScrollReveal preset="tiltUp">
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="06"
                    heading={section.heading ?? 'Strategic Publicity'}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    align="split"
                    theme="dark"
                    actionSlot={
                        cta ? (
                            <MagneticWrapper>
                                <PublicButton
                                    href={cta.href}
                                    available={cta.available !== false}
                                    external={cta.is_external}
                                    variant="primary"
                                    surface="dark"
                                    size="lg"
                                    showArrow
                                >
                                    {cta.label}
                                </PublicButton>
                            </MagneticWrapper>
                        ) : undefined
                    }
                    className="mb-14"
                />
            </ScrollReveal>

            {stages.length > 0 ? (
                <div className="relative grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
                    {stages.map((stage, idx) => (
                        <StaggerItem
                            key={`${section.section_key}-stage-${idx}`}
                            index={idx}
                            interval={0.07}
                            as="article"
                            className="h-full"
                        >
                            <Tilt3DCard
                                maxTilt={5}
                                showReticle
                                className="flex h-full flex-col justify-between border border-gold/28 bg-[#0b0a08]/88 p-7 backdrop-blur-md transition-colors duration-300 hover:border-gold/70 sm:p-8"
                            >
                                <div className="relative z-10">
                                    <div className="flex items-center justify-between gap-3 border-b border-gold/18 pb-5">
                                        <span className="font-display text-xs font-semibold tracking-[0.24em] text-gold uppercase tabular-nums">
                                            Stage{' '}
                                            {stage.subtitle ??
                                                String(idx + 1).padStart(
                                                    2,
                                                    '0',
                                                )}
                                        </span>
                                        {stage.icon_key ? (
                                            <span className="inline-flex h-10 w-10 items-center justify-center border border-gold/35 bg-[#141310] text-gold transition-colors duration-300 group-hover:bg-gold group-hover:text-obsidian">
                                                <PublicIcon
                                                    name={stage.icon_key}
                                                    className="h-4.5 w-4.5"
                                                />
                                            </span>
                                        ) : null}
                                    </div>

                                    <h3 className="mt-6 font-display text-xl leading-snug font-bold tracking-tight text-ivory transition-colors group-hover:text-gold sm:text-[1.35rem]">
                                        {stage.title}
                                    </h3>

                                    {stage.description ? (
                                        <p className="mt-3 text-sm leading-relaxed text-[#d4cec2]">
                                            {stage.description}
                                        </p>
                                    ) : null}
                                </div>
                            </Tilt3DCard>
                        </StaggerItem>
                    ))}
                </div>
            ) : null}

            {filmCampaigns.length > 0 ? (
                <div className="mt-14 border-t border-white/12 pt-12">
                    <p className="mb-7 font-display text-xs font-semibold tracking-[0.24em] text-gold uppercase">
                        Featured Film Campaigns
                    </p>
                    <PublicGrid variant="three-col">
                        {filmCampaigns.slice(0, 3).map((campaign) => (
                            <FilmCampaignCard
                                key={campaign.slug}
                                campaign={campaign}
                            />
                        ))}
                    </PublicGrid>
                </div>
            ) : null}
        </PublicSection>
    );
}
