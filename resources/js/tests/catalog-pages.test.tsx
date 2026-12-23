import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { AboutComposition } from '@/components/public/about/AboutComposition';
import { IndustriesIndexComposition } from '@/components/public/industries/IndustriesIndexComposition';
import { IndustryDetailComposition } from '@/components/public/industries/IndustryDetailComposition';
import { PublicHeader } from '@/components/public/navigation/public-header';
import { ServiceDetailComposition } from '@/components/public/services/ServiceDetailComposition';
import { ServicesIndexComposition } from '@/components/public/services/ServicesIndexComposition';
import type {
    AboutPageData,
    IndustriesIndexData,
    IndustryDetailData,
    ServiceDetailData,
    ServicesIndexData,
} from '@/types/catalog';
import type {
    PublicIndustrySummary,
    PublicServiceSummary,
    PublicSiteData,
} from '@/types/public';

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
    router: { on: () => () => {} },
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    usePage: () => ({ props: {} }),
}));

const NINE_SERVICES: PublicServiceSummary[] = [
    {
        id: 1,
        name: 'Digital Marketing',
        slug: 'digital-marketing',
        destination_type: 'detail',
        href: '/services/digital-marketing',
        available: true,
    },
    {
        id: 2,
        name: 'Influencer Marketing',
        slug: 'influencer-marketing',
        destination_type: 'detail',
        href: '/services/influencer-marketing',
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
    {
        id: 4,
        name: 'Video Production & Content Creation',
        slug: 'video-production-content-creation',
        destination_type: 'detail',
        href: '/services/video-production-content-creation',
        available: true,
    },
    {
        id: 5,
        name: 'Creative Designing & Branding',
        slug: 'creative-designing-branding',
        destination_type: 'detail',
        href: '/services/creative-designing-branding',
        available: true,
    },
    {
        id: 6,
        name: 'Performance Marketing',
        slug: 'performance-marketing',
        destination_type: 'detail',
        href: '/services/performance-marketing',
        available: true,
    },
    {
        id: 7,
        name: 'Podcast & Media Production',
        slug: 'podcast-media-production',
        destination_type: 'detail',
        href: '/services/podcast-media-production',
        available: true,
    },
    {
        id: 8,
        name: 'Public Relations & Promotions',
        slug: 'public-relations-promotions',
        destination_type: 'detail',
        href: '/services/public-relations-promotions',
        available: true,
    },
    {
        id: 9,
        name: 'N-HOUSE PR & PUBLIC RELATIONS',
        slug: 'n-house-pr-public-relations',
        destination_type: 'detail',
        href: '/services/n-house-pr-public-relations',
        available: true,
    },
];

const SIX_INDUSTRIES: PublicIndustrySummary[] = [
    {
        id: 1,
        name: 'Film & Entertainment',
        slug: 'film-entertainment',
        href: '/industries/film-entertainment',
        available: true,
    },
    {
        id: 2,
        name: 'Real Estate',
        slug: 'real-estate',
        href: '/industries/real-estate',
        available: true,
    },
    {
        id: 3,
        name: 'Fashion & Lifestyle',
        slug: 'fashion-lifestyle',
        href: '/industries/fashion-lifestyle',
        available: true,
    },
    {
        id: 4,
        name: 'Food & Hospitality',
        slug: 'food-hospitality',
        href: '/industries/food-hospitality',
        available: true,
    },
    {
        id: 5,
        name: 'Corporate & Business',
        slug: 'corporate-business',
        href: '/industries/corporate-business',
        available: true,
    },
    {
        id: 6,
        name: 'Consumer Brands',
        slug: 'consumer-brands',
        href: '/industries/consumer-brands',
        available: true,
    },
];

const SITE_FIXTURE: PublicSiteData = {
    brand: {
        name: 'Visual Vibe Media',
        tagline: 'We Create. We Connect. We Make Brands Visible.',
        description: null,
        website_url: 'https://visualvibemedia.in/',
        copyright: '© 2026 Visual Vibe Media. All Rights Reserved.',
        logos: {
            primary: null,
            alternate: null,
            footer: null,
            light_surface_asset: null,
        },
        favicon: null,
    },
    contact: {
        email: 'info@visualvibemedia.in',
        phone: null,
        whatsapp: null,
        address: null,
        business_hours: null,
    },
    social: [],
    cta: {
        label: 'Start a Project',
        href: 'mailto:info@visualvibemedia.in',
        route_available: false,
        is_external: true,
    },
    navigation: {
        primary: [
            {
                key: 'home',
                label: 'Home',
                href: '/',
                route_name: 'public.home',
                available: true,
            },
            {
                key: 'about',
                label: 'About Us',
                href: '/about',
                route_name: 'public.about',
                available: true,
            },
            {
                key: 'services',
                label: 'Services',
                href: '/services',
                route_name: 'public.services.index',
                available: true,
                dropdown: 'services',
            },
            {
                key: 'industries',
                label: 'Industries',
                href: '/industries',
                route_name: 'public.industries.index',
                available: true,
                dropdown: 'industries',
            },
            {
                key: 'portfolio',
                label: 'Our Work',
                href: '/portfolio',
                route_name: 'public.portfolio.index',
                available: false,
            },
            {
                key: 'film-promotions',
                label: 'Film Promotions',
                href: '/film-promotions',
                route_name: 'public.film-promotions',
                available: false,
            },
            {
                key: 'contact',
                label: 'Contact',
                href: '/contact',
                route_name: 'public.contact.show',
                available: false,
            },
        ],
        services: NINE_SERVICES,
        industries: SIX_INDUSTRIES,
        footer_explore: [],
        footer_legal: [],
        routes_available: {
            services_index: true,
            industries_index: true,
            portfolio_index: false,
            film_promotions: false,
            contact: false,
        },
    },
    seo_defaults: {
        site_name: 'Visual Vibe Media',
        canonical_base: 'https://visualvibemedia.in',
        default_og_image: null,
    },
    route: {
        current_name: 'public.industries.show',
        current_path: '/industries/film-entertainment',
    },
    showcase_available: false,
};

describe('Phase 09L Public Catalog Components', () => {
    it('renders AboutComposition sections and omits empty social proof', () => {
        const aboutData: AboutPageData = {
            is_published: true,
            has_hero: true,
            page: { id: 2, title: 'About Us', slug: 'about' },
            breadcrumbs: [
                { label: 'Home', href: '/', available: true },
                { label: 'About Us', href: '/about', available: true },
            ],
            sections: [
                {
                    section_key: 'about-hero',
                    section_type: 'hero',
                    eyebrow: 'ABOUT VISUAL VIBE MEDIA',
                    heading: 'Creativity With Purpose.',
                },
                {
                    section_key: 'vision-mission',
                    section_type: 'mission_vision',
                    heading: 'Guided by Shared Vision',
                    items: [
                        {
                            item_type: 'feature',
                            subtitle: 'VISION',
                            title: 'Our Vision',
                            description: 'Make brands visible.',
                        },
                        {
                            item_type: 'feature',
                            subtitle: 'MISSION',
                            title: 'Our Mission',
                            description: 'Coordinated media solutions.',
                        },
                    ],
                },
                {
                    section_key: 'about-social-proof',
                    section_type: 'client_logos',
                    heading: 'Approved Collaborations',
                },
            ],
            services: NINE_SERVICES,
            clients: [],
            partners: [],
            testimonials: [],
            contextual_cta: {
                label: 'Start a Project',
                href: 'mailto:info@visualvibemedia.in',
                available: true,
                is_external: true,
            },
            seo: {
                title: 'About Visual Vibe Media',
                description: 'About',
                canonical: 'https://visualvibemedia.in/about',
            },
        };

        render(<AboutComposition about={aboutData} />);
        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'Creativity With Purpose.',
            }),
        ).toBeInTheDocument();
        expect(screen.getByText('Our Vision')).toBeInTheDocument();
        expect(
            screen.queryByText('Approved Collaborations'),
        ).not.toBeInTheDocument();
    });

    it('renders all 9 services including N-HOUSE PR & PUBLIC RELATIONS and supports discipline filtering', async () => {
        const user = userEvent.setup();
        const data: ServicesIndexData = {
            is_published: true,
            has_hero: true,
            page: { id: 3, title: 'Services', slug: 'services' },
            breadcrumbs: [
                { label: 'Home', href: '/', available: true },
                { label: 'Services', href: '/services', available: true },
            ],
            sections: [
                {
                    section_key: 'services-hero',
                    section_type: 'hero',
                    heading: 'Creative Solutions.',
                },
                {
                    section_key: 'services-catalog',
                    section_type: 'services_grid',
                    heading: 'Explore Our Nine Core Services',
                },
            ],
            services: NINE_SERVICES,
            industries: SIX_INDUSTRIES,
            portfolio: [],
            faqs: [],
            contextual_cta: {
                label: 'Discuss Your Requirements',
                href: 'mailto:info@visualvibemedia.in',
                available: true,
                is_external: true,
            },
            seo: {
                title: 'Services',
                description: 'Services',
                canonical: 'https://visualvibemedia.in/services',
            },
        };

        render(<ServicesIndexComposition data={data} />);
        expect(screen.getAllByRole('article')).toHaveLength(9);
        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'N-HOUSE PR & PUBLIC RELATIONS',
            }),
        ).toBeInTheDocument();

        await user.click(
            screen.getByRole('button', { name: 'Creative Media' }),
        );
        expect(screen.getAllByRole('article')).toHaveLength(3);
    });

    it('renders ServiceDetailComposition with breadcrumbs, FAQ toggle, related services, and empty portfolio omission', async () => {
        const user = userEvent.setup();
        const detail: ServiceDetailData = {
            service: {
                id: 9,
                name: 'N-HOUSE PR & PUBLIC RELATIONS',
                slug: 'n-house-pr-public-relations',
                eyebrow: 'INTEGRATED BRAND VOICE',
                hero_heading:
                    'Consistent Communication. A Connected Brand Voice.',
                short_description: 'Ongoing integrated PR support.',
                introduction: 'Connected framework.',
                description_nodes: [],
                template_key: 'communications-desk',
                canonical_path: '/services/n-house-pr-public-relations',
                media: {},
            },
            breadcrumbs: [
                { label: 'Home', href: '/', available: true },
                { label: 'Services', href: '/services', available: true },
                {
                    label: 'N-HOUSE PR & PUBLIC RELATIONS',
                    href: '/services/n-house-pr-public-relations',
                    available: true,
                },
            ],
            sections: [
                {
                    section_key: 'service-capabilities',
                    section_type: 'capabilities',
                    heading: 'Capabilities',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Brand Voice Stewardship',
                            description: 'Consistent voice.',
                        },
                    ],
                },
            ],
            industries: SIX_INDUSTRIES.slice(0, 2),
            related_services: NINE_SERVICES.slice(0, 2),
            portfolio_projects: [],
            faqs: [
                {
                    id: 1,
                    question: 'How does N-HOUSE PR differ?',
                    answer_nodes: [
                        {
                            type: 'p',
                            children: [
                                {
                                    type: 'text',
                                    text: 'Integrated ongoing voice.',
                                },
                            ],
                        },
                    ],
                },
            ],
            contextual_cta: {
                label: 'Discuss Integrated Support',
                href: 'mailto:info@visualvibemedia.in?subject=N-HOUSE%20PR',
                intended_href: '/contact?service=n-house-pr-public-relations',
                available: true,
                is_external: true,
            },
            seo: {
                title: 'N-HOUSE PR & PUBLIC RELATIONS | Visual Vibe Media',
                description: 'PR',
                canonical:
                    'https://visualvibemedia.in/services/n-house-pr-public-relations',
            },
        };

        render(<ServiceDetailComposition detail={detail} />);
        expect(
            screen.getByRole('heading', {
                level: 1,
                name: 'Consistent Communication. A Connected Brand Voice.',
            }),
        ).toBeInTheDocument();
        expect(
            screen.queryByText('Approved Case Highlights'),
        ).not.toBeInTheDocument();

        const faqBtn = screen.getByRole('button', {
            name: 'How does N-HOUSE PR differ?',
        });
        expect(faqBtn).toHaveAttribute('aria-expanded', 'true');
        await user.click(faqBtn);
        expect(faqBtn).toHaveAttribute('aria-expanded', 'false');
    });

    it('renders IndustriesIndexComposition, IndustryDetailComposition, and accurate Industries active nav on /industries/film-entertainment', () => {
        const indexData: IndustriesIndexData = {
            is_published: true,
            has_hero: true,
            page: { id: 4, title: 'Industries', slug: 'industries' },
            breadcrumbs: [
                { label: 'Home', href: '/', available: true },
                { label: 'Industries', href: '/industries', available: true },
            ],
            sections: [
                {
                    section_key: 'industries-hero',
                    section_type: 'hero',
                    heading: 'Different Industries.',
                },
                {
                    section_key: 'industries-catalog',
                    section_type: 'industries_grid',
                    heading: 'Six Core Sectors',
                },
            ],
            industries: SIX_INDUSTRIES,
            services: NINE_SERVICES,
            portfolio: [],
            faqs: [],
            contextual_cta: {
                label: 'Discuss Sector Goals',
                href: 'mailto:info@visualvibemedia.in',
                available: true,
                is_external: true,
            },
            seo: {
                title: 'Industries',
                description: 'Industries',
                canonical: 'https://visualvibemedia.in/industries',
            },
        };

        const { unmount } = render(
            <IndustriesIndexComposition data={indexData} />,
        );
        expect(screen.getAllByRole('article')).toHaveLength(6);
        unmount();

        const industryDetail: IndustryDetailData = {
            industry: {
                id: 1,
                name: 'Film & Entertainment',
                slug: 'film-entertainment',
                hero_heading: 'Connecting Entertainment With Its Audience.',
                description_nodes: [],
                canonical_path: '/industries/film-entertainment',
                media: {},
            },
            breadcrumbs: [
                { label: 'Home', href: '/', available: true },
                { label: 'Industries', href: '/industries', available: true },
                {
                    label: 'Film & Entertainment',
                    href: '/industries/film-entertainment',
                    available: true,
                },
            ],
            sections: [
                {
                    section_key: 'industry-challenges',
                    section_type: 'market_challenges',
                    heading: 'Key Communication Hurdles',
                    items: [
                        {
                            item_type: 'feature',
                            title: 'Pre-Release Awareness',
                            description: 'Stand out early.',
                        },
                    ],
                },
            ],
            services: NINE_SERVICES.slice(0, 3),
            portfolio_projects: [],
            faqs: [],
            contextual_cta: {
                label: 'Discuss Film & Entertainment Goals',
                href: 'mailto:info@visualvibemedia.in',
                intended_href: '/contact?industry=film-entertainment',
                available: true,
                is_external: true,
            },
            seo: {
                title: 'Film & Entertainment — Creative & Media Solutions | Visual Vibe Media',
                description: 'Entertainment',
                canonical:
                    'https://visualvibemedia.in/industries/film-entertainment',
            },
        };

        render(
            <div>
                <PublicHeader site={SITE_FIXTURE} contained />
                <IndustryDetailComposition detail={industryDetail} />
            </div>,
        );

        const nav = screen.getByRole('navigation', {
            name: 'Primary navigation',
        });
        expect(
            within(nav).getByRole('link', { name: 'Industries' }),
        ).toHaveAttribute('aria-current', 'page');
        expect(
            within(nav).getByRole('link', { name: 'Home' }),
        ).not.toHaveAttribute('aria-current', 'page');
        expect(screen.getByText('Pre-Release Awareness')).toBeInTheDocument();
    });
});
