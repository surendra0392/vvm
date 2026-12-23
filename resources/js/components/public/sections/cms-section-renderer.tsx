import { FilmCampaignCard } from '@/components/public/cards/film-campaign-card';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { EditorialTextImage } from '@/components/public/content/editorial-text-image';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { FeatureGrid } from '@/components/public/content/feature-grid';
import { LogoShowcase } from '@/components/public/content/logo-showcase';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { StatisticsBand } from '@/components/public/content/statistics-band';
import { TestimonialCard } from '@/components/public/content/testimonial-card';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import {
    HeroSlider,
    type HeroSlide,
} from '@/components/public/heroes/hero-slider';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type {
    PublicFaqItem,
    PublicFilmCampaignPresentation,
    PublicIndustrySummary,
    PublicLogoItem,
    PublicPortfolioSummary,
    PublicSectionDto,
    PublicSectionTheme,
    PublicServiceSummary,
    PublicTestimonialItem,
} from '@/types/public';

export type CmsSectionContext = {
    services?: PublicServiceSummary[];
    industries?: PublicIndustrySummary[];
    portfolio?: PublicPortfolioSummary[];
    filmCampaigns?: PublicFilmCampaignPresentation[];
    faqs?: PublicFaqItem[];
    testimonials?: PublicTestimonialItem[];
    logos?: PublicLogoItem[];
};

const APPROVED_SECTION_THEMES: Record<string, PublicSectionTheme> = {
    default: 'dark',
    dark: 'dark',
    light: 'light',
    graphite: 'graphite',
    champagne: 'champagne',
    media: 'media',
};

function resolveTheme(raw?: string | null): PublicSectionTheme {
    if (!raw) return 'dark';
    return APPROVED_SECTION_THEMES[raw.toLowerCase()] ?? 'dark';
}

/**
 * Controlled CMS section renderer registry.
 *
 * Maps explicitly approved `App\Enums\SectionType` keys to typed React components.
 * Never resolves dynamic arbitrary paths or executes unsafe CMS markup.
 * Optional collection sections omit cleanly when no eligible published records exist.
 */
