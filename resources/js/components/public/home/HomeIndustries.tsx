import { PublicButton } from '@/components/public/buttons/public-button';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { PublicSection } from '@/components/public/layout/public-section';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import {
    StaggerGroup,
    StaggerItem,
} from '@/components/public/motion/stagger-group';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { cn } from '@/lib/utils';
import type {
    PublicIndustrySummary,
    PublicSectionDto,
    PublicSectionTheme,
} from '@/types/public';

/**
 * Editorial Asymmetric 12-Column Gallery Mosaic for the 6 core industries
 * (alternating 7/5, 5/7, 7/5 spans — zero blank cells, sharp magazine rhythm!).
 */
const SPAN_PATTERN = [
    'lg:col-span-7',
    'lg:col-span-5',
    'lg:col-span-5',
    'lg:col-span-7',
    'lg:col-span-7',
    'lg:col-span-5',
];

export function HomeIndustries({
    section,
    industries,
    theme = 'light',
}: {
    section: PublicSectionDto;
    industries: PublicIndustrySummary[];
    theme?: PublicSectionTheme;
}) {
    void theme;
    if (industries.length === 0) {
        return null;
    }

    const cta = (section.items ?? []).find((item) => item.cta)?.cta ?? null;

    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="07"
                    heading={section.heading ?? 'Tailored Solutions Across'}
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
                                    variant="outline"
                                    surface="dark"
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

            <StaggerGroup>
                <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-12">
                    {industries.map((industry, idx) => (
                        <StaggerItem
                            key={industry.slug}
                            index={idx % 2}
                            interval={0.07}
                            className={cn(
                                'h-full',
                                industries.length === 6
                                    ? (SPAN_PATTERN[idx] ?? 'lg:col-span-4')
                                    : 'lg:col-span-4',
                            )}
                        >
                            <IndustryCard
                                industry={industry}
                                variant="overlay"
                                indexNumber={String(idx + 1).padStart(2, '0')}
                                className="h-full"
                            />
                        </StaggerItem>
                    ))}
                </div>
            </StaggerGroup>
        </PublicSection>
    );
}
