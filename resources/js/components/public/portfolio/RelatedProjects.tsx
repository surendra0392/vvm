import { ArrowLeft, ArrowRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type { ProjectNeighborLink } from '@/types/portfolio';
import type { PublicPortfolioSummary } from '@/types/public';

export function RelatedProjects({
    projects,
    previousProject,
    nextProject,
    isPreview = false,
}: {
    projects: PublicPortfolioSummary[];
    previousProject: ProjectNeighborLink | null;
    nextProject: ProjectNeighborLink | null;
    isPreview?: boolean;
}) {
    if (projects.length === 0 && !previousProject && !nextProject) {
        return null;
    }

    return (
        <PublicSection
            id="related-projects"
            theme="dark"
            spacing="lg"
            borderTop
        >
            {projects.length > 0 ? (
                <>
                    <SectionHeading
                        eyebrow="MORE SELECTED WORK"
                        heading="Related Projects"
                        description="Explore other approved projects across related disciplines and sectors."
                        theme="dark"
                        className="mb-12"
                    />
                    <PublicGrid
                        variant={
                            projects.length >= 3 ? 'three-col' : 'portfolio-two'
                        }
                    >
                        {projects.map((project, idx) => (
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
                </>
            ) : null}

            {(previousProject || nextProject) && !isPreview ? (
                <nav
                    aria-label="Adjacent portfolio projects"
                    className={
                        projects.length > 0
                            ? 'mt-14 grid grid-cols-1 gap-4 border-t border-white/10 pt-10 md:grid-cols-2'
                            : 'grid grid-cols-1 gap-4 md:grid-cols-2'
                    }
                >
                    <div>
                        {previousProject ? (
                            <PublicLink
                                href={previousProject.href}
                                available={true}
                                className="group flex h-full flex-col justify-between gap-2 rounded-md border border-white/12 bg-[#141414] p-6 transition-colors hover:border-gold/55"
                            >
                                <span className="inline-flex items-center gap-2 font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase">
                                    <ArrowLeft
                                        className="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5"
                                        aria-hidden="true"
                                    />
                                    <span>Previous Project</span>
                                </span>
                                <span className="font-display text-lg font-semibold text-ivory transition-colors group-hover:text-gold">
                                    {previousProject.title}
                                </span>
                            </PublicLink>
                        ) : null}
                    </div>

                    <div>
                        {nextProject ? (
                            <PublicLink
                                href={nextProject.href}
                                available={true}
                                className="group flex h-full flex-col justify-between gap-2 rounded-md border border-white/12 bg-[#141414] p-6 text-right transition-colors hover:border-gold/55"
                            >
                                <span className="inline-flex items-center justify-end gap-2 font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase">
                                    <span>Next Project</span>
                                    <ArrowRight
                                        className="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span className="font-display text-lg font-semibold text-ivory transition-colors group-hover:text-gold">
                                    {nextProject.title}
                                </span>
                            </PublicLink>
                        ) : null}
                    </div>
                </nav>
            ) : null}
        </PublicSection>
    );
}