export function CmsSectionRenderer({
    section,
    context = {},
}: {
    section: PublicSectionDto;
    context?: CmsSectionContext;
}) {
    const theme = resolveTheme(section.theme_variant);
    const contentTone: 'dark' | 'light' =
        theme === 'light' || theme === 'champagne' ? 'light' : 'dark';
    const items = section.items ?? [];
    const primaryMedia =
        section.media?.hero?.[0] ??
        section.media?.featured?.[0] ??
        section.media?.background?.[0] ??
        null;

    switch (section.section_type) {
        case 'hero': {
            const slideItems = items.filter(
                (item) => item.item_type === 'slide',
            );
            if (slideItems.length > 1) {
                const slides: HeroSlide[] = slideItems.map((item, idx) => ({
                    id: `${section.section_key}-slide-${idx}`,
                    eyebrow: item.subtitle ?? section.eyebrow,
                    heading: item.title ?? section.heading ?? '',
                    description: item.description ?? section.description,
                    primaryCta: item.cta ?? null,
                    desktopMedia:
                        item.media?.hero?.[0] ??
                        item.media?.background?.[0] ??
                        primaryMedia,
                    mobileMedia: item.media?.mobile?.[0] ?? null,
                }));
                return <HeroSlider slides={slides} />;
            }

            const firstCta = items.find((item) => item.cta)?.cta ?? null;
            return (
                <CinematicHero
                    eyebrow={section.eyebrow}
                    heading={section.heading ?? ''}
                    description={section.description}
                    desktopMedia={primaryMedia}
                    mobileMedia={section.media?.mobile?.[0] ?? null}
                    primaryCta={firstCta}
                />
            );
        }

        case 'introduction':
        case 'image_text':
        case 'overview':
        case 'campaign_background':
        case 'research':
        case 'creative_direction': {
            const cta = items.find((item) => item.cta)?.cta ?? null;
            const layout =
                section.layout_variant === 'image-left' ||
                section.layout_variant === 'asymmetric' ||
                section.layout_variant === 'stacked'
                    ? section.layout_variant
                    : 'image-right';

            return (
                <PublicSection id={section.section_key} theme={theme}>
                    <EditorialTextImage
                        eyebrow={section.eyebrow}
                        heading={section.heading ?? ''}
                        bodyNodes={section.body_nodes}
                        plainBody={section.description}
                        media={primaryMedia}
                        cta={cta}
                        layout={layout}
                        theme={contentTone}
                    />
                </PublicSection>
            );
        }

        case 'business_verticals':
        case 'why_choose_us':
        case 'mission_vision':
        case 'core_values':
        case 'capabilities':
        case 'offerings':
        case 'benefits':
        case 'deliverables':
        case 'market_challenges':
        case 'marketing_opportunities': {
            const features = items
                .filter((item) => Boolean(item.title))
                .map((item, idx) => ({
                    id: `${section.section_key}-feat-${idx}`,
                    title: item.title ?? '',
                    description: item.description,
                    icon_key: item.icon_key,
                    href: item.cta?.href ?? null,
                }));
            if (features.length === 0 && !section.heading) {
                return null;
            }
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <FeatureGrid
                        items={features}
                        variant={
                            section.layout_variant === 'bordered'
                                ? 'bordered'
                                : section.layout_variant === 'numbered'
                                  ? 'numbered'
                                  : 'dividers'
                        }
                        columns={features.length <= 3 ? 3 : 4}
                        theme={contentTone}
                    />
                </PublicSection>
            );
        }

        case 'working_process':
        case 'film_promotion_lifecycle':
        case 'execution_timeline': {
            const steps = items
                .filter((item) => Boolean(item.title))
                .map((item, idx) => ({
                    step: String(idx + 1).padStart(2, '0'),
                    title: item.title ?? '',
                    description: item.description ?? '',
                    icon_key: item.icon_key,
                }));
            if (steps.length === 0) {
                return null;
            }
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-12"
                        />
                    ) : null}
                    <ProcessSteps steps={steps} theme={contentTone} />
                </PublicSection>
            );
        }

        case 'statistics':
        case 'results': {
            const stats = items
                .filter((item) => Boolean(item.title && item.subtitle))
                .map((item) => ({
                    value: item.title ?? '',
                    label: item.subtitle ?? '',
                    description: item.description,
                }));
            if (stats.length === 0) {
                return null;
            }
            return (
                <PublicSection id={section.section_key} theme={theme}>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            theme={contentTone}
                            className="mb-8"
                        />
                    ) : null}
                    <StatisticsBand items={stats} theme={contentTone} />
                </PublicSection>
            );
        }

        case 'services_grid': {
            const services = context.services ?? [];
            if (services.length === 0) return null;
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <PublicGrid variant="three-col">
                        {services.map((service) => (
                            <ServiceCard
                                key={service.slug}
                                service={service}
                                theme={contentTone}
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            );
        }

        case 'industries_grid': {
            const industries = context.industries ?? [];
            if (industries.length === 0) return null;
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <PublicGrid variant="three-col">
                        {industries.map((industry) => (
                            <IndustryCard
                                key={industry.slug}
                                industry={industry}
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            );
        }

        case 'portfolio_showcase':
        case 'featured_projects':
        case 'portfolio_highlights': {
            const projects = context.portfolio ?? [];
            if (projects.length === 0) return null;
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <PublicGrid variant="portfolio-two">
                        {projects.map((project) => (
                            <PortfolioCard
                                key={project.slug}
                                project={project}
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            );
        }

        case 'faqs': {
            const faqs = context.faqs ?? [];
            if (faqs.length === 0) return null;
            return (
                <PublicSection
                    id={section.section_key}
                    theme={theme}
                    container="narrow"
                    borderTop
                >
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <FaqAccordion items={faqs} theme={contentTone} />
                </PublicSection>
            );
        }

        case 'testimonials':
        case 'client_feedback': {
            const testimonials = context.testimonials ?? [];
            if (testimonials.length === 0) return null;
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            theme={contentTone}
                            className="mb-10"
                        />
                    ) : null}
                    <PublicGrid
                        variant={
                            testimonials.length === 1
                                ? 'two-col'
                                : testimonials.length === 2
                                  ? 'two-col'
                                  : 'three-col'
                        }
                    >
                        {testimonials.map((t) => (
                            <TestimonialCard
                                key={t.id}
                                item={t}
                                theme={contentTone}
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            );
        }

        case 'client_logos': {
            const logos = context.logos ?? [];
            if (logos.length === 0) return null;
            return (
                <PublicSection id={section.section_key} theme={theme} borderTop>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            theme={contentTone}
                            className="mb-8"
                        />
                    ) : null}
                    <LogoShowcase items={logos} theme={contentTone} />
                </PublicSection>
            );
        }

        case 'video': {
            return (
                <PublicSection id={section.section_key} theme={theme}>
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-8"
                        />
                    ) : null}
                    <VideoPresentation
                        title={section.heading ?? 'Featured Visual'}
                        poster={primaryMedia}
                    />
                </PublicSection>
            );
        }

        case 'cta': {
            const primary = items.find((item) => item.cta)?.cta;
            if (!primary || !section.heading) return null;
            const secondary = items.filter((item) => item.cta)[1]?.cta ?? null;
            return (
                <CtaSection
                    eyebrow={section.eyebrow}
                    heading={section.heading}
                    description={section.description}
                    primaryCta={primary}
                    secondaryCta={secondary}
                    variant={
                        theme === 'champagne' ||
                        theme === 'light' ||
                        theme === 'media'
                            ? theme
                            : 'dark'
                    }
                    media={primaryMedia}
                />
            );
        }

        case 'custom_structured':
        case 'gallery':
        case 'contact_information':
        case 'enquiry_form': {
            if (
                !section.heading &&
                (!section.body_nodes || section.body_nodes.length === 0)
            ) {
                return null;
            }
            return (
                <PublicSection
                    id={section.section_key}
                    theme={theme}
                    container="narrow"
                >
                    {section.heading ? (
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            heading={section.heading}
                            description={section.description}
                            theme={contentTone}
                            className="mb-6"
                        />
                    ) : null}
                    {section.body_nodes && section.body_nodes.length > 0 ? (
                        <RichTextRenderer
                            nodes={section.body_nodes}
                            theme={contentTone}
                        />
                    ) : null}
                    {context.filmCampaigns &&
                    context.filmCampaigns.length > 0 &&
                    section.section_type === 'gallery' ? (
                        <PublicGrid variant="three-col" className="mt-8">
                            {context.filmCampaigns.map((c) => (
                                <FilmCampaignCard key={c.slug} campaign={c} />
                            ))}
                        </PublicGrid>
                    ) : null}
                </PublicSection>
            );
        }

        default: {
            if (import.meta.env.DEV) {
                console.warn(
                    `[CmsSectionRenderer] Unsupported CMS section_type "${section.section_type}" (key: "${section.section_key}").`,
                );
            }
            return null;
        }
    }
}
