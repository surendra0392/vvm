import { PublicButton } from '@/components/public/buttons/public-button';
import { ServiceCard } from '@/components/public/cards/service-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { EyebrowLabel } from '@/components/public/typography/typography';
import type {
    PublicIndustrySummary,
    PublicSectionDto,
    PublicServiceSummary,
} from '@/types/public';

export function FilmMarketingServices({
    section,
    services,
    filmIndustry,
}: {
    section: PublicSectionDto;
    services: PublicServiceSummary[];
    filmIndustry: PublicIndustrySummary | null;
}) {
    if (services.length === 0 && filmIndustry === null) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow ?? 'INTEGRATED FILM MARKETING'}
                    sectionNumber="09"
                    heading={section.heading ?? 'Strategy. Creativity. Media.'}
                    highlightedPhrase={
                        section.config?.highlighted_phrase ??
                        'Working Together.'
                    }
                    description={section.description}
                    align="split"
                    theme="light"
                    actionSlot={
                        filmIndustry ? (
                            <PublicButton
                                href={filmIndustry.href}
                                available={filmIndustry.available !== false}
                                variant="secondary"
                                surface="light"
                                size="md"
                                showArrow
                            >
                                Film & Entertainment Sector
                            </PublicButton>
                        ) : undefined
                    }
                    className="mb-12"
                />
            </ScrollReveal>

            {services.length > 0 ? (
                <PublicGrid variant="four-col">
                    {services.map((service) => (
                        <ServiceCard
                            key={service.slug}
                            service={service}
                            variant="compact"
                        />
                    ))}
                </PublicGrid>
            ) : null}

            {filmIndustry ? (
                <div className="vvm-spotlight-card mt-10 flex flex-col items-start justify-between gap-4 border border-gold/25 bg-[#0c0b09] p-6 text-ivory sm:flex-row sm:items-center sm:p-8">
                    <div className="max-w-2xl">
                        <EyebrowLabel tone="dark">
                            Entertainment Industry Perspective
                        </EyebrowLabel>
                        <p className="mt-2 font-display text-lg font-semibold text-ivory">
                            {filmIndustry.name}
                        </p>
                        {filmIndustry.short_description ? (
                            <p className="mt-1 text-sm leading-relaxed text-[#d8d3c8]">
                                {filmIndustry.short_description}
                            </p>
                        ) : null}
                    </div>
                    <PublicButton
                        href={filmIndustry.href}
                        available={filmIndustry.available !== false}
                        variant="outline"
                        surface="dark"
                        size="md"
                        showArrow
                        className="shrink-0 text-gold"
                    >
                        Explore Industry Page
                    </PublicButton>
                </div>
            ) : null}
        </PublicSection>
    );
}
