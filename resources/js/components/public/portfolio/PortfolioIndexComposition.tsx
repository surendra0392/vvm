import { router } from '@inertiajs/react';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { LogoShowcase } from '@/components/public/content/logo-showcase';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { FeaturedProjects } from '@/components/public/portfolio/FeaturedProjects';
import {
    buildPortfolioQuery,
    PortfolioFilters,
} from '@/components/public/portfolio/PortfolioFilters';
import { PortfolioGrid } from '@/components/public/portfolio/PortfolioGrid';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { PortfolioIndexData } from '@/types/portfolio';
import type { PublicSectionDto } from '@/types/public';

export function PortfolioIndexComposition({
    data,
    isPreview = false,
    headerOffset = true,
}: {
    data: PortfolioIndexData;
    isPreview?: boolean;
    headerOffset?: boolean;
}) {
    const heroSection = data.sections.find(
        (s) => s.section_type === 'hero' || s.section_key === 'portfolio-hero',
    );
    const introSection = data.sections.find(
        (s) => s.section_key === 'portfolio-introduction',
    );
    const featuredSection = data.sections.find(
        (s) => s.section_key === 'featured-projects',
    );
    const showcaseSection = data.sections.find(
        (s) => s.section_key === 'portfolio-showcase',
    );
    const caseStudiesSection = data.sections.find(
        (s) => s.section_key === 'featured-case-studies',
    );
    const clientsSection = data.sections.find(
        (s) => s.section_key === 'clients-partnerships',
    );
    const ctaSection = data.sections.find(
        (s) => s.section_key === 'portfolio-cta' || s.section_type === 'cta',
    );

    const hasProjects = data.total_public_projects > 0;
    const heroPrimaryCta = heroSection?.items?.[0]?.cta;
    const resolvedHeroCta = hasProjects
        ? (heroPrimaryCta ?? {
              label: 'Explore Selected Work',
              href: '/portfolio#portfolio-showcase',
              available: true,
          })
        : data.contextual_cta;

    const handleReset = () => {
        if (isPreview) return;
        router.get(
            '/portfolio',
            buildPortfolioQuery(
                { category: '', service: '', industry: '', q: '' },
                1,
            ),
            { preserveState: true, preserveScroll: true },
        );
    };

    if (!data.is_published) {
        return (
            <>
                <PublicSection theme="dark" spacing="lg">
                    <SectionHeading
                        eyebrow="OUR WORK"
                        heading="Our Work"
                        highlightedPhrase="Exhibition Coming Soon."
                        description="Explore selected creative projects, digital campaigns and media storytelling by Visual Vibe Media."
                        headingTag="h1"
                        theme="dark"
                        className="mb-10"
                    />
                    <PortfolioGrid
                        projects={data.projects}
                        pagination={data.pagination}
                        totalPublicProjects={data.total_public_projects}
                        hasActiveFilters={data.has_active_filters}
                        contextualCta={data.contextual_cta}
                        onResetFilters={handleReset}
                        isPreview={isPreview}
                    />
                </PublicSection>
                <CtaSection
                    eyebrow="LET'S CREATE TOGETHER"
                    heading="Your Next Creative Story"
                    highlightedPhrase="Starts Here."
                    description="Tell us what you want to achieve, and let's explore how strategy, creativity and media can come together for your project."
                    primaryCta={data.contextual_cta}
                    variant="champagne"
                />
            </>
        );
    }

    const ctaMedia = ctaSection?.media?.featured?.[0] ?? null;

    return (
        <>
            {heroSection ? (
                <CinematicHero
                    eyebrow={heroSection.eyebrow ?? 'OUR WORK'}
                    heading={heroSection.heading ?? 'Ideas Brought to Life.'}
                    highlightedPhrase={
                        heroSection.config?.highlighted_phrase ??
                        heroSection.subheading
                    }
                    description={heroSection.description}
                    primaryCta={resolvedHeroCta}
                    secondaryCta={hasProjects ? data.contextual_cta : undefined}
                    desktopMedia={heroSection.media?.hero?.[0] ?? null}
                    mobileMedia={heroSection.media?.mobile_hero?.[0] ?? null}
                    breadcrumbs={data.breadcrumbs}
                    height="standard"
                    withTransparentHeaderOffset={headerOffset}
                    headingTag="h1"
                    priorityMedia
                />
            ) : null}

            {introSection ? (
                <PortfolioIntroSection section={introSection} />
            ) : null}

            {!data.has_active_filters && data.featured_projects.length > 0 ? (
                <FeaturedProjects
                    section={featuredSection}
                    projects={data.featured_projects}
                />
            ) : null}

            <PublicSection
                id="portfolio-showcase"
                theme="graphite"
                spacing="lg"
                borderTop
                className="scroll-mt-24"
            >
                <ScrollReveal>
                    <SectionHeading
                        eyebrow={showcaseSection?.eyebrow ?? 'COMPLETE ARCHIVE'}
                        heading={
                            showcaseSection?.heading ??
                            'Explore Project Showcase'
                        }
                        description={showcaseSection?.description}
                        theme="dark"
                        className="mb-10"
                    />
                </ScrollReveal>

                {hasProjects &&
                showcaseSection?.config?.show_filters !== false ? (
                    <PortfolioFilters
                        filters={data.filters}
                        options={data.filter_options}
                        resultCount={data.pagination.total}
                        showSearch={
                            showcaseSection?.config?.show_search !== false
                        }
                        isPreview={isPreview}
                        className="mb-10"
                    />
                ) : null}

                <PortfolioGrid
                    projects={data.projects}
                    pagination={data.pagination}
                    totalPublicProjects={data.total_public_projects}
                    hasActiveFilters={data.has_active_filters}
                    contextualCta={data.contextual_cta}
                    onResetFilters={handleReset}
                    isPreview={isPreview}
                />
            </PublicSection>

            {!data.has_active_filters &&
            data.featured_case_studies.length > 0 ? (
                <PublicSection
                    id={
                        caseStudiesSection?.section_key ??
                        'featured-case-studies'
                    }
                    theme="light"
                    spacing="lg"
                    borderTop
                >
                    <ScrollReveal>
                        <SectionHeading
                            eyebrow={
                                caseStudiesSection?.eyebrow ?? 'CASE STUDIES'
                            }
                            heading={
                                caseStudiesSection?.heading ??
                                'Strategy Behind The Work'
                            }
                            description={caseStudiesSection?.description}
                            theme="light"
                            className="mb-12"
                        />
                    </ScrollReveal>

                    <PublicGrid
                        variant={
                            data.featured_case_studies.length >= 3
                                ? 'three-col'
                                : 'portfolio-two'
                        }
                    >
                        {data.featured_case_studies.map((project, idx) => (
                            <ScrollReveal
                                key={project.slug}
                                delay={(idx % 3) * 0.06}
                            >
                                <PortfolioCard
                                    project={project}
                                    available={
                                        !isPreview &&
                                        project.available !== false
                                    }
                                />
                            </ScrollReveal>
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            {data.showreel ? (
                <PublicSection
                    id="agency-showreel"
                    theme="dark"
                    spacing="lg"
                    borderTop
                >
                    <ScrollReveal>
                        <SectionHeading
                            eyebrow="SHOWREEL"
                            heading={data.showreel.title}
                            description={data.showreel.description}
                            theme="dark"
                            className="mb-10"
                        />
                    </ScrollReveal>
                    <VideoPresentation
                        title={data.showreel.title}
                        caption={data.showreel.description}
                        poster={data.showreel.poster}
                        source={data.showreel.source}
                        presentation="modal"
                    />
                </PublicSection>
            ) : null}

            {data.clients.length > 0 || data.partners.length > 0 ? (
                <PublicSection
                    id={clientsSection?.section_key ?? 'clients-partnerships'}
                    theme="light"
                    spacing="md"
                    borderTop
                >
                    <ScrollReveal>
                        <SectionHeading
                            eyebrow={
                                clientsSection?.eyebrow ?? 'BRANDS & PARTNERS'
                            }
                            heading={
                                clientsSection?.heading ??
                                'Trusted Collaborations'
                            }
                            description={clientsSection?.description}
                            theme="light"
                            className="mb-10"
                        />
                    </ScrollReveal>
                    <LogoShowcase
                        items={[...data.clients, ...data.partners]}
                        theme="light"
                    />
                </PublicSection>
            ) : null}

            <CtaSection
                eyebrow={ctaSection?.eyebrow ?? "LET'S CREATE TOGETHER"}
                heading={ctaSection?.heading ?? 'Your Next Creative Story'}
                highlightedPhrase={
                    ctaSection?.config?.highlighted_phrase ?? 'Starts Here.'
                }
                description={
                    ctaSection?.description ??
                    "Tell us what you want to achieve, and let's explore how strategy, creativity and media can come together for your project."
                }
                primaryCta={ctaSection?.items?.[0]?.cta ?? data.contextual_cta}
                secondaryCta={
                    hasProjects
                        ? undefined
                        : {
                              label: 'Explore Our Services',
                              href: '/services',
                              available: true,
                          }
                }
                variant="champagne"
                media={ctaMedia}
            />
        </>
    );
}

function PortfolioIntroSection({ section }: { section: PublicSectionDto }) {
    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
        >
            <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                <div className="lg:col-span-5">
                    <SectionHeading
                        eyebrow={section.eyebrow}
                        heading={section.heading ?? 'Creative Thinking.'}
                        highlightedPhrase={
                            section.config?.highlighted_phrase ??
                            section.subheading
                        }
                        theme="light"
                    />
                </div>
                <div className="space-y-5 lg:col-span-7">
                    {section.description ? (
                        <p className="font-sans text-lg leading-relaxed text-[#d4cec2]">
                            {section.description}
                        </p>
                    ) : null}
                    {section.body_nodes && section.body_nodes.length > 0 ? (
                        <RichTextRenderer
                            nodes={section.body_nodes}
                            theme="dark"
                        />
                    ) : null}
                </div>
            </div>
        </PublicSection>
    );
}
