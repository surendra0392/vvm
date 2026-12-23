import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { FilmCampaignShowcase } from '@/components/public/film-promotions/FilmCampaignShowcase';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { EyebrowLabel } from '@/components/public/typography/typography';
import type { PublicFilmCampaignDetail } from '@/types/film-promotions';
import type { PublicPortfolioSummary, PublicSectionDto } from '@/types/public';

export function FeaturedFilmCampaigns({
    section,
    campaigns,
    relatedProjects,
    isPreview = false,
}: {
    section: PublicSectionDto;
    campaigns: PublicFilmCampaignDetail[];
    relatedProjects: PublicPortfolioSummary[];
    isPreview?: boolean;
}) {
    // Keep empty genuine campaign baselines completely clean without placeholder grids or fake posters.
    if (campaigns.length === 0 && relatedProjects.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="dark"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow ?? 'FEATURED FILM CAMPAIGNS'}
                    sectionNumber="10"
                    heading={section.heading ?? 'Campaigns Built for'}
                    highlightedPhrase={
                        section.config?.highlighted_phrase ??
                        'Audience Connection.'
                    }
                    description={section.description}
                    align="split"
                    theme="dark"
                    className="mb-12"
                />
            </ScrollReveal>

            {campaigns.length > 0 ? (
                <div className="space-y-8">
                    {campaigns.map((campaign) => (
                        <FilmCampaignShowcase
                            key={campaign.slug}
                            campaign={campaign}
                            isPreview={isPreview}
                        />
                    ))}
                </div>
            ) : null}

            {relatedProjects.length > 0 ? (
                <div
                    className={
                        campaigns.length > 0
                            ? 'mt-14 border-t border-white/12 pt-12'
                            : undefined
                    }
                >
                    <EyebrowLabel tone="dark" className="mb-6">
                        Related Entertainment Portfolio Work
                    </EyebrowLabel>
                    <PublicGrid variant="two-col">
                        {relatedProjects.map((project) => (
                            <PortfolioCard
                                key={project.slug}
                                project={project}
                            />
                        ))}
                    </PublicGrid>
                </div>
            ) : null}
        </PublicSection>
    );
}
