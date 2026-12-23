import { PublicButton } from '@/components/public/buttons/public-button';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { FeatureGrid } from '@/components/public/content/feature-grid';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { EyebrowLabel } from '@/components/public/typography/typography';
import type { IndustriesIndexData } from '@/types/catalog';

export function IndustriesIndexComposition({
    data,
    headerOffset = true,
}: {
    data: IndustriesIndexData;
    headerOffset?: boolean;
}) {
    if (!data.is_published || data.sections.length === 0) {
        return (
            <>
                <PublicSection theme="dark" spacing="lg">
                    <div className="mx-auto max-w-4xl py-8">
                        <Breadcrumbs
                            items={data.breadcrumbs}
                            tone="dark"
                            className="mb-6"
                        />
                        <EyebrowLabel tone="dark" className="mb-4">
                            INDUSTRIES WE SERVE
                        </EyebrowLabel>
                        <SectionHeading
                            heading="Different Industries. One Creative Vision."
                            description="The Industries overview editorial layout is currently in draft review. Available sector pages are linked below."
                            theme="dark"
                            headingTag="h1"
                        />
                    </div>
                </PublicSection>
                {data.industries.length > 0 ? (
                    <PublicSection
                        id="industries-catalog"
                        theme="light"
                        spacing="lg"
                        borderTop
                    >
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-12">
                            {data.industries.map((industry, idx) => (
                                <div
                                    key={industry.slug}
                                    className={
                                        data.industries.length === 6
                                            ? [
                                                  'lg:col-span-7',
                                                  'lg:col-span-5',
                                                  'lg:col-span-5',
                                                  'lg:col-span-7',
                                                  'lg:col-span-7',
                                                  'lg:col-span-5',
                                              ][idx]
                                            : 'lg:col-span-4'
                                    }
                                >
                                    <IndustryCard
                                        industry={industry}
                                        variant="overlay"
                                        indexNumber={String(idx + 1).padStart(
                                            2,
                                            '0',
                                        )}
                                        className="h-full"
                                    />
                                </div>
                            ))}
                        </div>
                    </PublicSection>
                ) : null}
            </>
        );
    }

    return (
        <>
            {data.sections.map((section) => {
                const items = section.items ?? [];
                const primaryMedia =
                    section.media?.hero?.[0] ??
                    section.media?.featured?.[0] ??
                    null;

                switch (section.section_type) {
                    case 'hero':
                        return (
                            <CinematicHero
                                key={section.section_key}
                                eyebrow={section.eyebrow}
                                heading={
                                    section.heading ?? 'Industries We Serve'
                                }
                                highlightedPhrase={
                                    section.config?.highlighted_phrase
                                }
                                description={section.description}
                                desktopMedia={primaryMedia}
                                primaryCta={
                                    items.find((i) => i.cta)?.cta ??
                                    data.contextual_cta
                                }
                                breadcrumbs={data.breadcrumbs}
                                withTransparentHeaderOffset={headerOffset}
                                height="standard"
                            />
                        );

                    case 'industries_grid':
                        if (data.industries.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="light"
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Six Core Industry Perspectives'
                                    }
                                    description={section.description}
                                    theme="light"
                                    className="mb-12"
                                />
                                <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-12">
                                    {data.industries.map((industry, idx) => (
                                        <div
                                            key={industry.slug}
                                            className={
                                                data.industries.length === 6
                                                    ? [
                                                          'lg:col-span-7',
                                                          'lg:col-span-5',
                                                          'lg:col-span-5',
                                                          'lg:col-span-7',
                                                          'lg:col-span-7',
                                                          'lg:col-span-5',
                                                      ][idx]
                                                    : 'lg:col-span-4'
                                            }
                                        >
                                            <IndustryCard
                                                industry={industry}
                                                variant="overlay"
                                                indexNumber={String(
                                                    idx + 1,
                                                ).padStart(2, '0')}
                                                className="h-full"
                                            />
                                        </div>
                                    ))}
                                </div>
                            </PublicSection>
                        );

                    case 'capabilities': {
                        const approachItems = items
                            .filter((i) => Boolean(i.title))
                            .map((i, idx) => ({
                                id: `${section.section_key}-${idx}`,
                                title: i.title ?? '',
                                description: i.description,
                                icon_key: i.icon_key,
                            }));
                        if (approachItems.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="graphite"
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Sector-Focused Approach'
                                    }
                                    theme="dark"
                                    className="mb-12"
                                />
                                <FeatureGrid
                                    items={approachItems}
                                    variant="numbered"
                                    columns={3}
                                    theme="dark"
                                />
                            </PublicSection>
                        );
                    }

                    case 'services_grid':
                        if (data.services.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="dark"
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Core Services Supporting These Industries'
                                    }
                                    align="split"
                                    theme="dark"
                                    actionSlot={
                                        <PublicButton
                                            href="/services"
                                            variant="outline"
                                            surface="dark"
                                            showArrow
                                        >
                                            View All Services
                                        </PublicButton>
                                    }
                                    className="mb-12"
                                />
                                <PublicGrid variant="three-col">
                                    {data.services.map((service) => (
                                        <ServiceCard
                                            key={service.slug}
                                            service={service}
                                            variant="compact"
                                            theme="dark"
                                            className="h-full"
                                        />
                                    ))}
                                </PublicGrid>
                            </PublicSection>
                        );

                    case 'portfolio_showcase':
                        if (data.portfolio.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="dark"
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={section.heading ?? 'Selected Work'}
                                    theme="dark"
                                    className="mb-10"
                                />
                                <PublicGrid variant="two-col">
                                    {data.portfolio.map((project) => (
                                        <PortfolioCard
                                            key={project.slug}
                                            project={project}
                                        />
                                    ))}
                                </PublicGrid>
                            </PublicSection>
                        );

                    case 'faqs':
                        if (data.faqs.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="light"
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Industry Engagement Questions'
                                    }
                                    theme="light"
                                    className="mb-10"
                                />
                                <FaqAccordion items={data.faqs} theme="dark" />
                            </PublicSection>
                        );

                    case 'cta':
                        return (
                            <CtaSection
                                key={section.section_key}
                                eyebrow={section.eyebrow}
                                heading={
                                    section.heading ??
                                    'Have a Sector-Specific Brief?'
                                }
                                highlightedPhrase={
                                    section.config?.highlighted_phrase
                                }
                                description={section.description}
                                primaryCta={
                                    items[0]?.cta ?? data.contextual_cta
                                }
                                variant="champagne"
                                media={primaryMedia}
                            />
                        );

                    default:
                        return (
                            <CmsSectionRenderer
                                key={section.section_key}
                                section={section}
                                context={{
                                    industries: data.industries,
                                    services: data.services,
                                    portfolio: data.portfolio,
                                    faqs: data.faqs,
                                }}
                            />
                        );
                }
            })}
        </>
    );
}
