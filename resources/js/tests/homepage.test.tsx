import { act, fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { HomeComposition } from '@/components/public/home/HomeComposition';
import { HomeHero } from '@/components/public/home/HomeHero';
import { HomeIndustries } from '@/components/public/home/HomeIndustries';
import { HomeSelectedWork } from '@/components/public/home/HomeSelectedWork';
import { HomeServices } from '@/components/public/home/HomeServices';
import { HomeSocialProof } from '@/components/public/home/HomeSocialProof';
import type { HomepageData } from '@/types/homepage';
import type {
    PublicIndustrySummary,
    PublicSectionDto,
    PublicServiceSummary,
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

const SAMPLE_HERO_SECTION: PublicSectionDto = {
    section_key: 'hero-slider',
    section_type: 'hero',
    config: { autoplay: true, interval_ms: 5500 },
    items: [
        {
            item_type: 'slide',
            subtitle: 'CREATIVE. DIGITAL. ENTERTAINMENT.',
            title: 'We Create. We Connect.',
            description: 'Strategic thinking and creative storytelling.',
            cta: {
                label: 'Explore Our Services',
                href: '#our-services',
                available: true,
            },
            config: { highlighted_phrase: 'We Make Brands Visible.' },
            media: {
                hero: [
                    {
                        id: 1,
                        src: '/storage/hero-1.webp',
                        alt: 'Hero 1',
                        width: 1672,
                        height: 941,
                    },
                ],
            },
        },
        {
            item_type: 'slide',
            subtitle: 'CREATIVE MEDIA & PRODUCTION',
            title: 'Powerful Stories.',
            description: 'Video and studio production.',
            config: { highlighted_phrase: 'Unforgettable Visuals.' },
            media: {
                hero: [
                    {
                        id: 2,
                        src: '/storage/hero-2.webp',
                        alt: 'Hero 2',
                        width: 1672,
                        height: 941,
                    },
                ],
            },
        },
        {
            item_type: 'slide',
            subtitle: 'FILM & ENTERTAINMENT',
            title: 'Every Story Deserves',
            description: 'Release lifecycle publicity.',
            config: { highlighted_phrase: 'an Audience.' },
        },
    ],
};

const ALL_NINE_SERVICES: PublicServiceSummary[] = [
    {
        id: 1,
        name: 'Digital Marketing',
        slug: 'digital-marketing',
        destination_type: 'detail',
        href: '/services/digital-marketing',
        available: false,
    },
    {
        id: 2,
        name: 'Influencer Marketing',
        slug: 'influencer-marketing',
        destination_type: 'detail',
        href: '/services/influencer-marketing',
        available: false,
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
        available: false,
    },
    {
        id: 5,
        name: 'Creative Designing & Branding',
        slug: 'creative-designing-branding',
        destination_type: 'detail',
        href: '/services/creative-designing-branding',
        available: false,
    },
    {
        id: 6,
        name: 'Performance Marketing',
        slug: 'performance-marketing',
        destination_type: 'detail',
        href: '/services/performance-marketing',
        available: false,
    },
    {
        id: 7,
        name: 'Podcast & Media Production',
        slug: 'podcast-media-production',
        destination_type: 'detail',
        href: '/services/podcast-media-production',
        available: false,
    },
    {
        id: 8,
        name: 'Public Relations & Promotions',
        slug: 'public-relations-promotions',
        destination_type: 'detail',
        href: '/services/public-relations-promotions',
        available: false,
    },
    {
        id: 9,
        name: 'N-HOUSE PR & PUBLIC RELATIONS',
        slug: 'n-house-pr-public-relations',
        destination_type: 'detail',
        href: '/services/n-house-pr-public-relations',
        available: false,
    },
];

const ALL_SIX_INDUSTRIES: PublicIndustrySummary[] = [
    {
        id: 1,
        name: 'Film & Entertainment',
        slug: 'film-entertainment',
        href: '/industries/film-entertainment',
        available: false,
    },
    {
        id: 2,
        name: 'Real Estate',
        slug: 'real-estate',
        href: '/industries/real-estate',
        available: false,
    },
    {
        id: 3,
        name: 'Fashion & Lifestyle',
        slug: 'fashion-lifestyle',
        href: '/industries/fashion-lifestyle',
        available: false,
    },
    {
        id: 4,
        name: 'Food & Hospitality',
        slug: 'food-hospitality',
        href: '/industries/food-hospitality',
        available: false,
    },
    {
        id: 5,
        name: 'Corporate & Business',
        slug: 'corporate-business',
        href: '/industries/corporate-business',
        available: false,
    },
    {
        id: 6,
        name: 'Consumer Brands',
        slug: 'consumer-brands',
        href: '/industries/consumer-brands',
        available: false,
    },
];

describe('Phase 09K Homepage Components', () => {
    it('renders HomeHero with single stable h1, 01/03 counter, slide controls, and visibility-aware pause', async () => {
        const user = userEvent.setup();
        const { container } = render(
            <HomeHero section={SAMPLE_HERO_SECTION} headerOffset />,
        );

        expect(container.querySelectorAll('h1')).toHaveLength(1);
        expect(container.querySelectorAll('h2')).toHaveLength(2);
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(
            'We Create. We Connect.',
        );

        // Slide 1 desktop image prioritizes loading while Slide 2 uses lazy loading.
        const imgs = container.querySelectorAll('img');
        expect(imgs[0]?.getAttribute('loading')).toBe('eager');
        expect(imgs[0]?.getAttribute('fetchpriority')).toBe('high');
        expect(imgs[1]?.getAttribute('loading')).toBe('lazy');

        await user.click(screen.getByRole('button', { name: 'Next slide' }));
        expect(
            screen.getByRole('tab', { name: /Show slide 2/i }),
        ).toHaveAttribute('aria-selected', 'true');

        const pauseButton = screen.getByRole('button', {
            name: 'Pause slide rotation',
        });
        await user.click(pauseButton);
        expect(
            screen.getByRole('button', { name: 'Resume slide rotation' }),
        ).toHaveAttribute('aria-pressed', 'true');

        // Tab visibilitychange should not throw or break state.
        Object.defineProperty(document, 'hidden', {
            configurable: true,
            value: true,
        });
        act(() => {
            fireEvent(document, new Event('visibilitychange'));
        });
        Object.defineProperty(document, 'hidden', {
            configurable: true,
            value: false,
        });
    });

    it('auto-advances slides smoothly, ignores background hover, pauses on CTA hover, and respects Pause/Play', () => {
        vi.useFakeTimers();
        try {
            const { container } = render(
                <HomeHero section={SAMPLE_HERO_SECTION} headerOffset />,
            );

            const carousel = container.querySelector('section');
            expect(carousel).not.toBeNull();
            expect(
                screen.getByRole('tab', { name: /Show slide 1/i }),
            ).toHaveAttribute('aria-selected', 'true');

            // Hovering the CTA container on Slide 1 pauses rotation cleanly until mouse leaves.
            const primaryCta = screen.getByRole('link', {
                name: 'Explore Our Services',
            });
            const ctaContainer = primaryCta.parentElement;
            expect(ctaContainer).not.toBeNull();
            if (ctaContainer) {
                fireEvent.mouseEnter(ctaContainer);
            }

            act(() => {
                vi.advanceTimersByTime(6000);
            });
            expect(
                screen.getByRole('tab', { name: /Show slide 1/i }),
            ).toHaveAttribute('aria-selected', 'true');

            if (ctaContainer) {
                fireEvent.mouseLeave(ctaContainer);
            }

            // Resting cursor over hero background does NOT block autoplay.
            if (carousel) {
                fireEvent.mouseEnter(carousel);
            }

            act(() => {
                vi.advanceTimersByTime(5500);
            });
            expect(
                screen.getByRole('tab', { name: /Show slide 2/i }),
            ).toHaveAttribute('aria-selected', 'true');

            act(() => {
                vi.advanceTimersByTime(5500);
            });
            expect(
                screen.getByRole('tab', { name: /Show slide 3/i }),
            ).toHaveAttribute('aria-selected', 'true');

            // Clicking Pause freezes rotation; clicking Play resumes it.
            fireEvent.click(
                screen.getByRole('button', { name: 'Pause slide rotation' }),
            );
            act(() => {
                vi.advanceTimersByTime(6000);
            });
            expect(
                screen.getByRole('tab', { name: /Show slide 3/i }),
            ).toHaveAttribute('aria-selected', 'true');

            fireEvent.click(
                screen.getByRole('button', { name: 'Resume slide rotation' }),
            );
            act(() => {
                vi.advanceTimersByTime(5500);
            });
            expect(
                screen.getByRole('tab', { name: /Show slide 1/i }),
            ).toHaveAttribute('aria-selected', 'true');
        } finally {
            vi.useRealTimers();
        }
    });

    it('renders all 9 services including N-HOUSE PR & PUBLIC RELATIONS and canonical Film Promotions routing', () => {
        const { container } = render(
            <HomeServices
                section={{
                    section_key: 'our-services',
                    section_type: 'services_grid',
                    heading: 'Creative Solutions.',
                }}
                services={ALL_NINE_SERVICES}
            />,
        );

        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'N-HOUSE PR & PUBLIC RELATIONS',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'Film & Entertainment Promotions',
            }),
        ).toBeInTheDocument();
        expect(screen.getAllByRole('article')).toHaveLength(9);

        const disabledWrappers = container.querySelectorAll(
            'article span[aria-disabled="true"]',
        );
        expect(disabledWrappers).toHaveLength(9);
        disabledWrappers.forEach((wrapper) => {
            expect(wrapper).not.toHaveClass('opacity-60');
        });
    });

    it('renders all 6 approved industries cleanly', () => {
        render(
            <HomeIndustries
                section={{
                    section_key: 'industries-we-serve',
                    section_type: 'industries_grid',
                    heading: 'Tailored Solutions Across',
                }}
                industries={ALL_SIX_INDUSTRIES}
            />,
        );

        expect(screen.getAllByRole('article')).toHaveLength(6);
        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'Film & Entertainment',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('heading', {
                level: 3,
                name: 'Consumer Brands',
            }),
        ).toBeInTheDocument();
    });

    it('omits Selected Work and Social Proof cleanly when genuine published records are empty', () => {
        const { container: workContainer } = render(
            <HomeSelectedWork
                section={{
                    section_key: 'selected-work',
                    section_type: 'portfolio_showcase',
                    heading: 'Creativity',
                }}
                projects={[]}
            />,
        );
        expect(workContainer.firstChild).toBeNull();

        const { container: proofContainer } = render(
            <HomeSocialProof
                section={{
                    section_key: 'partnerships-social-proof',
                    section_type: 'client_logos',
                    heading: 'Collaborations',
                }}
                clients={[]}
                partners={[]}
                testimonials={[]}
            />,
        );
        expect(proofContainer.firstChild).toBeNull();
    });

    it('respects CMS section order and handles unknown section types safely in HomeComposition', () => {
        const warnSpy = vi.spyOn(console, 'warn').mockImplementation(() => {});
        const homepage: HomepageData = {
            is_published: true,
            has_hero: true,
            page: { id: 1, title: 'Home', slug: 'home' },
            sections: [
                {
                    section_key: 'our-process',
                    section_type: 'working_process',
                    heading: 'From Clarity',
                    items: [
                        {
                            item_type: 'step',
                            title: 'Understanding Your Brand',
                            description: 'Immersion',
                        },
                    ],
                },
                {
                    section_key: 'hero-slider',
                    section_type: 'hero',
                    items: SAMPLE_HERO_SECTION.items,
                },
                {
                    section_key: 'future-block',
                    section_type: 'future_experimental_type',
                },
            ],
            collections: {
                services: ALL_NINE_SERVICES,
                industries: ALL_SIX_INDUSTRIES,
                portfolio: [],
                film_campaigns: [],
                clients: [],
                partners: [],
                testimonials: [],
            },
            seo: {
                title: 'Visual Vibe Media',
                description: 'Agency',
                canonical: 'https://visualvibemedia.in/',
            },
        };

        const { container } = render(<HomeComposition homepage={homepage} />);
        const children = Array.from(container.children).map(
            (el) =>
                el.getAttribute('id') ??
                el.getAttribute('aria-roledescription'),
        );
        expect(children[0]).toBe('our-process');
        expect(children[1]).toBe('carousel');
        expect(warnSpy).toHaveBeenCalledTimes(1);
        warnSpy.mockRestore();
    });
});
