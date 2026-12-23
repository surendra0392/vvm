import { FilmCampaignCTA } from '@/components/public/film-promotions/FilmCampaignCTA';
import { FilmCollaborationsSection } from '@/components/public/film-promotions/FilmCollaborationsSection';
import { FilmLifecycleOverview } from '@/components/public/film-promotions/FilmLifecycleOverview';
import { FilmMarketingServices } from '@/components/public/film-promotions/FilmMarketingServices';
import { FilmPromotionFAQs } from '@/components/public/film-promotions/FilmPromotionFAQs';
import { FilmPromotionStageSection } from '@/components/public/film-promotions/FilmPromotionStageSection';
import { FilmPromotionsHero } from '@/components/public/film-promotions/FilmPromotionsHero';
import { FilmPromotionsIntroduction } from '@/components/public/film-promotions/FilmPromotionsIntroduction';
import { FilmPublicitySection } from '@/components/public/film-promotions/FilmPublicitySection';
import { FeaturedFilmCampaigns } from '@/components/public/film-promotions/FeaturedFilmCampaigns';
import { PublicButton } from '@/components/public/buttons/public-button';
import { ServiceCard } from '@/components/public/cards/service-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { PageHeading } from '@/components/public/typography/typography';
import type { FilmPromotionsPageData } from '@/types/film-promotions';

