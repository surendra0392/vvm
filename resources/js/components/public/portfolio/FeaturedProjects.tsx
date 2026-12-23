import { PublicButton } from '@/components/public/buttons/public-button';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    BodyText,
    EyebrowLabel,
    SubsectionHeading,
} from '@/components/public/typography/typography';
import type { PublicPortfolioSummary, PublicSectionDto } from '@/types/public';

export function FeaturedProjects({
    section,
    projects,
}: {
    section?: PublicSectionDto | null;
    projects: PublicPortfolioSummary[];
}) {
    if (projects.length === 0) {
        return null;
    }

    const [lead, ...companions] = projects;

    return (
        <PublicSection
            id={section?.section_key ?? 'featured-projects'}
            theme="dark"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section?.eyebrow ?? 'FEATURED EXHIBITION'}
                    heading={section?.heading ?? 'Selected Highlights'}
                    description={section?.description}
                    theme="dark"
                    className="mb-12"
                />
            </ScrollReveal>

            <ScrollReveal>
                <article className="overflow-hidden rounded-md border border-white/12 bg-[#141414]">
                    <div className="grid grid-cols-1 lg:grid-cols-12">
                        <div className="relative aspect-[16/10] w-full overflow-hidden bg-obsidian lg:col-span-7 lg:aspect-auto lg:min-h-[380px]">
                            <ResponsiveImage
                                media={lead.card_media}
                                altOverride={lead.title}
                                fallbackLabel={lead.title}
                                sizes="(min-width: 1024px) 720px, 100vw"
                                className="h-full w-full"
                            />
                            <div
                                aria-hidden="true"
                                className="absolute inset-0 bg-gradient-to-r from-transparent via-transparent to-obsidian/35"
                            />
                        </div>

                        <div className="flex flex-col justify-between gap-6 p-7 sm:p-10 lg:col-span-5">
                            <div className="space-y-4">
                                <div className="flex flex-wrap items-center gap-3">
                                    <EyebrowLabel tone="dark">
                                        {lead.categories?.[0]?.name ??
                                            lead.project_type ??
                                            'Featured Project'}
                                    </EyebrowLabel>
                                    {lead.year ? (
                                        <span className="font-display text-xs text-silver tabular-nums">
                                            {lead.year}
                                        </span>
                                    ) : null}
                                </div>

                                <SubsectionHeading className="text-ivory">
                                    {lead.title}
                                </SubsectionHeading>

                                <p className="font-sans text-xs tracking-wide text-champagne uppercase">
                                    {lead.client_name ?? 'Selected Commission'}
                                </p>

                                {lead.short_description ? (
                                    <BodyText className="text-silver">
                                        {lead.short_description}
                                    </BodyText>
                                ) : null}

                                {lead.services && lead.services.length > 0 ? (
                                    <div className="flex flex-wrap gap-2 pt-1">
                                        {lead.services.map((serviceName) => (
                                            <span
                                                key={serviceName}
                                                className="rounded-sm border border-white/12 bg-obsidian px-2.5 py-1 text-[11px] text-silver"
                                            >
                                                {serviceName}
                                            </span>
                                        ))}
                                    </div>
                                ) : null}
                            </div>

                            <div>
                                <PublicButton
                                    href={lead.href}
                                    available={lead.available !== false}
                                    variant="primary"
                                    surface="dark"
                                    showArrow
                                >
                                    {lead.has_case_study
                                        ? 'Read Case Study'
                                        : 'View Project'}
                                </PublicButton>
                            </div>
                        </div>
                    </div>
                </article>
            </ScrollReveal>

            {companions.length > 0 ? (
                <PublicGrid
                    variant={
                        companions.length >= 3 ? 'three-col' : 'portfolio-two'
                    }
                    className="mt-8"
                >
                    {companions.map((project, idx) => (
                        <ScrollReveal
                            key={project.slug}
                            delay={(idx % 3) * 0.06}
                        >
                            <PortfolioCard project={project} />
                        </ScrollReveal>
                    ))}
                </PublicGrid>
            ) : null}
        </PublicSection>
    );
}
