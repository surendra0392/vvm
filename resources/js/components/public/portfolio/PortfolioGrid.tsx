import { ChevronLeft, ChevronRight } from 'lucide-react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { cn } from '@/lib/utils';
import type { ContextualEnquiryCta } from '@/types/catalog';
import type { PortfolioPagination } from '@/types/portfolio';
import type { PublicPortfolioSummary } from '@/types/public';

export function PortfolioGrid({
    projects,
    pagination,
    totalPublicProjects,
    hasActiveFilters,
    contextualCta,
    onResetFilters,
    isPreview = false,
}: {
    projects: PublicPortfolioSummary[];
    pagination: PortfolioPagination;
    totalPublicProjects: number;
    hasActiveFilters: boolean;
    contextualCta: ContextualEnquiryCta;
    onResetFilters?: () => void;
    isPreview?: boolean;
}) {
    if (totalPublicProjects === 0) {
        return (
            <div className="rounded-md border border-gold/25 bg-[#141414]/90 p-8 text-center sm:p-12">
                <p className="mx-auto max-w-xl font-display text-lg font-medium text-ivory sm:text-xl">
                    Selected projects will be added as they become available for
                    public presentation.
                </p>
                <p className="mx-auto mt-3 max-w-xl font-sans text-sm leading-relaxed text-silver">
                    In the meantime, share your communication goals and our team
                    will discuss relevant capabilities and approaches.
                </p>
                <div className="mt-7 flex justify-center">
                    <PublicButton
                        href={contextualCta.href}
                        available={contextualCta.available !== false}
                        external={contextualCta.is_external}
                        variant="primary"
                        surface="dark"
                        showArrow
                    >
                        {contextualCta.label}
                    </PublicButton>
                </div>
            </div>
        );
    }

    if (hasActiveFilters && projects.length === 0) {
        return (
            <div className="rounded-md border border-white/12 bg-[#141414]/90 p-8 text-center sm:p-12">
                <p className="font-display text-lg font-medium text-ivory">
                    No projects match the selected filters.
                </p>
                <p className="mx-auto mt-2 max-w-lg font-sans text-sm text-silver">
                    Try clearing one or more criteria to explore our approved
                    portfolio collection.
                </p>
                <div className="mt-6 flex justify-center">
                    {onResetFilters ? (
                        <PublicButton
                            variant="outline"
                            surface="dark"
                            onClick={onResetFilters}
                        >
                            Clear Filters
                        </PublicButton>
                    ) : (
                        <PublicButton
                            href="/portfolio"
                            available={!isPreview}
                            variant="outline"
                            surface="dark"
                        >
                            Clear Filters
                        </PublicButton>
                    )}
                </div>
            </div>
        );
    }

    const numericLinks = pagination.links.filter(
        (link) =>
            !link.label.toLowerCase().includes('previous') &&
            !link.label.toLowerCase().includes('next') &&
            !link.label.includes('«') &&
            !link.label.includes('»'),
    );

    return (
        <div>
            <PublicGrid variant="portfolio-two">
                {projects.map((project, idx) => (
                    <ScrollReveal key={project.slug} delay={(idx % 2) * 0.05}>
                        <PortfolioCard
                            project={project}
                            available={
                                !isPreview && project.available !== false
                            }
                        />
                    </ScrollReveal>
                ))}
            </PublicGrid>

            {pagination.last_page > 1 && !isPreview ? (
                <nav
                    aria-label="Portfolio pagination"
                    className="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-white/10 pt-8"
                >
                    <p className="font-sans text-xs text-silver">
                        Showing {pagination.from ?? 0}–{pagination.to ?? 0} of{' '}
                        {pagination.total} projects
                    </p>

                    <div className="flex flex-wrap items-center gap-2">
                        <PublicLink
                            href={pagination.prev_page_url}
                            available={Boolean(pagination.prev_page_url)}
                            aria-label="Previous page"
                            className="inline-flex h-10 items-center gap-1 rounded-md border border-white/15 px-3 text-xs font-medium text-ivory transition-colors hover:border-gold hover:text-gold"
                        >
                            <ChevronLeft
                                className="h-4 w-4"
                                aria-hidden="true"
                            />
                            <span>Previous</span>
                        </PublicLink>

                        {numericLinks.map((link) => (
                            <PublicLink
                                key={link.label}
                                href={link.url}
                                available={Boolean(link.url)}
                                aria-current={link.active ? 'page' : undefined}
                                className={cn(
                                    'inline-flex h-10 min-w-10 items-center justify-center rounded-md border px-3 font-display text-xs font-semibold tabular-nums transition-colors',
                                    link.active
                                        ? 'border-gold bg-gold text-obsidian'
                                        : 'border-white/15 text-ivory hover:border-gold hover:text-gold',
                                )}
                            >
                                {link.label}
                            </PublicLink>
                        ))}

                        <PublicLink
                            href={pagination.next_page_url}
                            available={Boolean(pagination.next_page_url)}
                            aria-label="Next page"
                            className="inline-flex h-10 items-center gap-1 rounded-md border border-white/15 px-3 text-xs font-medium text-ivory transition-colors hover:border-gold hover:text-gold"
                        >
                            <span>Next</span>
                            <ChevronRight
                                className="h-4 w-4"
                                aria-hidden="true"
                            />
                        </PublicLink>
                    </div>
                </nav>
            ) : null}
        </div>
    );
}
