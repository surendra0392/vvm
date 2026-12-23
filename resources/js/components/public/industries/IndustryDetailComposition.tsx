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
import type { IndustryDetailData } from '@/types/catalog';

export function IndustryDetailComposition({
    detail,
    headerOffset = true,
}: {
    detail: IndustryDetailData;
    headerOffset?: boolean;
}) {
    const { industry } = detail;
    const heroMedia =
        industry.media?.hero?.[0] ??
        industry.media?.featured?.[0] ??
        industry.media?.card?.[0] ??
        null;
    const template = industry.template_key ?? 'sector-editorial';
    const servicesCardVariant =
        template === 'architectural-editorial' || template === 'executive-brief'
            ? 'compact'
            : 'image-led';

    let hasCtaSection = false;

    return (
        <>
            <CinematicHero
                eyebrow={industry.eyebrow ?? 'INDUSTRY SOLUTIONS'}
                heading={industry.hero_heading || industry.name}
                description={
                    industry.hero_description ?? industry.short_description
                }
                desktopMedia={heroMedia}
                mobileMedia={industry.media?.mobile?.[0] ?? null}
                primaryCta={
                    detail.contextual_cta &&
                    detail.contextual_cta.label.length > 32
                        ? {
                              ...detail.contextual_cta,
                              label: 'Discuss Your Campaign',
                          }
                        : detail.contextual_cta
                }
                secondaryCta={{
                    label: 'All Industries',
                    href: '/industries',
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
                            eyebrow="SECTOR PERSPECTIVE"
                            heading={industry.name}
                            description={industry.short_description}
                            theme="light"
                            className="mb-6"
                        />
                        {industry.introduction ? (
                            <LeadText className="mb-5 text-[#e4decb]">
                                {industry.introduction}
                            </LeadText>
                        ) : null}
                        <RichTextRenderer
                            nodes={industry.description_nodes}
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
                                                    'SECTOR CONTEXT'
                                                }
                                                heading={
                                                    section.heading ??
                                                    industry.name
                                                }
                                                theme="light"
                                            />
                                        </div>
                                        <div className="space-y-5 lg:col-span-7">
                                            {section.description ? (
                                                <LeadText className="text-[#e4decb]">
                                                    {section.description}
                                                </LeadText>
                                            ) : industry.introduction ? (
                                                <LeadText className="text-[#e4decb]">
                                                    {industry.introduction}
                                                </LeadText>
                                            ) : null}
                                            <RichTextRenderer
                                                nodes={
                                                    section.body_nodes &&
                                                    section.body_nodes.length >
                                                        0
                                                        ? section.body_nodes
                                                        : industry.description_nodes
                                                }
                                                theme="dark"
                                            />
                                        </div>
                                    </div>
                                </PublicSection>
                            );

                        case 'market_challenges': {
                            const challenges = items
                                .filter((i) => Boolean(i.title))
                                .map((i, idx) => ({
                                    id: `${section.section_key}-${idx}`,
                                    title: i.title ?? '',
                                    description: i.description,
                                    icon_key: i.icon_key,
                                }));
                            if (challenges.length === 0) return null;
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
                                            'Communication Challenges'
                                        }
                                        description={section.description}
                                        theme="dark"
                                        className="mb-12"
                                    />
                                    <FeatureGrid
                                        items={challenges}
                                        variant="numbered"
                                        columns={challenges.length <= 3 ? 3 : 2}
                                        theme="dark"
                                    />
                                </PublicSection>
                            );
                        }

                        case 'marketing_opportunities': {
                            const opportunities = items
                                .filter((i) => Boolean(i.title))
                                .map((i, idx) => ({
                                    id: `${section.section_key}-${idx}`,
                                    title: i.title ?? '',
                                    description: i.description,
                                    icon_key: i.icon_key,
                                }));
                            if (opportunities.length === 0) return null;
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
                                            'Creative Growth Opportunities'
                                        }
                                        description={section.description}
                                        theme="dark"
                                        className="mb-12"
                                    />
                                    <FeatureGrid
                                        items={opportunities}
                                        variant="dividers"
                                        columns={3}
                                        theme="dark"
                                    />
                                </PublicSection>
                            );
                        }

                        case 'offerings':
                        case 'deliverables': {
                            const offerings = items
                                .filter((i) => Boolean(i.title))
                                .map((i, idx) => ({
                                    id: `${section.section_key}-${idx}`,
                                    title: i.title ?? '',
                                    description: i.description,
                                    icon_key: i.icon_key,
                                }));
                            if (offerings.length === 0) return null;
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
                                            'Tailored Creative Solutions'
                                        }
                                        description={section.description}
                                        theme="light"
                                        className="mb-12"
                                    />
                                    <FeatureGrid
                                        items={offerings}
                                        variant="bordered"
                                        columns={3}
                                        theme="light"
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
                                            section.heading ??
                                            'How We Partner With Your Sector'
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
                                        `Discuss a ${industry.name} Campaign`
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
                                        services: detail.services,
                                        portfolio: detail.portfolio_projects,
                                        faqs: detail.faqs,
                                    }}
                                />
                            );
                    }
                })
            )}

            {detail.services.length > 0 ? (
                <PublicSection
                    id="relevant-services"
                    theme="dark"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="RELEVANT SERVICES"
                        heading={`Recommended Capabilities for ${industry.name}`}
                        theme="dark"
                        className="mb-12"
                    />
                    <PublicGrid variant="three-col">
                        {detail.services.map((service) => (
                            <ServiceCard
                                key={service.slug}
                                service={service}
                                variant={servicesCardVariant}
                                theme="dark"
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
                        heading="Relevant Case Highlights"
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

            {detail.faqs.length > 0 ? (
                <PublicSection
                    id="industry-faqs"
                    theme="light"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="FREQUENTLY ASKED QUESTIONS"
                        heading={`${industry.name} Questions`}
                        theme="light"
                        className="mb-10"
                    />
                    <FaqAccordion items={detail.faqs} theme="dark" />
                </PublicSection>
            ) : null}

            {!hasCtaSection ? (
                <CtaSection
                    eyebrow="NEXT STEP"
                    heading={`Discuss a ${industry.name} Campaign`}
                    description="Share your audience goals and timeline to scope a sector-tailored creative strategy."
                    primaryCta={
                        detail.contextual_cta &&
                        detail.contextual_cta.label.length > 32
                            ? {
                                  ...detail.contextual_cta,
                                  label: 'Discuss Your Campaign',
                              }
                            : detail.contextual_cta
                    }
                    variant="champagne"
                />
            ) : null}
        </>
    );
}