export function FilmPromotionsComposition({
    data,
    isPreview = false,
    headerOffset = true,
}: {
    data: FilmPromotionsPageData;
    isPreview?: boolean;
    headerOffset?: boolean;
}) {
    if (!data.is_published && data.sections.length === 0) {
        return (
            <>
                <PublicSection
                    theme="dark"
                    spacing="lg"
                    className={headerOffset ? 'pt-32 sm:pt-36' : undefined}
                >
                    <Breadcrumbs items={data.breadcrumbs} tone="dark" />
                    <div className="mt-8 max-w-3xl">
                        <p className="font-display text-xs font-semibold tracking-[0.22em] text-gold uppercase">
                            FILM & ENTERTAINMENT PROMOTIONS
                        </p>
                        <PageHeading className="mt-4 text-ivory">
                            Every Story Deserves an Audience.
                        </PageHeading>
                        <p className="mt-5 text-base leading-relaxed text-[#d8d3c8] sm:text-lg">
                            {data.service?.short_description ??
                                'Strategic film publicity, three-stage release-lifecycle campaigns, influencer collaborations and digital promotion services.'}
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <PublicButton
                                href={data.contextual_cta.href}
                                available={data.contextual_cta.available}
                                external={data.contextual_cta.is_external}
                                variant="primary"
                                surface="dark"
                                size="lg"
                                showArrow
                            >
                                {data.contextual_cta.label}
                            </PublicButton>
                            {data.film_industry ? (
                                <PublicButton
                                    href={data.film_industry.href}
                                    available={
                                        data.film_industry.available !== false
                                    }
                                    variant="secondary"
                                    surface="dark"
                                    size="lg"
                                >
                                    Film & Entertainment Sector
                                </PublicButton>
                            ) : null}
                        </div>
                    </div>
                </PublicSection>

                {data.related_services.length > 0 ? (
                    <PublicSection theme="light" spacing="lg" borderTop>
                        <SectionHeading
                            eyebrow="INTEGRATED FILM MARKETING"
                            heading="Multidisciplinary Services Supporting Film Releases"
                            theme="light"
                            className="mb-10"
                        />
                        <PublicGrid
                            variant="three-col"
                            className="lg:grid-cols-4"
                        >
                            {data.related_services.map((service) => (
                                <ServiceCard
                                    key={service.slug}
                                    service={service}
                                    variant="compact"
                                />
                            ))}
                        </PublicGrid>
                    </PublicSection>
                ) : null}

                {data.featured_campaigns.length > 0 ||
                data.related_projects.length > 0 ? (
                    <FeaturedFilmCampaigns
                        section={{
                            section_key: 'featured-film-campaigns',
                            section_type: 'portfolio_showcase',
                            eyebrow: 'FEATURED FILM CAMPAIGNS',
                            heading: 'Published Campaign Work',
                        }}
                        campaigns={data.featured_campaigns}
                        relatedProjects={data.related_projects}
                    />
                ) : null}

                <FilmPromotionFAQs
                    section={{
                        section_key: 'film-promotion-faqs',
                        section_type: 'faqs',
                        eyebrow: 'FILM PROMOTION FAQS',
                        heading: 'Questions Around',
                    }}
                    faqs={data.faqs}
                />

                <FilmCampaignCTA contextualCta={data.contextual_cta} />
            </>
        );
    }

    let renderedStageCount = 0;

    return (
        <>
            {data.sections.map((section) => {
                switch (section.section_key) {
                    case 'film-promotions-hero':
                        return (
                            <FilmPromotionsHero
                                key={section.section_key}
                                section={section}
                                breadcrumbs={data.breadcrumbs}
                                contextualCta={data.contextual_cta}
                                isPreview={isPreview}
                                headerOffset={headerOffset}
                            />
                        );
                    case 'film-marketing-introduction':
                        return (
                            <FilmPromotionsIntroduction
                                key={section.section_key}
                                section={section}
                                filmIndustry={data.film_industry}
                            />
                        );
                    case 'film-lifecycle-overview':
                        return (
                            <FilmLifecycleOverview
                                key={section.section_key}
                                section={section}
                            />
                        );
                    case 'stage-pre-release':
                    case 'stage-theatrical-release':
                    case 'stage-post-release':
                        renderedStageCount += 1;
                        return (
                            <FilmPromotionStageSection
                                key={section.section_key}
                                section={section}
                                stageOrder={3 + renderedStageCount}
                            />
                        );
                    case 'celebrity-influencer-collaborations':
                        return (
                            <FilmCollaborationsSection
                                key={section.section_key}
                                section={section}
                                collaborations={data.collaborations}
                            />
                        );
                    case 'film-media-publicity':
                        return (
                            <FilmPublicitySection
                                key={section.section_key}
                                section={section}
                                mediaCoverage={data.media_coverage}
                            />
                        );
                    case 'integrated-film-services':
                        return (
                            <FilmMarketingServices
                                key={section.section_key}
                                section={section}
                                services={data.related_services}
                                filmIndustry={data.film_industry}
                            />
                        );
                    case 'featured-film-campaigns':
                        return (
                            <FeaturedFilmCampaigns
                                key={section.section_key}
                                section={section}
                                campaigns={data.featured_campaigns}
                                relatedProjects={data.related_projects}
                                isPreview={isPreview}
                            />
                        );
                    case 'film-promotion-faqs':
                        return (
                            <FilmPromotionFAQs
                                key={section.section_key}
                                section={section}
                                faqs={data.faqs}
                            />
                        );
                    case 'film-campaign-cta':
                        return (
                            <FilmCampaignCTA
                                key={section.section_key}
                                section={section}
                                contextualCta={data.contextual_cta}
                            />
                        );
                    default:
                        if (section.section_type === 'hero') {
                            return (
                                <FilmPromotionsHero
                                    key={section.section_key}
                                    section={section}
                                    breadcrumbs={data.breadcrumbs}
                                    contextualCta={data.contextual_cta}
                                    isPreview={isPreview}
                                    headerOffset={headerOffset}
                                />
                            );
                        }

                        if (
                            section.section_type ===
                                'film_promotion_lifecycle' ||
                            section.config?.stage_key
                        ) {
                            renderedStageCount += 1;
                            return (
                                <FilmPromotionStageSection
                                    key={section.section_key}
                                    section={section}
                                    stageOrder={3 + renderedStageCount}
                                />
                            );
                        }

                        if (section.section_type === 'cta') {
                            return (
                                <FilmCampaignCTA
                                    key={section.section_key}
                                    section={section}
                                    contextualCta={data.contextual_cta}
                                />
                            );
                        }

                        return (
                            <CmsSectionRenderer
                                key={section.section_key}
                                section={section}
                                context={{
                                    faqs: data.faqs,
                                    services: data.related_services,
                                }}
                            />
                        );
                }
            })}
        </>
    );
}
