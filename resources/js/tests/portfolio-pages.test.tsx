import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { PortfolioIndexComposition } from '@/components/public/portfolio/PortfolioIndexComposition';
import { PortfolioProjectDetailComposition } from '@/components/public/portfolio/PortfolioProjectDetailComposition';
import { ProjectGallery } from '@/components/public/portfolio/ProjectGallery';
import type {
    PortfolioIndexData,
    PortfolioProjectDetailData,
    ProjectGalleryItem,
} from '@/types/portfolio';

const routerGetMock = vi.fn();

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...rest
    }: AnchorHTMLAttributes<HTMLAnchorElement> & { href: string }) => (
        <a href={href} {...rest}>
            {children}
        </a>
    ),
    router: {
        get: (...args: unknown[]) => routerGetMock(...args),
        on: () => () => {},
    },
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    usePage: () => ({ props: {} }),
}));

const EMPTY_INDEX: PortfolioIndexData = {
    is_published: false,
    has_hero: false,
    page: null,
    breadcrumbs: [
        { label: 'Home', href: '/', available: true },
        { label: 'Our Work', href: '/portfolio', available: true },
    ],
    sections: [],
    filters: { category: '', service: '', industry: '', q: '' },
    has_active_filters: false,
    filter_options: { categories: [], services: [], industries: [] },
    total_public_projects: 0,
    featured_projects: [],
    featured_case_studies: [],
    projects: [],
    pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 9,
        total: 0,
        from: null,
        to: null,
        prev_page_url: null,
        next_page_url: null,
        links: [],
    },
    showreel: null,
    clients: [],
    partners: [],
    contextual_cta: {
        label: 'Start a Project',
        href: 'mailto:info@visualvibemedia.in',
        intended_href: '/contact',
        is_external: true,
        available: true,
    },
    seo: {
        title: 'Our Work — Visual Vibe Media',
        description: '',
        canonical: 'https://visualvibemedia.in/portfolio',
        og_title: 'Our Work',
        og_description: '',
        og_image: null,
        robots_index: false,
        robots_follow: false,
    },
};

const POPULATED_DETAIL: PortfolioProjectDetailData = {
    is_preview: false,
    has_hero: true,
    hero_variant: 'cinematic',
    project: {
        id: 10,
        title: 'Monolith Film Campaign',
        slug: 'monolith-film-campaign',
        project_type: 'integrated-campaign',
        short_description:
            'Coordinated entertainment release and branding system.',
        overview_nodes: [
            {
                type: 'p',
                children: [
                    { type: 'text', text: 'Structured overview body copy.' },
                ],
            },
        ],
        client_name: 'Studio One',
        client: { name: 'Studio One', slug: 'studio-one' },
        location: 'Mumbai',
        year: '2026',
        is_featured: true,
        canonical_path: '/portfolio/monolith-film-campaign',
        categories: [{ name: 'Branding', slug: 'branding' }],
        media: {},
        hero_media: {
            id: 1,
            src: '/storage/hero.webp',
            alt: 'Monolith hero frame',
            width: 1600,
            height: 900,
            aspect_ratio: 1.7778,
        },
    },
    information: {
        client_name: 'Studio One',
        categories: ['Branding'],
        industries: ['Film & Entertainment'],
        services: ['N-HOUSE PR & PUBLIC RELATIONS'],
        year: '2026',
        duration: '2026-01-01 — 2026-03-01',
        location: 'Mumbai',
    },
    case_study: {
        challenge_nodes: [
            {
                type: 'p',
                children: [
                    { type: 'text', text: 'Distinct audience positioning.' },
                ],
            },
        ],
        objectives_nodes: [],
        strategy_nodes: [
            {
                type: 'p',
                children: [
                    {
                        type: 'text',
                        text: 'Editorial trailer and press cadence.',
                    },
                ],
            },
        ],
        execution_nodes: [],
        outcomes_nodes: [],
        conclusion_nodes: [],
        sections: [],
        media: {},
    },
    deliverables: [
        {
            title: 'Key Art System',
            category: 'Branding',
            description: 'Theatrical poster and social key visuals.',
            body_nodes: [],
        },
    ],
    gallery: [
        {
            media: {
                id: 21,
                src: '/storage/gallery-1.webp',
                variants: {
                    card: '/storage/gallery-1-card.webp',
                    hero: '/storage/gallery-1-hero.webp',
                },
                alt: 'Primary poster frame',
                width: 900,
                height: 1200,
                aspect_ratio: 0.75,
            },
            caption: 'Vertical poster composition',
            credit: 'Visual Vibe Studio',
            collection: 'gallery',
            fit: 'contain',
        },
        {
            media: {
                id: 22,
                src: '/storage/gallery-2.webp',
                variants: {
                    card: '/storage/gallery-2-card.webp',
                    hero: '/storage/gallery-2-hero.webp',
                },
                alt: 'Campaign billboard showcase',
                width: 1600,
                height: 900,
                aspect_ratio: 1.7778,
            },
            caption: 'Out-of-home campaign unit',
            collection: 'gallery',
            fit: 'cover',
        },
    ],
    videos: [
        {
            title: 'Campaign Teaser',
            source: {
                provider: 'youtube',
                url: 'https://youtu.be/dQw4w9WgXcQ',
            },
            poster: {
                id: 30,
                src: '/storage/poster.webp',
                alt: 'Teaser poster',
            },
        },
    ],
    metrics: [
        {
            label: 'Verified Media Coverage',
            display_value: '24',
            unit: 'Features',
            measurement_period: 'Release Month',
        },
    ],
    testimonials: [],
    film_campaigns: [],
    related_services: [
        {
            id: 9,
            name: 'N-HOUSE PR & PUBLIC RELATIONS',
            slug: 'n-house-pr-public-relations',
            destination_type: 'detail',
            href: '/services/n-house-pr-public-relations',
            available: true,
        },
        {
            id: 3,
            name: 'Film & Entertainment Promotions',
            slug: 'film-entertainment-promotions',
            destination_type: 'dedicated_page',
            href: '/film-promotions',
            available: false,
        },
    ],
    related_industries: [],
    related_projects: [],
    previous_project: null,
    next_project: null,
    breadcrumbs: [
        { label: 'Home', href: '/', available: true },
        { label: 'Our Work', href: '/portfolio', available: true },
        {
            label: 'Monolith Film Campaign',
            href: '/portfolio/monolith-film-campaign',
            available: true,
        },
    ],
    contextual_cta: {
        label: 'Discuss a Similar Project',
        href: 'mailto:info@visualvibemedia.in?subject=Project%20Enquiry',
        intended_href: '/contact?project=monolith-film-campaign',
        is_external: true,
        available: true,
    },
    seo: {
        title: 'Monolith Film Campaign | Our Work | Visual Vibe Media',
        description: '',
        canonical:
            'https://visualvibemedia.in/portfolio/monolith-film-campaign',
        og_title: 'Monolith Film Campaign',
        og_description: '',
        og_image: null,
        robots_index: true,
        robots_follow: true,
    },
};

