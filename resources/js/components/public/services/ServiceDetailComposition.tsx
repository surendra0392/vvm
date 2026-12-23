import { IndustryCard } from '@/components/public/cards/industry-card';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { FeatureGrid } from '@/components/public/content/feature-grid';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { LeadText } from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { ServiceDetailData } from '@/types/catalog';

/**
 * Reusable Service Detail composition with controlled layout diversity by `template_key`
 * so strategy, production, design/branding, and PR services present distinct visual rhythms.
 */
export function ServiceDetailComposition({
    detail,
    headerOffset = true,
}: {
    detail: ServiceDetailData;
    headerOffset?: boolean;
}) {
    const { service } = detail;
    const heroMedia =
        service.media?.hero?.[0] ??
        service.media?.featured?.[0] ??
        service.media?.card?.[0] ??
        null;
    const template = service.template_key ?? 'editorial-strategy';

    const capabilitiesVariant =
        template === 'brand-atelier'
            ? 'bordered'
            : template === 'creator-studio'
              ? 'numbered'
              : template === 'communications-desk'
                ? 'dividers'
                : 'numbered';

    const deliverablesTheme = template === 'brand-atelier' ? 'dark' : 'light';

    let hasCtaSection = false;

    return (
        <>
            <CinematicHero
                eyebrow={service.eyebrow ?? 'SERVICE CAPABILITY'}
                heading={service.hero_heading || service.name}
                description={
                    service.hero_description ?? service.short_description
                }
                desktopMedia={heroMedia}
                mobileMedia={service.media?.mobile?.[0] ?? null}
                primaryCta={
                    detail.contextual_cta &&
                    detail.contextual_cta.label.length > 32
                        ? {
                              ...detail.contextual_cta,
                              label: 'Discuss Requirements',
                          }
                        : detail.contextual_cta
                }
                secondaryCta={{
                    label: 'All Services',
                    href: '/services',
                    available: true,
                }}
                breadcrumbs={detail.breadcrumbs}
                withTransparentHeaderOffset={headerOffset}
                height="standard"
            />

            {detail.sections.length === 0 ? (
                <PublicSection theme="light" spacing="lg" borderTop>
                    <div className="max-w-3xl">
                        <SectionHeading
                            eyebrow="SERVICE OVERVIEW"
                            heading={service.name}
                            description={service.short_description}
                            theme="light"
                            className="mb-6"
                        />
                        {service.introduction ? (
                            <LeadText className="mb-5 text-[#e4decb]">
                                {service.introduction}
                            </LeadText>
                        ) : null}
                        <RichTextRenderer
                            nodes={service.description_nodes}
                            theme="dark"
                        />
                    </div>
                </PublicSection>
            ) : (
                detail.sections.map((section) => {
                    const items = section.items ?? [];

                    switch (section.section_type) {
                        case 'overview':
                            return (
                                <PublicSection
                                    key={section.section_key}
                                    id={section.section_key}
                                    theme="light"
                                    spacing="lg"
                                    borderTop
                                >
                                    <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
                                        <div className="lg:col-span-5">
                                            <SectionHeading
                                                eyebrow={
                                                    section.eyebrow ??
                                                    'OVERVIEW'
                                                }
                                                heading={
                                                    section.heading ??
                                                    service.name
                                                }
                                                theme="light"
                                            />
                                        </div>
                                        <div className="space-y-5 lg:col-span-7">
                                            {section.description ? (
                                                <LeadText className="text-[#e4decb]">
                                                    {section.description}
                                                </LeadText>
                                            ) : service.introduction ? (
                                                <LeadText className="text-[#e4decb]">
                                                    {service.introduction}
                                                </LeadText>
                                            ) : null}
                                            <RichTextRenderer
                                                nodes={
                                                    section.body_nodes &&
                                                    section.body_nodes.length >
                                                        0
                                                        ? section.body_nodes
                                                        : service.description_nodes
                                                }
                                                theme="dark"
                                            />
                                        </div>
                                    </div>
                                </PublicSection>
                            );

                        case 'capabilities':
                        case 'benefits': {
                            const features = items
                                .filter((i) => Boolean(i.title))
                                .map((i, idx) => ({
                                    id: `${section.section_key}-${idx}`,
                                    title: i.title ?? '',
                                    description: i.description,
                                    icon_key: i.icon_key,
                                }));
                            if (features.length === 0) return null;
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
                                            'Core Capabilities'
                                        }
                                        description={section.description}
                                        theme="dark"
                                        className="mb-12"
                                    />
                                    <FeatureGrid
                                        items={features}
                                        variant={capabilitiesVariant}
                                        columns={features.length <= 4 ? 2 : 3}
                                        theme="dark"
                                    />
                                </PublicSection>
                            );
                        }

                        case 'deliverables':
                        case 'offerings': {
                            const deliverables = items
                                .filter((i) => Boolean(i.title))
                                .map((i, idx) => ({
                                    id: `${section.section_key}-${idx}`,
                                    title: i.title ?? '',
                                    description: i.description,
                                    icon_key: i.icon_key,
                                }));
                            if (deliverables.length === 0) return null;
                            return (
                                <PublicSection
                                    key={section.section_key}
                                    id={section.section_key}
                                    theme={deliverablesTheme}
                                    spacing="lg"
                                    borderTop
                                >
                                    <SectionHeading
                                        eyebrow={section.eyebrow}
                                        heading={
                                            section.heading ??
                                            'Key Deliverables'
                                        }
                                        description={section.description}
                                        theme={deliverablesTheme}
                                        className="mb-12"
                                    />
                                    <FeatureGrid
                                        items={deliverables}
                                        variant="bordered"
                                        columns={
                                            deliverables.length <= 2 ? 2 : 4
                                        }
                                        theme={deliverablesTheme}
                                    />
                                </PublicSection>
                            );
                        }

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
                                        heading={
                                            section.heading ?? 'How We Work'
                                        }
                                        description={section.description}
                                        theme="dark"
                                        className="mb-12"
                                    />
                                    <ProcessSteps steps={steps} theme="dark" />
                                </PublicSection>
                            );
                        }

                        case 'cta':
                            hasCtaSection = true;
                            return (
                                <CtaSection
                                    key={section.section_key}
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Start a Conversation'
                                    }
                                    highlightedPhrase={
                                        section.config?.highlighted_phrase
                                    }
                                    description={section.description}
                                    primaryCta={
                                        items[0]?.cta ?? detail.contextual_cta
                                    }
                                    variant="champagne"
                                    media={section.media?.featured?.[0] ?? null}
                                />
                            );

                        default:
                            return (
                                <CmsSectionRenderer
                                    key={section.section_key}
                                    section={section}
                                    context={{
                                        services: detail.related_services,
                                        industries: detail.industries,
                                        portfolio: detail.portfolio_projects,
                                        faqs: detail.faqs,
                                    }}
                                />
                            );
                    }
                })
            )}

            {detail.industries.length > 0 ? (
                <PublicSection
                    id="relevant-industries"
                    theme="dark"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="RELEVANT INDUSTRIES"
                        heading="Sectors Where This Capability Applies"
                        theme="dark"
                        className="mb-12"
                    />
                    <PublicGrid variant="three-col">
                        {detail.industries.map((industry) => (
                            <IndustryCard
                                key={industry.slug}
                                industry={industry}
                                variant="overlay"
                                className="h-full"
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            {detail.portfolio_projects.length > 0 ? (
                <PublicSection
                    id="related-work"
                    theme="graphite"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="SELECTED WORK"
                        heading="Approved Case Highlights"
                        theme="dark"
                        className="mb-12"
                    />
                    <PublicGrid variant="two-col">
                        {detail.portfolio_projects.map((project) => (
                            <PortfolioCard
                                key={project.slug}
                                project={project}
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            {detail.related_services.length > 0 ? (
                <PublicSection
                    id="related-services"
                    theme="light"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="COMPLEMENTARY SERVICES"
                        heading="Related Agency Capabilities"
                        theme="light"
                        className="mb-12"
                    />
                    <PublicGrid
                        variant={
                            detail.related_services.length <= 2
                                ? 'two-col'
                                : 'three-col'
                        }
                    >
                        {detail.related_services.map((rel) => (
                            <ServiceCard
                                key={rel.slug}
                                service={rel}
                                variant="compact"
                                theme="light"
                                className="h-full"
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            {detail.faqs.length > 0 ? (
                <PublicSection
                    id="service-faqs"
                    theme="dark"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="FREQUENTLY ASKED QUESTIONS"
                        heading={`${service.name} Questions`}
                        theme="dark"
                        className="mb-10"
                    />
                    <FaqAccordion items={detail.faqs} theme="dark" />
                </PublicSection>
            ) : null}

            {!hasCtaSection ? (
                <CtaSection
                    eyebrow="NEXT STEP"
                    heading={`Discuss Your ${service.name} Brief`}
                    description="Share your campaign timeline, brand goals and requirements with our team."
                    primaryCta={
                        detail.contextual_cta &&
                        detail.contextual_cta.label.length > 32
                            ? {
                                  ...detail.contextual_cta,
                                  label: 'Discuss Requirements',
                              }
                            : detail.contextual_cta
                    }
                    variant="champagne"
                />
            ) : null}
        </>
    );
}
