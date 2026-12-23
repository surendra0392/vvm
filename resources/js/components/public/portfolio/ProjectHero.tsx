import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import {
    EyebrowLabel,
    LeadText,
    PageHeading,
} from '@/components/public/typography/typography';
import type { PortfolioProjectDetailData } from '@/types/portfolio';

export function ProjectHero({
    detail,
    headerOffset = true,
}: {
    detail: PortfolioProjectDetailData;
    headerOffset?: boolean;
}) {
    const { project, breadcrumbs, hero_variant: variant } = detail;
    const primaryCategory = project.categories[0]?.name ?? project.project_type;
    const heroMedia = project.hero_media ?? null;
    const isPortraitOrSquare =
        typeof heroMedia?.aspect_ratio === 'number' &&
        heroMedia.aspect_ratio < 1.2;

    if (variant === 'cinematic' && heroMedia && !isPortraitOrSquare) {
        return (
            <CinematicHero
                eyebrow={primaryCategory}
                heading={project.title}
                description={project.short_description}
                primaryCta={detail.contextual_cta}
                desktopMedia={heroMedia}
                mobileMedia={project.media.mobile_hero?.[0] ?? null}
                breadcrumbs={breadcrumbs}
                height="standard"
                withTransparentHeaderOffset={headerOffset}
                headingTag="h1"
                priorityMedia
            />
        );
    }

    return (
        <PublicSection
            theme="dark"
            spacing="md"
            className={headerOffset ? 'pt-28 lg:pt-32' : undefined}
        >
            <Breadcrumbs items={breadcrumbs} tone="dark" className="mb-8" />

            <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center">
                <div
                    className={
                        heroMedia
                            ? 'space-y-5 lg:col-span-6'
                            : 'space-y-5 lg:col-span-10'
                    }
                >
                    <EyebrowLabel tone="dark">
                        {primaryCategory}
                        {project.client_name ? ` — ${project.client_name}` : ''}
                    </EyebrowLabel>

                    <PageHeading className="text-ivory">
                        {project.title}
                    </PageHeading>

                    {project.short_description ? (
                        <LeadText className="text-silver">
                            {project.short_description}
                        </LeadText>
                    ) : null}
                </div>

                {heroMedia ? (
                    <div className="lg:col-span-6">
                        <div className="overflow-hidden rounded-md border border-white/12 bg-[#141414]">
                            <ResponsiveImage
                                media={heroMedia}
                                altOverride={project.title}
                                fallbackLabel={project.title}
                                objectFit={
                                    isPortraitOrSquare ? 'contain' : 'cover'
                                }
                                priority
                                sizes="(min-width: 1024px) 620px, 100vw"
                                className={
                                    isPortraitOrSquare
                                        ? 'mx-auto max-h-[540px] w-full bg-obsidian p-4'
                                        : 'aspect-[16/10] w-full'
                                }
                            />
                        </div>
                    </div>
                ) : null}
            </div>
        </PublicSection>
    );
}
