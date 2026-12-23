import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { FilmPromotionsComposition } from '@/components/public/film-promotions/FilmPromotionsComposition';
import type {
    FilmPromotionsPageData,
    PublicFilmCampaignDetail,
} from '@/types/film-promotions';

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
        get: vi.fn(),
        on: () => () => {},
    },
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    usePage: () => ({ props: {} }),
}));

const BASE_DATA: FilmPromotionsPageData = {
    is_published: false,
    is_preview: false,
    has_hero: false,
    page: null,
    breadcrumbs: [
        { label: 'Home', href: '/', available: true },
        { label: 'Film Promotions', href: '/film-promotions', available: true },
    ],
    service: {
        id: 3,
        name: 'Film & Entertainment Promotions',
        slug: 'film-entertainment-promotions',
        short_description:
            'Strategic film publicity, release-lifecycle campaigns, premiere visibility and entertainment audience engagement.',
        destination_type: 'dedicated_page',
        href: '/film-promotions',
        available: true,
    },
    film_industry: {
        id: 1,
        name: 'Film & Entertainment',
        slug: 'film-entertainment',
        short_description: 'Entertainment sector communication.',
        href: '/industries/film-entertainment',
        available: true,
    },
    sections: [],
    related_services: [
        {
            id: 9,
            name: 'N-HOUSE PR & PUBLIC RELATIONS',
            slug: 'n-house-pr-public-relations',
            short_description: 'Public relations communications.',
            destination_type: 'detail',
            href: '/services/n-house-pr-public-relations',
            available: true,
        },
    ],
    featured_campaigns: [],
    collaborations: [],
    media_coverage: [],
    related_projects: [],
    faqs: [],
    contextual_cta: {
        label: 'Discuss Your Film Campaign',
        href: 'mailto:info@visualvibemedia.in?subject=Film%20Enquiry',
        intended_href:
            '/contact?type=film_promotion&service=film-entertainment-promotions',
        is_external: true,
        available: true,
    },
    seo: {
        title: 'Film & Entertainment Promotions | Visual Vibe Media',
        description: 'Film promotions.',
        canonical: 'https://visualvibemedia.in/film-promotions',
        og_title: 'Film & Entertainment Promotions',
        og_description: '',
        og_image: null,
        robots_index: false,
        robots_follow: false,
    },
};

const POPULATED_CAMPAIGN: PublicFilmCampaignDetail = {
    id: 42,
    title: 'Horizon Premiere Campaign',
    slug: 'horizon-premiere',
    film_title: 'Golden Horizon',
    production_house: 'Horizon Pictures Studio',
    language: 'Hindi',
    genre: 'Drama',
    release_date: '2026-12-25',
    stage_label: 'Pre-Release',
    short_description: 'Coordinated pre-release through post-release rollout.',
    href: '/portfolio/golden-horizon-case',
    portfolio_slug: 'golden-horizon-case',
    portfolio_href: '/portfolio/golden-horizon-case',
    has_case_study: true,
    available: true,
    campaign_overview_nodes: [
        {
            type: 'paragraph',
            children: [
                { type: 'text', text: 'Full strategic campaign overview.' },
            ],
        },
    ],
    is_featured: true,
    poster_media: {
        id: 101,
        src: '/storage/media/101/conversions/poster-card.webp',
        width: 900,
        height: 1200,
        aspect_ratio: 0.75,
        alt: 'Golden Horizon Official Poster',
    },
    gallery: [
        {
            media: {
                id: 102,
                src: '/storage/media/102/conversions/still-hero.webp',
                width: 1448,
                height: 1086,
                aspect_ratio: 1.33,
                alt: 'Premiere Stage Still',
            },
            caption: 'Premiere press photo',
            collection: 'gallery',
            fit: 'cover',
        },
    ],
    video: {
        title: 'Official Theatrical Trailer',
        caption: 'Click-to-play preview',
        source: {
            provider: 'youtube',
            url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        },
        poster: {
            id: 103,
            src: '/storage/media/103/conversions/thumb-hero.webp',
            width: 1280,
            height: 720,
            aspect_ratio: 1.77,
            alt: 'Trailer poster',
        },
    },
    stages: [
        {
            stage_type: 'pre_release',
            title: 'Pre-Release Marketing',
            description: 'Teaser and trailer build-up.',
        },
        {
            stage_type: 'theatrical_release',
            title: 'Theatrical Release Promotions',
            description: 'Opening week momentum.',
        },
        {
            stage_type: 'post_release',
            title: 'Post-Release Marketing',
            description: 'Sustained interviews and recap.',
        },
    ],
    collaborations: [],
    media_coverage: [],
    public_activities: [],
    metrics: [
        {
            label: 'Verified Campaign Assets',
            display_value: '24',
            unit: 'Deliverables',
            measurement_period: 'Q4 2026',
        },
    ],
    services: [
        {
            id: 9,
            name: 'N-HOUSE PR & PUBLIC RELATIONS',
            slug: 'n-house-pr-public-relations',
            destination_type: 'detail',
            href: '/services/n-house-pr-public-relations',
            available: true,
        },
    ],
};

