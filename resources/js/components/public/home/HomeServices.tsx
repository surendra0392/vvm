import { PublicButton } from '@/components/public/buttons/public-button';
import { ServiceCard } from '@/components/public/cards/service-card';
import { PublicSection } from '@/components/public/layout/public-section';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import {
    StaggerGroup,
    StaggerItem,
} from '@/components/public/motion/stagger-group';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type {
    PublicSectionDto,
    PublicSectionTheme,
    PublicServiceSummary,
} from '@/types/public';

/**
 * Editorial asymmetric showcase of all 9 published services.
 * Service 01 spans full panoramic width (`md:col-span-2 lg:col-span-3` or featured band),
 * while services 02–09 flow in balanced 3D-tilt gallery tiles (zero empty grid cells!).
 */
export function HomeServices({
    section,
    services,
    theme = 'dark',
}: {
    section: PublicSectionDto;
    services: PublicServiceSummary[];
    theme?: PublicSectionTheme;
}) {
    void theme;
    if (services.length === 0) {
        return null;
    }

    const cta = (section.items ?? []).find((item) => item.cta)?.cta ?? null;
    const [leadService, ...restServices] = services;

    return (
        <PublicSection
            id={section.section_key}
            theme="dark"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="04"
                    heading={section.heading ?? 'Creative Solutions.'}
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

            {leadService ? (
                <ScrollReveal preset="tiltUp" className="mb-6 lg:mb-8">
                    <ServiceCard
                        service={leadService}
                        variant="featured"
                        indexNumber="01"
                    />
                </ScrollReveal>
            ) : null}

            <StaggerGroup>
                <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                    {restServices.map((service, idx) => (
                        <StaggerItem
                            key={service.slug}
                            index={idx % 4}
                            interval={0.05}
                        >
                            <ServiceCard
                                service={service}
                                variant="image-led"
                                indexNumber={String(idx + 2).padStart(2, '0')}
                                className="h-full"
                            />
                        </StaggerItem>
                    ))}
                </div>
            </StaggerGroup>
        </PublicSection>
    );
}
