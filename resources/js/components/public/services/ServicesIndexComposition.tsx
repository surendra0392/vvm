import { useMemo, useState } from 'react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { EditorialTextImage } from '@/components/public/content/editorial-text-image';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { EyebrowLabel } from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { ServicesIndexData } from '@/types/catalog';
import type { PublicServiceSummary } from '@/types/public';

const VERTICAL_FILTERS: Array<{
    key: string;
    label: string;
    slugs: string[];
}> = [
    { key: 'all', label: 'All Services', slugs: [] },
    {
        key: 'digital',
        label: 'Digital Marketing',
        slugs: [
            'digital-marketing',
            'influencer-marketing',
            'performance-marketing',
        ],
    },
    {
        key: 'creative',
        label: 'Creative Media',
        slugs: [
            'video-production-content-creation',
            'creative-designing-branding',
            'podcast-media-production',
        ],
    },
    {
        key: 'pr-film',
        label: 'PR & Entertainment',
        slugs: [
            'film-entertainment-promotions',
            'public-relations-promotions',
            'n-house-pr-public-relations',
        ],
    },
];

function ServicesGridSection({
    services,
    eyebrow,
    heading,
    description,
    sectionKey,
}: {
    services: PublicServiceSummary[];
    eyebrow?: string | null;
    heading: string;
    description?: string | null;
    sectionKey: string;
}) {
    const [activeFilter, setActiveFilter] = useState<string>('all');

    const visibleServices = useMemo(() => {
        if (activeFilter === 'all') {
            return services;
        }
        const match = VERTICAL_FILTERS.find((f) => f.key === activeFilter);
        if (!match) {
            return services;
        }
        return services.filter((svc) => match.slugs.includes(svc.slug));
    }, [services, activeFilter]);

    return (
        <PublicSection id={sectionKey} theme="light" spacing="lg" borderTop>
            <SectionHeading
                eyebrow={eyebrow}
                heading={heading}
                description={description}
                theme="light"
                className="mb-8"
            />

            <div
                role="group"
                aria-label="Filter services by discipline"
                className="mb-10 flex flex-wrap items-center gap-2"
            >
                {VERTICAL_FILTERS.map((filter) => {
                    const selected = activeFilter === filter.key;
                    const label =
                        filter.key === 'all'
                            ? `${filter.label} (${services.length})`
                            : filter.label;
                    return (
                        <button
                            key={filter.key}
                            type="button"
                            aria-pressed={selected}
                            onClick={() => setActiveFilter(filter.key)}
                            className={cn(
                                'min-h-10 rounded-[2px] border px-4 font-display text-[11px] font-semibold tracking-[0.14em] uppercase transition-all duration-200',
                                selected
                                    ? 'border-gold bg-gold text-obsidian shadow-[0_0_20px_rgba(217,185,120,0.28)]'
                                    : 'border-white/16 bg-[#0d0c0a] text-[#d4cec2] hover:border-gold/60 hover:text-gold',
                            )}
                        >
                            {label}
                        </button>
                    );
                })}
            </div>

            <PublicGrid variant="three-col">
                {visibleServices.map((service, idx) => (
                    <ServiceCard
                        key={service.slug}
                        service={service}
                        variant="image-led"
                        theme="dark"
                        indexNumber={String(idx + 1).padStart(2, '0')}
                        className="h-full"
                    />
                ))}
            </PublicGrid>
        </PublicSection>
    );
}

export function ServicesIndexComposition({
    data,
    headerOffset = true,
}: {
    data: ServicesIndexData;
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
                            OUR SERVICES
                        </EyebrowLabel>
                        <SectionHeading
                            heading="Creative Solutions. Built Around Your Brand."
                            description="The Services overview editorial layout is currently in draft review. Available published capabilities are listed below."
                            theme="dark"
                            headingTag="h1"
                        />
                    </div>
                </PublicSection>
                {data.services.length > 0 ? (
                    <ServicesGridSection
                        sectionKey="services-catalog"
                        eyebrow="AVAILABLE CAPABILITIES"
                        heading="Nine Integrated Services"
                        services={data.services}
                    />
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
                                heading={section.heading ?? 'Our Services'}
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

                    case 'introduction':
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme="light"
                                spacing="md"
                                borderTop
                            >
                                {primaryMedia ? (
                                    <EditorialTextImage
                                        eyebrow={section.eyebrow}
                                        heading={section.heading ?? ''}
                                        bodyNodes={section.body_nodes}
                                        plainBody={section.description}
                                        media={primaryMedia}
                                        theme="dark"
                                    />
                                ) : (
                                    <SectionHeading
                                        eyebrow={section.eyebrow}
                                        heading={section.heading ?? ''}
                                        description={section.description}
                                        theme="dark"
                                    />
                                )}
                            </PublicSection>
                        );

                    case 'services_grid':
                        return (
                            <ServicesGridSection
                                key={section.section_key}
                                sectionKey={section.section_key}
                                eyebrow={section.eyebrow}
                                heading={
                                    section.heading ??
                                    'Explore Our Nine Core Services'
                                }
                                description={section.description}
                                services={data.services}
                            />
                        );

                    case 'working_process': {
                        const steps = items
                            .filter((i) => Boolean(i.title))
                            .map((i, idx) => ({
                                step:
                                    i.subtitle ??
                                    String(idx + 1).padStart(2, '0'),
                                title: i.title ?? '',
                                description: i.description ?? '',
                                icon_key: i.icon_key,
                            }));
                        if (steps.length === 0) return null;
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
                                    heading={section.heading ?? 'How We Work'}
                                    description={section.description}
                                    theme="dark"
                                    className="mb-12"
                                />
                                <ProcessSteps steps={steps} theme="dark" />
                            </PublicSection>
                        );
                    }

                    case 'industries_grid':
                        if (data.industries.length === 0) return null;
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
                                        'Industries We Support'
                                    }
                                    description={section.description}
                                    align="split"
                                    theme="dark"
                                    actionSlot={
                                        <PublicButton
                                            href="/industries"
                                            variant="outline"
                                            surface="dark"
                                            showArrow
                                        >
                                            View All Industries
                                        </PublicButton>
                                    }
                                    className="mb-12"
                                />
                                <PublicGrid variant="three-col">
                                    {data.industries.map((industry) => (
                                        <IndustryCard
                                            key={industry.slug}
                                            industry={industry}
                                            variant="overlay"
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
                                        'Frequently Asked Questions'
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
                                    'Not Sure Which Mix Fits Best?'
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
                                    services: data.services,
                                    industries: data.industries,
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