describe('Film & Entertainment Promotions Components', () => {
    it('renders launch fallback safely without fake campaigns when CMS page is still draft', () => {
        render(<FilmPromotionsComposition data={BASE_DATA} />);

        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(
            'Every Story Deserves an Audience.',
        );
        expect(
            screen.getByText('N-HOUSE PR & PUBLIC RELATIONS'),
        ).toBeInTheDocument();
        expect(
            screen.queryByText('FEATURED FILM CAMPAIGNS'),
        ).not.toBeInTheDocument();
        expect(
            screen.getAllByRole('link', {
                name: /Discuss Your Film Campaign/i,
            })[0],
        ).toHaveAttribute(
            'href',
            expect.stringMatching(/^mailto:info@visualvibemedia\.in/),
        );
    });

    it('renders all 12 editorial sections, lifecycle anchors, meme marketing, empty campaign omission, and FAQ interactions cleanly', async () => {
        const user = userEvent.setup();

        const publishedData: FilmPromotionsPageData = {
            ...BASE_DATA,
            is_published: true,
            has_hero: true,
            sections: [
                {
                    section_key: 'film-promotions-hero',
                    section_type: 'hero',
                    eyebrow: 'FILM & ENTERTAINMENT PROMOTIONS',
                    heading: 'Every Story Deserves',
                    subheading:
                        'PRE-RELEASE · THEATRICAL RELEASE · POST-RELEASE',
                    description: 'Coordinated film campaigns.',
                    config: {
                        highlighted_phrase: 'an Audience.',
                        secondary_cta: {
                            label: 'Explore Our Approach',
                            href: '/film-promotions#film-lifecycle-overview',
                            available: true,
                        },
                    },
                    items: [
                        { item_type: 'cta', cta: BASE_DATA.contextual_cta },
                    ],
                },
                {
                    section_key: 'film-marketing-introduction',
                    section_type: 'introduction',
                    heading: 'Beyond the Screen.',
                    description: 'Narrative intro.',
                },
                {
                    section_key: 'film-lifecycle-overview',
                    section_type: 'film_promotion_lifecycle',
                    heading: 'Three Stages.',
                    items: [
                        {
                            item_type: 'step',
                            title: 'Pre-Release Marketing',
                            subtitle: '01',
                            config: {
                                stage_key: 'pre_release',
                                stage_number: '01',
                            },
                        },
                        {
                            item_type: 'step',
                            title: 'Theatrical Release Promotions',
                            subtitle: '02',
                            config: {
                                stage_key: 'theatrical_release',
                                stage_number: '02',
                            },
                        },
                        {
                            item_type: 'step',
                            title: 'Post-Release Marketing',
                            subtitle: '03',
                            config: {
                                stage_key: 'post_release',
                                stage_number: '03',
                            },
                        },
                    ],
                },
                {
                    section_key: 'stage-pre-release',
                    section_type: 'image_text',
                    layout_variant: 'pre-release',
                    heading: 'Build Anticipation.',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Teaser & trailer promotions',
                            subtitle: 'Capability',
                        },
                        {
                            item_type: 'text',
                            title: 'Promotional calendar',
                            subtitle: 'Deliverable',
                        },
                    ],
                },
                {
                    section_key: 'stage-theatrical-release',
                    section_type: 'image_text',
                    layout_variant: 'theatrical',
                    heading: 'Amplify Visibility.',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Release-day digital promotions',
                            subtitle: 'Release Activity',
                        },
                    ],
                },
                {
                    section_key: 'stage-post-release',
                    section_type: 'image_text',
                    layout_variant: 'post-release',
                    heading: 'Sustain the Momentum.',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Media interviews',
                            subtitle: 'Sustained Promotion',
                        },
                    ],
                },
                {
                    section_key: 'celebrity-influencer-collaborations',
                    section_type: 'capabilities',
                    heading: 'The Right Voices.',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Celebrity planning',
                            subtitle: 'Talent & Creators',
                        },
                        {
                            item_type: 'feature',
                            title: 'Film-related meme concepts',
                            subtitle: 'Meme Marketing',
                            description: 'Culturally relevant humor.',
                        },
                    ],
                },
                {
                    section_key: 'film-media-publicity',
                    section_type: 'image_text',
                    heading: 'Stories That Travel',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Press meet coordination',
                            subtitle: 'Publicity',
                        },
                    ],
                },
                {
                    section_key: 'integrated-film-services',
                    section_type: 'services_grid',
                    heading: 'Strategy. Creativity. Media.',
                },
                {
                    section_key: 'featured-film-campaigns',
                    section_type: 'portfolio_showcase',
                    heading: 'Campaigns Built for',
                },
                {
                    section_key: 'film-promotion-faqs',
                    section_type: 'faqs',
                    heading: 'Questions Around',
                },
                {
                    section_key: 'film-campaign-cta',
                    section_type: 'cta',
                    heading: 'Your Film. Your Story.',
                },
            ],
            faqs: [
                {
                    id: 1,
                    question:
                        'What stages of film promotion can Visual Vibe Media support?',
                    answer_nodes: [
                        {
                            type: 'paragraph',
                            children: [
                                {
                                    type: 'text',
                                    text: 'Pre-release, theatrical release and post-release support.',
                                },
                            ],
                        },
                    ],
                },
                {
                    id: 2,
                    question: 'Can you support teaser and trailer promotions?',
                    answer_nodes: [
                        {
                            type: 'paragraph',
                            children: [
                                {
                                    type: 'text',
                                    text: 'Teaser and trailer campaign communication.',
                                },
                            ],
                        },
                    ],
                },
            ],
        };

        render(<FilmPromotionsComposition data={publishedData} />);

        // Lifecycle anchor jumps present.
        expect(
            screen.getAllByRole('link', {
                name: /View Stage Capabilities/i,
            })[0],
        ).toHaveAttribute('href', '#stage-pre-release');
        expect(
            screen.getByText('Meme Marketing & Digital Culture'),
        ).toBeInTheDocument();
        expect(
            screen.getByText('N-HOUSE PR & PUBLIC RELATIONS'),
        ).toBeInTheDocument();
        // Empty campaign section omitted cleanly.
        expect(
            screen.queryByText('FEATURED FILM CAMPAIGNS'),
        ).not.toBeInTheDocument();

        // FAQ Accordion: item 0 starts open; clicking item 1 opens item 1 cleanly.
        const faqTrigger1 = screen.getByRole('button', {
            name: /What stages of film promotion can Visual Vibe Media support\?/i,
        });
        const faqTrigger2 = screen.getByRole('button', {
            name: /Can you support teaser and trailer promotions\?/i,
        });
        expect(faqTrigger1).toHaveAttribute('aria-expanded', 'true');
        expect(faqTrigger2).toHaveAttribute('aria-expanded', 'false');

        await user.click(faqTrigger2);
        expect(faqTrigger2).toHaveAttribute('aria-expanded', 'true');
        expect(
            screen.getByText('Teaser and trailer campaign communication.'),
        ).toBeVisible();
    });

    it('renders populated film campaign showcase with expandable gallery lightbox, click-to-play video, verified metrics, collaborations, and coverage', async () => {
        const user = userEvent.setup();

        const campaignData: FilmPromotionsPageData = {
            ...BASE_DATA,
            is_published: true,
            has_hero: true,
            sections: [
                {
                    section_key: 'celebrity-influencer-collaborations',
                    section_type: 'capabilities',
                    heading: 'The Right Voices.',
                },
                {
                    section_key: 'film-media-publicity',
                    section_type: 'image_text',
                    heading: 'Stories That Travel',
                },
                {
                    section_key: 'featured-film-campaigns',
                    section_type: 'portfolio_showcase',
                    heading: 'Campaigns Built for',
                },
            ],
            featured_campaigns: [POPULATED_CAMPAIGN],
            collaborations: [
                {
                    id: 501,
                    title: 'Lead Cast Creator Roundtable',
                    role: 'Celebrity Collaboration',
                    activity_type: 'celebrity_collaboration',
                    film_title: 'Golden Horizon',
                    campaign_slug: 'horizon-premiere',
                    external_url: 'https://example.com/collab',
                },
            ],
            media_coverage: [
                {
                    id: 601,
                    title: 'National Premiere Press Meet',
                    coverage_type: 'press_meet',
                    coverage_kind: 'Press Coverage',
                    film_title: 'Golden Horizon',
                    campaign_slug: 'horizon-premiere',
                    published_date: '2026-12-20',
                },
            ],
        };

        render(<FilmPromotionsComposition data={campaignData} />);

        expect(screen.getByText('Golden Horizon')).toBeInTheDocument();
        expect(
            screen.getByText('Production: Horizon Pictures Studio'),
        ).toBeInTheDocument();
        expect(
            screen.getByText('Lead Cast Creator Roundtable'),
        ).toBeInTheDocument();
        expect(
            screen.getByText('National Premiere Press Meet'),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: /View Full Case Study/i }),
        ).toHaveAttribute('href', '/portfolio/golden-horizon-case');

        // Expand inline details -> verify gallery lightbox + video button + verified metric.
        await user.click(
            screen.getByRole('button', { name: /Inspect Campaign Details/i }),
        );
        expect(
            screen.getByText('Verified Campaign Assets'),
        ).toBeInTheDocument();

        const playBtn = screen.getByRole('button', {
            name: /Play video: Official Theatrical Trailer/i,
        });
        expect(playBtn).toBeInTheDocument();

        const galleryBtn = screen.getByRole('button', {
            name: /Inspect campaign image 1/i,
        });
        await user.click(galleryBtn);

        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByText('01 / 01')).toBeInTheDocument();
        await user.keyboard('{Escape}');
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });
});
