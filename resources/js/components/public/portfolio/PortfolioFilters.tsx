import { router } from '@inertiajs/react';
import { Filter, RotateCcw, Search, SlidersHorizontal, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';
import type {
    PortfolioFilterOptions,
    PortfolioFilterState,
} from '@/types/portfolio';

export function buildPortfolioQuery(
    filters: PortfolioFilterState,
    page = 1,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};
    if (filters.category) query.category = filters.category;
    if (filters.service) query.service = filters.service;
    if (filters.industry) query.industry = filters.industry;
    if (filters.q.trim()) query.q = filters.q.trim();
    if (page > 1) query.page = page;
    return query;
}

export function PortfolioFilters({
    filters,
    options,
    resultCount,
    showSearch = true,
    isPreview = false,
    onNavigate,
    className,
}: {
    filters: PortfolioFilterState;
    options: PortfolioFilterOptions;
    resultCount: number;
    showSearch?: boolean;
    isPreview?: boolean;
    onNavigate?: (next: PortfolioFilterState) => void;
    className?: string;
}) {
    const [searchDraft, setSearchDraft] = useState(filters.q);
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        setSearchDraft(filters.q);
    }, [filters.q]);

    const hasCategories = options.categories.length > 0;
    const hasServices = options.services.length > 0;
    const hasIndustries = options.industries.length > 0;
    const hasActiveFilters = Boolean(
        filters.category || filters.service || filters.industry || filters.q,
    );

    if (!hasCategories && !hasServices && !hasIndustries && !hasActiveFilters) {
        return null;
    }

    const applyFilters = (next: PortfolioFilterState) => {
        if (onNavigate) {
            onNavigate(next);
            return;
        }
        if (isPreview) {
            return;
        }

        const query = buildPortfolioQuery(next, 1);
        router.get('/portfolio', query, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleReset = () => {
        setSearchDraft('');
        applyFilters({ category: '', service: '', industry: '', q: '' });
    };

    const activeLabels: Array<{
        key: keyof PortfolioFilterState;
        label: string;
    }> = [];

    if (filters.category) {
        const match = options.categories.find(
            (c) => c.slug === filters.category,
        );
        activeLabels.push({
            key: 'category',
            label: match ? match.name : filters.category,
        });
    }
    if (filters.service) {
        const match = options.services.find((s) => s.slug === filters.service);
        activeLabels.push({
            key: 'service',
            label: match ? match.name : filters.service,
        });
    }
    if (filters.industry) {
        const match = options.industries.find(
            (i) => i.slug === filters.industry,
        );
        activeLabels.push({
            key: 'industry',
            label: match ? match.name : filters.industry,
        });
    }
    if (filters.q) {
        activeLabels.push({ key: 'q', label: `"${filters.q}"` });
    }

    return (
        <div className={cn('space-y-5', className)}>
            <div className="flex flex-wrap items-center justify-between gap-3 md:hidden">
                <button
                    type="button"
                    aria-expanded={mobileOpen}
                    aria-controls="portfolio-filter-panel"
                    onClick={() => setMobileOpen((prev) => !prev)}
                    className="inline-flex min-h-11 items-center gap-2 rounded-md border border-gold/40 bg-obsidian px-4 py-2 font-sans text-xs font-semibold tracking-wider text-ivory uppercase transition-colors hover:border-gold hover:text-gold"
                >
                    <SlidersHorizontal
                        className="h-3.5 w-3.5 text-gold"
                        aria-hidden="true"
                    />
                    <span>
                        {mobileOpen ? 'Hide Filters' : 'Filter Projects'}
                    </span>
                    {activeLabels.length > 0 ? (
                        <span className="rounded-full bg-gold px-1.5 py-0.5 text-[10px] text-obsidian">
                            {activeLabels.length}
                        </span>
                    ) : null}
                </button>

                <span className="font-sans text-xs text-silver">
                    {resultCount} {resultCount === 1 ? 'project' : 'projects'}
                </span>
            </div>

            <div
                id="portfolio-filter-panel"
                className={cn(
                    'space-y-5 rounded-md border border-white/10 bg-[#141414]/85 p-5 sm:p-6',
                    mobileOpen ? 'block' : 'hidden md:block',
                )}
            >
                {hasCategories ? (
                    <div
                        role="group"
                        aria-label="Filter by category"
                        className="flex flex-wrap items-center gap-2"
                    >
                        <button
                            type="button"
                            aria-pressed={!filters.category}
                            onClick={() =>
                                applyFilters({ ...filters, category: '' })
                            }
                            className={cn(
                                'min-h-10 rounded-full border px-4 py-2 font-sans text-xs font-semibold transition-colors',
                                !filters.category
                                    ? 'border-gold bg-gold text-obsidian'
                                    : 'border-white/15 bg-obsidian text-ivory hover:border-gold/55 hover:text-gold',
                            )}
                        >
                            All Work
                        </button>

                        {options.categories.map((cat) => {
                            const active = filters.category === cat.slug;
                            return (
                                <button
                                    key={cat.slug}
                                    type="button"
                                    aria-pressed={active}
                                    onClick={() =>
                                        applyFilters({
                                            ...filters,
                                            category: active ? '' : cat.slug,
                                        })
                                    }
                                    className={cn(
                                        'inline-flex min-h-10 items-center gap-2 rounded-full border px-4 py-2 font-sans text-xs font-semibold transition-colors',
                                        active
                                            ? 'border-gold bg-gold text-obsidian'
                                            : 'border-white/15 bg-obsidian text-ivory hover:border-gold/55 hover:text-gold',
                                    )}
                                >
                                    <span>{cat.name}</span>
                                    <span
                                        className={cn(
                                            'font-display text-[11px] tabular-nums',
                                            active
                                                ? 'text-obsidian/75'
                                                : 'text-silver',
                                        )}
                                    >
                                        {cat.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                ) : null}

                <div className="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                    {hasServices ? (
                        <div className="md:col-span-4">
                            <label
                                htmlFor="portfolio-service-filter"
                                className="mb-1.5 block font-display text-[11px] font-semibold tracking-[0.14em] text-silver uppercase"
                            >
                                Service Discipline
                            </label>
                            <select
                                id="portfolio-service-filter"
                                value={filters.service}
                                onChange={(e) =>
                                    applyFilters({
                                        ...filters,
                                        service: e.target.value,
                                    })
                                }
                                className="h-11 w-full rounded-md border border-white/15 bg-obsidian px-3 font-sans text-sm text-ivory focus-visible:border-gold focus-visible:outline-none"
                            >
                                <option value="">All Services</option>
                                {options.services.map((service) => (
                                    <option
                                        key={service.slug}
                                        value={service.slug}
                                    >
                                        {service.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    ) : null}

                    {hasIndustries ? (
                        <div className="md:col-span-4">
                            <label
                                htmlFor="portfolio-industry-filter"
                                className="mb-1.5 block font-display text-[11px] font-semibold tracking-[0.14em] text-silver uppercase"
                            >
                                Industry Sector
                            </label>
                            <select
                                id="portfolio-industry-filter"
                                value={filters.industry}
                                onChange={(e) =>
                                    applyFilters({
                                        ...filters,
                                        industry: e.target.value,
                                    })
                                }
                                className="h-11 w-full rounded-md border border-white/15 bg-obsidian px-3 font-sans text-sm text-ivory focus-visible:border-gold focus-visible:outline-none"
                            >
                                <option value="">All Industries</option>
                                {options.industries.map((industry) => (
                                    <option
                                        key={industry.slug}
                                        value={industry.slug}
                                    >
                                        {industry.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    ) : null}

                    {showSearch ? (
                        <form
                            role="search"
                            onSubmit={(e) => {
                                e.preventDefault();
                                applyFilters({
                                    ...filters,
                                    q: searchDraft.trim(),
                                });
                            }}
                            className={cn(
                                'flex gap-2',
                                hasServices || hasIndustries
                                    ? 'md:col-span-4'
                                    : 'md:col-span-6',
                            )}
                        >
                            <div className="flex-1">
                                <label
                                    htmlFor="portfolio-search-input"
                                    className="mb-1.5 block font-display text-[11px] font-semibold tracking-[0.14em] text-silver uppercase"
                                >
                                    Keyword Search
                                </label>
                                <div className="relative">
                                    <Search
                                        className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-silver"
                                        aria-hidden="true"
                                    />
                                    <input
                                        id="portfolio-search-input"
                                        type="search"
                                        value={searchDraft}
                                        onChange={(e) =>
                                            setSearchDraft(e.target.value)
                                        }
                                        placeholder="Search project titles..."
                                        maxLength={100}
                                        className="h-11 w-full rounded-md border border-white/15 bg-obsidian pr-3 pl-9 font-sans text-sm text-ivory placeholder:text-silver/60 focus-visible:border-gold focus-visible:outline-none"
                                    />
                                </div>
                            </div>
                            <button
                                type="submit"
                                className="mt-auto inline-flex h-11 shrink-0 items-center justify-center rounded-md border border-gold/45 bg-obsidian px-4 font-sans text-xs font-semibold text-gold transition-colors hover:bg-gold hover:text-obsidian"
                            >
                                Search
                            </button>
                        </form>
                    ) : null}
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-4">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 font-sans text-xs text-silver">
                            <Filter
                                className="h-3.5 w-3.5 text-gold"
                                aria-hidden="true"
                            />
                            <span>
                                {resultCount}{' '}
                                {resultCount === 1
                                    ? 'matching project'
                                    : 'matching projects'}
                            </span>
                        </span>

                        {activeLabels.map((chip) => (
                            <button
                                key={chip.key}
                                type="button"
                                onClick={() => {
                                    if (chip.key === 'q') setSearchDraft('');
                                    applyFilters({
                                        ...filters,
                                        [chip.key]: '',
                                    });
                                }}
                                aria-label={`Remove filter ${chip.label}`}
                                className="inline-flex items-center gap-1.5 rounded-sm border border-gold/35 bg-obsidian px-2.5 py-1 text-xs text-champagne transition-colors hover:border-gold hover:text-gold"
                            >
                                <span>{chip.label}</span>
                                <X className="h-3 w-3" aria-hidden="true" />
                            </button>
                        ))}
                    </div>

                    {hasActiveFilters ? (
                        <button
                            type="button"
                            onClick={handleReset}
                            className="inline-flex min-h-9 items-center gap-1.5 rounded-md border border-white/15 px-3 py-1.5 font-sans text-xs font-medium text-ivory transition-colors hover:border-gold hover:text-gold"
                        >
                            <RotateCcw
                                className="h-3.5 w-3.5"
                                aria-hidden="true"
                            />
                            <span>Clear Filters</span>
                        </button>
                    ) : null}
                </div>
            </div>
        </div>
    );
}