describe('Phase 09M Portfolio & Case Study Components', () => {
    it('renders honest empty state when zero genuine public projects exist', () => {
        render(<PortfolioIndexComposition data={EMPTY_INDEX} />);

        expect(
            screen.getByRole('heading', { level: 1, name: /Our Work/i }),
        ).toBeInTheDocument();
        expect(
            screen.getByText(
                /Selected projects will be added as they become available/i,
            ),
        ).toBeInTheDocument();
        expect(
            screen.queryByRole('group', { name: /Filter by category/i }),
        ).not.toBeInTheDocument();
    });

    it('renders filters, triggers shareable filter navigation, and handles filtered empty state reset', async () => {
        const user = userEvent.setup();
        routerGetMock.mockClear();

        const data: PortfolioIndexData = {
            ...EMPTY_INDEX,
            is_published: true,
            total_public_projects: 4,
            has_active_filters: true,
            filters: { category: 'branding', service: '', industry: '', q: '' },
            filter_options: {
                categories: [{ name: 'Branding', slug: 'branding', count: 2 }],
                services: [
                    {
                        name: 'N-HOUSE PR & PUBLIC RELATIONS',
                        slug: 'n-house-pr-public-relations',
                    },
                ],
                industries: [{ name: 'Real Estate', slug: 'real-estate' }],
            },
            sections: [
                {
                    section_key: 'portfolio-hero',
                    section_type: 'hero',
                    heading: 'Ideas Brought to Life.',
                    eyebrow: 'OUR WORK',
                    theme_variant: 'dark',
                    items: [],
                },
            ],
        };

        render(<PortfolioIndexComposition data={data} />);

        expect(
            screen.getByText(/No projects match the selected filters/i),
        ).toBeInTheDocument();
        await user.click(
            screen.getAllByRole('button', { name: /Clear Filters/i })[0],
        );
        expect(routerGetMock).toHaveBeenCalledWith(
            '/portfolio',
            {},
            { preserveState: true, preserveScroll: true },
        );
    });

    it('opens ProjectGallery lightbox, navigates Next/Previous, and restores focus on Escape', async () => {
        const user = userEvent.setup();
        const items: ProjectGalleryItem[] = POPULATED_DETAIL.gallery;

        render(
            <ProjectGallery
                items={items}
                projectTitle="Monolith Film Campaign"
            />,
        );

        const firstTrigger = screen.getByRole('button', {
            name: /Inspect gallery item 1/i,
        });
        await user.click(firstTrigger);

        const dialog = screen.getByRole('dialog', {
            name: /Monolith Film Campaign image viewer/i,
        });
        expect(within(dialog).getByText('01 / 02')).toBeInTheDocument();
        expect(
            within(dialog).getByText(/Vertical poster composition/i),
        ).toBeInTheDocument();

        await user.click(
            within(dialog).getByRole('button', { name: /Next image/i }),
        );
        expect(within(dialog).getByText('02 / 02')).toBeInTheDocument();
        expect(
            within(dialog).getByText(/Out-of-home campaign unit/i),
        ).toBeInTheDocument();

        await user.keyboard('{Escape}');
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        expect(document.activeElement).toBe(firstTrigger);
    });

    it('renders case study chapters, deliverables, verified metrics, video control, and N-HOUSE PR / Film Promotions boundaries while omitting empty testimonials', () => {
        render(<PortfolioProjectDetailComposition detail={POPULATED_DETAIL} />);

        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'Monolith Film Campaign',
            }),
        ).toBeInTheDocument();
        expect(screen.getByText('Key Art System')).toBeInTheDocument();
        expect(screen.getByText('24')).toBeInTheDocument();
        expect(screen.getByText('Verified Media Coverage')).toBeInTheDocument();
        expect(
            screen.getByRole('button', {
                name: /Play video: Campaign Teaser/i,
            }),
        ).toBeInTheDocument();
        expect(
            screen.getAllByText('N-HOUSE PR & PUBLIC RELATIONS').length,
        ).toBeGreaterThanOrEqual(2);
        expect(screen.queryByText('Approved Feedback')).not.toBeInTheDocument();
    });
});
