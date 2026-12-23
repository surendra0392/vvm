import { PublicButton } from '@/components/public/buttons/public-button';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import {
    StaggerGroup,
    StaggerItem,
} from '@/components/public/motion/stagger-group';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type {
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicSectionTheme,
} from '@/types/public';

/**
 * Selected Work section.
 * Strictly omits itself when zero genuine, non-demo, published public projects exist.
 */
export function HomeSelectedWork({
    section,
    projects,
    theme = 'dark',
}: {
    section: PublicSectionDto;
    projects: PublicPortfolioSummary[];
    theme?: PublicSectionTheme;
}) {
    if (projects.length === 0) {
        return null;
    }

    const isLight = theme === 'light' || theme === 'champagne';
    const headingTheme = isLight ? 'light' : 'dark';
    const cta = (section.items ?? []).find((item) => item.cta)?.cta ?? null;

    return (
        <PublicSection
            id={section.section_key}
            theme={theme}
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="05"
                    heading={section.heading ?? 'Creativity'}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    align="split"
                    theme={headingTheme}
                    actionSlot={
                        cta ? (
                            <PublicButton
                                href={cta.href}
                                available={cta.available !== false}
                                external={cta.is_external}
                                variant="outline"
                                surface={headingTheme}
                                showArrow
                            >
                                {cta.label}
                            </PublicButton>
                        ) : undefined
                    }
                    className="mb-12"
                />
            </ScrollReveal>

            <StaggerGroup>
                <PublicGrid variant="portfolio-two">
                    {projects.map((project, idx) => (
                        <StaggerItem
                            key={project.slug}
                            index={idx % 2}
                            interval={0.06}
                        >
                            <PortfolioCard
                                project={project}
                                className="h-full"
                            />
                        </StaggerItem>
                    ))}
                </PublicGrid>
            </StaggerGroup>
        </PublicSection>
    );
}
