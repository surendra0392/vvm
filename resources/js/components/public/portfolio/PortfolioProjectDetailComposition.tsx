import { FilmCampaignCard } from '@/components/public/cards/film-campaign-card';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { TestimonialCard } from '@/components/public/content/testimonial-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { CaseStudyRenderer } from '@/components/public/portfolio/CaseStudyRenderer';
import { ProjectDeliverables } from '@/components/public/portfolio/ProjectDeliverables';
import { ProjectGallery } from '@/components/public/portfolio/ProjectGallery';
import { ProjectHero } from '@/components/public/portfolio/ProjectHero';
import { ProjectInformation } from '@/components/public/portfolio/ProjectInformation';
import { ProjectResults } from '@/components/public/portfolio/ProjectResults';
import { RelatedProjects } from '@/components/public/portfolio/RelatedProjects';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { PortfolioProjectDetailData } from '@/types/portfolio';

export function PortfolioProjectDetailComposition({
    detail,
    headerOffset = true,
}: {
    detail: PortfolioProjectDetailData;
    headerOffset?: boolean;
}) {
    const isPreview = Boolean(detail.is_preview);

    return (
        <>
            <ProjectHero detail={detail} headerOffset={headerOffset} />

            <ProjectInformation information={detail.information} />

            {detail.project.overview_nodes.length > 0 ? (
                <PublicSection
                    id="project-overview"
                    theme="light"
                    spacing="lg"
                    borderTop
                >
                    <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                        <div className="lg:col-span-4">
                            <SectionHeading
                                eyebrow="PROJECT OVERVIEW"
                                heading="Brief & Context"
                                theme="light"
                            />
                        </div>
                        <div className="lg:col-span-8">
                            <RichTextRenderer
                                nodes={detail.project.overview_nodes}
                                theme="dark"
                            />
                        </div>
                    </div>
                </PublicSection>
            ) : null}

            <CaseStudyRenderer caseStudy={detail.case_study} />

            <ProjectDeliverables deliverables={detail.deliverables} />

            <ProjectGallery
                items={detail.gallery}
                projectTitle={detail.project.title}
                layout={detail.gallery.length === 1 ? 'single' : 'two-col'}
            />

            {detail.videos.length > 0 ? (
                <PublicSection
                    id="project-video"
                    theme="graphite"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="MOVING IMAGE"
                        heading={
                            detail.videos.length === 1
                                ? detail.videos[0].title
                                : 'Campaign Video & Motion'
                        }
                        theme="dark"
                        className="mb-10"
                    />
                    <div
                        className={
                            detail.videos.length === 1
                                ? 'mx-auto max-w-5xl'
                                : 'grid grid-cols-1 gap-8 lg:grid-cols-2'
                        }
                    >
                        {detail.videos.map((video, idx) => (
                            <VideoPresentation
                                key={`${video.title}-${idx}`}
                                title={video.title}
                                caption={video.caption}
                                poster={video.poster}
                                source={video.source}
                                presentation={
                                    detail.videos.length > 1
                                        ? 'modal'
                                        : 'inline'
                                }
                            />
                        ))}
                    </div>
                </PublicSection>
            ) : null}

            <ProjectResults metrics={detail.metrics} />

            {detail.film_campaigns.length > 0 ? (
                <PublicSection
                    id="related-film-campaigns"
                    theme="dark"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="ENTERTAINMENT PROMOTION"
                        heading="Associated Release Campaigns"
                        theme="dark"
                        className="mb-10"
                    />
                    {detail.film_campaigns.length >= 2 ? (
                        <PublicGrid variant="two-col">
                            {detail.film_campaigns.map((campaign) => (
                                <FilmCampaignCard
                                    key={campaign.slug}
                                    campaign={campaign}
                                    available={
                                        !isPreview &&
                                        campaign.available !== false
                                    }
                                />
                            ))}
                        </PublicGrid>
                    ) : (
                        <div className="max-w-md">
                            {detail.film_campaigns.map((campaign) => (
                                <FilmCampaignCard
                                    key={campaign.slug}
                                    campaign={campaign}
                                    available={
                                        !isPreview &&
                                        campaign.available !== false
                                    }
                                />
                            ))}
                        </div>
                    )}
                </PublicSection>
            ) : null}

            {detail.testimonials.length > 0 ? (
                <PublicSection
                    id="project-testimonials"
                    theme="light"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="CLIENT PERSPECTIVE"
                        heading="Approved Feedback"
                        theme="light"
                        className="mb-10"
                    />
                    {detail.testimonials.length >= 2 ? (
                        <PublicGrid variant="two-col">
                            {detail.testimonials.map((item) => (
                                <TestimonialCard
                                    key={item.id}
                                    item={item}
                                    theme="dark"
                                />
                            ))}
                        </PublicGrid>
                    ) : (
                        <div className="max-w-3xl">
                            {detail.testimonials.map((item) => (
                                <TestimonialCard
                                    key={item.id}
                                    item={item}
                                    theme="dark"
                                />
                            ))}
                        </div>
                    )}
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
                        eyebrow="CAPABILITIES APPLIED"
                        heading="Services Involved"
                        description="Explore the specialized disciplines brought together on this project."
                        theme="light"
                        className="mb-12"
                    />
                    <PublicGrid
                        variant={
                            detail.related_services.length >= 3
                                ? 'three-col'
                                : 'two-col'
                        }
                    >
                        {detail.related_services.map((service) => (
                            <ServiceCard
                                key={service.slug}
                                service={service}
                                available={
                                    !isPreview && service.available !== false
                                }
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            {detail.related_industries.length > 0 ? (
                <PublicSection
                    id="related-industries"
                    theme="graphite"
                    spacing="lg"
                    borderTop
                >
                    <SectionHeading
                        eyebrow="INDUSTRY CONTEXT"
                        heading="Relevant Sectors"
                        theme="dark"
                        className="mb-12"
                    />
                    <PublicGrid
                        variant={
                            detail.related_industries.length >= 3
                                ? 'three-col'
                                : 'two-col'
                        }
                    >
                        {detail.related_industries.map((industry) => (
                            <IndustryCard
                                key={industry.slug}
                                industry={industry}
                                variant="overlay"
                                available={
                                    !isPreview && industry.available !== false
                                }
                            />
                        ))}
                    </PublicGrid>
                </PublicSection>
            ) : null}

            <RelatedProjects
                projects={detail.related_projects}
                previousProject={detail.previous_project}
                nextProject={detail.next_project}
                isPreview={isPreview}
            />

            <CtaSection
                eyebrow="NEXT PROJECT"
                heading="Ready to Shape Your Next Story?"
                highlightedPhrase="Let's Talk."
                description="Share your goals or campaign timeline, and explore how Visual Vibe Media can bring strategy and execution together."
                primaryCta={detail.contextual_cta}
                variant="champagne"
            />
        </>
    );
}
