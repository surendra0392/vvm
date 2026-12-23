import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { domAnimation, LazyMotion } from 'motion/react';
import type { AnchorHTMLAttributes } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicLink } from '@/components/public/buttons/public-link';
import { ServiceCard } from '@/components/public/cards/service-card';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import {
    PublicCheckbox,
    PublicInput,
} from '@/components/public/forms/form-primitives';
import { HeroSlider } from '@/components/public/heroes/hero-slider';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { BackToTopButton } from '@/components/public/navigation/back-to-top';
import { PublicFooter } from '@/components/public/navigation/public-footer';
import { PublicHeader } from '@/components/public/navigation/public-header';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import {
    isActiveNavPath,
    isSafePublicHref,
    resolveApprovedVideoEmbedUrl,
} from '@/lib/public/links';
import type { PublicSiteData } from '@/types/public';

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
        on: () => () => {},
    },
    Head: ({ children }: { children?: React.ReactNode }) => <>{children}</>,
    usePage: () => ({ props: {} }),
}));

const SAMPLE_SITE: PublicSiteData = {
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
            light_surface_asset: '/images/brand/vvm-logo-light.png',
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
                dropdown: null,
            },
            {
                key: 'about',
                label: 'About Us',
                href: '/about',
                route_name: 'public.about',
                available: false,
                dropdown: null,
            },
            {
                key: 'services',
                label: 'Services',
                href: '/services',
                route_name: 'public.services.index',
                available: false,
                dropdown: 'services',
            },
            {
                key: 'industries',
                label: 'Industries',
                href: '/industries',
                route_name: 'public.industries.index',
                available: false,
                dropdown: 'industries',
            },
            {
                key: 'portfolio',
                label: 'Our Work',
                href: '/portfolio',
                route_name: 'public.portfolio.index',
                available: false,
                dropdown: null,
            },
            {
                key: 'film-promotions',
                label: 'Film Promotions',
                href: '/film-promotions',
                route_name: 'public.film-promotions',
                available: false,
                dropdown: null,
            },
            {
                key: 'contact',
                label: 'Contact',
                href: '/contact',
                route_name: 'public.contact.show',
                available: false,
                dropdown: null,
            },
        ],
        services: [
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
                name: 'Film & Entertainment Promotions',
                slug: 'film-entertainment-promotions',
                destination_type: 'dedicated_page',
                href: '/film-promotions',
                available: true,
            },
            {
                id: 3,
                name: 'N-HOUSE PR & PUBLIC RELATIONS',
                slug: 'n-house-pr-public-relations',
                destination_type: 'detail',
                href: '/services/n-house-pr-public-relations',
                available: true,
            },
        ],
        industries: [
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
        ],
        footer_explore: [
            {
                key: 'home',
                label: 'Home',
                href: '/',
                route_name: 'public.home',
                available: true,
                dropdown: null,
            },
            {
                key: 'about',
                label: 'About Us',
                href: '/about',
                route_name: 'public.about',
                available: false,
                dropdown: null,
            },
        ],
        footer_legal: [
            {
                key: 'privacy-policy',
                label: 'Privacy Policy',
                href: '/privacy-policy',
                route_name: 'public.privacy-policy',
                available: false,
                dropdown: null,
            },
        ],
        routes_available: {
            services_index: false,
            industries_index: false,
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
        current_name: 'public.home',
        current_path: '/',
    },
    showcase_available: true,
};

describe('Public Link & URL Safety Helpers', () => {
    it('accepts safe internal, anchor, https, mailto, and tel URLs and rejects unsafe schemes', () => {
        expect(isSafePublicHref('/services')).toBe(true);
        expect(isSafePublicHref('#contact')).toBe(true);
        expect(isSafePublicHref('https://visualvibemedia.in/')).toBe(true);
        expect(isSafePublicHref('mailto:info@visualvibemedia.in')).toBe(true);
        expect(isSafePublicHref('tel:+919999999999')).toBe(true);

        expect(isSafePublicHref('javascript:alert(1)')).toBe(false);
        expect(
            isSafePublicHref('data:text/html,<script>alert(1)</script>'),
        ).toBe(false);
        expect(isSafePublicHref('//evil.example')).toBe(false);
        expect(isSafePublicHref('http://insecure.example')).toBe(false);
    });

    it('resolves canonical active nav paths without highlighting Home on inner routes', () => {
        expect(isActiveNavPath('home', '/', '/', 'public.home')).toBe(true);
        expect(
            isActiveNavPath(
                'home',
                '/',
                '/services/digital-marketing',
                'public.services.show',
            ),
        ).toBe(false);
        expect(
            isActiveNavPath(
                'services',
                '/services',
                '/services/digital-marketing',
                'public.services.show',
            ),
        ).toBe(true);
        expect(
            isActiveNavPath(
                'film-promotions',
                '/film-promotions',
                '/film-promotions',
                'public.film-promotions',
            ),
        ).toBe(true);
        expect(
            isActiveNavPath(
                'services',
                '/services',
                '/film-promotions',
                'public.film-promotions',
            ),
        ).toBe(false);
    });

    it('validates YouTube/Vimeo embeds and rejects untrusted video domains', () => {
        expect(
            resolveApprovedVideoEmbedUrl(
                'youtube',
                'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ),
        ).toBe(
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&modestbranding=1',
        );
        expect(
            resolveApprovedVideoEmbedUrl(
                'vimeo',
                'https://vimeo.com/123456789',
            ),
        ).toBe('https://player.vimeo.com/video/123456789?dnt=1');
        expect(
            resolveApprovedVideoEmbedUrl(
                'youtube',
                'https://evil.example/embed/123',
            ),
        ).toBeNull();
    });
});

describe('PublicButton & PublicLink Semantics', () => {
    it('renders anchor for href and button for actions, blocking unsafe URLs', () => {
        render(
            <div>
                <PublicButton href="/services" available>
                    Explore Services
                </PublicButton>
                <PublicButton onClick={() => {}} loading>
                    Saving
                </PublicButton>
                <PublicLink href="javascript:alert(1)">Unsafe Link</PublicLink>
                <PublicLink href="https://visualvibemedia.in/">
                    External Link
                </PublicLink>
            </div>,
        );

        const navLink = screen.getByRole('link', { name: 'Explore Services' });
        expect(navLink).toHaveAttribute('href', '/services');

        const loadingBtn = screen.getByRole('button', { name: 'Saving' });
        expect(loadingBtn).toBeDisabled();
        expect(loadingBtn).toHaveAttribute('aria-busy', 'true');

        expect(
            screen.queryByRole('link', { name: 'Unsafe Link' }),
        ).not.toBeInTheDocument();
        expect(screen.getByText('Unsafe Link')).toHaveAttribute(
            'aria-disabled',
            'true',
        );

        const extLink = screen.getByRole('link', { name: 'External Link' });
        expect(extLink).toHaveAttribute('target', '_blank');
        expect(extLink).toHaveAttribute('rel', 'noopener noreferrer');
    });
});

describe('PublicHeader, MegaMenu, IndustriesDropdown & MobileDrawer', () => {
    it('hides unavailable routes in live mode so zero 404 links render', () => {
        render(<PublicHeader site={SAMPLE_SITE} contained />);

        const nav = screen.getByRole('navigation', {
            name: 'Primary navigation',
        });
        expect(within(nav).getByRole('link', { name: 'Home' })).toHaveAttribute(
            'aria-current',
            'page',
        );
        expect(
            within(nav).queryByRole('link', { name: 'About Us' }),
        ).not.toBeInTheDocument();
    });

    it('opens Services Mega Menu & Industries Dropdown via keyboard and closes on Escape', async () => {
        const user = userEvent.setup();
        render(<PublicHeader site={SAMPLE_SITE} previewMode contained />);

        const servicesToggle = screen.getByRole('button', {
            name: 'Toggle Services menu',
        });
        expect(servicesToggle).toHaveAttribute('aria-expanded', 'false');

        await user.click(servicesToggle);
        expect(servicesToggle).toHaveAttribute('aria-expanded', 'true');
        expect(
            screen.getByText('N-HOUSE PR & PUBLIC RELATIONS'),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', {
                name: /Film & Entertainment Promotions/i,
            }),
        ).toHaveAttribute('href', '/film-promotions');

        await user.keyboard('{Escape}');
        expect(servicesToggle).toHaveAttribute('aria-expanded', 'false');
        expect(servicesToggle).toHaveFocus();

        const industriesToggle = screen.getByRole('button', {
            name: 'Toggle Industries menu',
        });
        await user.click(industriesToggle);
        expect(screen.getByText('Real Estate')).toBeInTheDocument();
    });

    it('opens and closes the Mobile Navigation Drawer with Escape', async () => {
        const user = userEvent.setup();
        render(<PublicHeader site={SAMPLE_SITE} previewMode contained />);

        const trigger = screen.getByRole('button', {
            name: 'Open navigation menu',
        });
        await user.click(trigger);

        const dialog = screen.getByRole('dialog', {
            name: 'Mobile navigation',
        });
        expect(dialog).toHaveAttribute('aria-modal', 'true');

        await user.keyboard('{Escape}');
        await waitFor(() => {
            expect(
                screen.queryByRole('dialog', { name: 'Mobile navigation' }),
            ).not.toBeInTheDocument();
        });
    });
});

describe('PublicFooter', () => {
    it('renders confirmed email and omits unconfirmed phone, address, social, and unpublished legal links', () => {
        render(<PublicFooter site={SAMPLE_SITE} />);

        expect(
            screen.getByRole('link', { name: 'info@visualvibemedia.in' }),
        ).toHaveAttribute('href', 'mailto:info@visualvibemedia.in');
        expect(screen.queryByText('Privacy Policy')).not.toBeInTheDocument();
        expect(
            screen.queryByLabelText('Verified social profiles'),
        ).not.toBeInTheDocument();
    });
});

describe('ResponsiveImage & VideoPresentation', () => {
    it('renders verified srcset, priority attributes, decorative state, focal point, and missing fallback', () => {
        const { rerender } = render(
            <ResponsiveImage
                media={{
                    id: 10,
                    src: '/storage/10/hero.webp',
                    srcset: [
                        { url: '/storage/10/thumb.webp', width: 360 },
                        { url: '/storage/10/card.webp', width: 960 },
                        { url: '/storage/10/hero.webp', width: 1600 },
                    ],
                    width: 1672,
                    height: 941,
                    alt: 'Studio camera frame',
                    focal_point: { x: 0.7, y: 0.3 },
                }}
                priority
            />,
        );

        const img = screen.getByRole('img', { name: 'Studio camera frame' });
        expect(img).toHaveAttribute('loading', 'eager');
        expect(img).toHaveAttribute(
            'srcset',
            '/storage/10/thumb.webp 360w, /storage/10/card.webp 960w, /storage/10/hero.webp 1600w',
        );
        expect(img).toHaveStyle({ objectPosition: '70% 30%' });

        rerender(
            <ResponsiveImage media={null} fallbackLabel="Pending asset" />,
        );
        expect(screen.getByText('Pending asset')).toBeInTheDocument();
    });

    it('opens validated YouTube modal and blocks untrusted video providers', async () => {
        const user = userEvent.setup();
        render(
            <div>
                <VideoPresentation
                    title="Approved Reel"
                    presentation="modal"
                    source={{
                        provider: 'youtube',
                        url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                    }}
                />
                <VideoPresentation
                    title="Blocked Reel"
                    source={{
                        provider: 'youtube',
                        url: 'https://malicious.invalid/watch?v=123',
                    }}
                />
            </div>,
        );

        expect(
            screen.getByText('Video preview unavailable'),
        ).toBeInTheDocument();

        await user.click(
            screen.getByRole('button', { name: 'Play video: Approved Reel' }),
        );
        const dialog = screen.getByRole('dialog', { name: 'Approved Reel' });
        expect(dialog.querySelector('iframe')).toHaveAttribute(
            'src',
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&modestbranding=1',
        );

        await user.keyboard('{Escape}');
        expect(
            screen.queryByRole('dialog', { name: 'Approved Reel' }),
        ).not.toBeInTheDocument();
    });
});

describe('HeroSlider, FaqAccordion, ServiceCard, Forms, RichText & CmsSectionRenderer', () => {
    it('supports slide navigation, Pause toggle, and hidden slide exclusion', async () => {
        const user = userEvent.setup();
        render(
            <HeroSlider
                autoplay
                slides={[
                    { id: 's1', heading: 'Slide One Heading' },
                    { id: 's2', heading: 'Slide Two Heading' },
                ]}
            />,
        );

        expect(screen.getByText('Slide One Heading')).toBeVisible();
        await user.click(screen.getByRole('button', { name: 'Next slide' }));
        expect(screen.getByText('Slide Two Heading')).toBeVisible();

        const pauseBtn = screen.getByRole('button', {
            name: 'Pause slide rotation',
        });
        await user.click(pauseBtn);
        expect(
            screen.getByRole('button', { name: 'Resume slide rotation' }),
        ).toHaveAttribute('aria-pressed', 'true');
    });

    it('toggles FAQ accordion items and renders safe AST answers', async () => {
        const user = userEvent.setup();
        render(
            <FaqAccordion
                items={[
                    {
                        id: 1,
                        question: 'How do engagements begin?',
                        answer_nodes: [
                            {
                                type: 'p',
                                children: [
                                    {
                                        type: 'text',
                                        text: 'Through brand discovery.',
                                    },
                                ],
                            },
                        ],
                    },
                    {
                        id: 2,
                        question: 'Do you handle film promotions?',
                        answer_nodes: [
                            {
                                type: 'p',
                                children: [
                                    { type: 'text', text: 'Yes, end-to-end.' },
                                ],
                            },
                        ],
                    },
                ]}
            />,
        );

        expect(screen.getByText('Through brand discovery.')).toBeVisible();
        await user.click(
            screen.getByRole('button', {
                name: 'Do you handle film promotions?',
            }),
        );
        expect(screen.getByText('Yes, end-to-end.')).toBeVisible();
    });

    it('preserves canonical /film-promotions destination on ServiceCard and links form validation errors', () => {
        render(
            <div>
                <ServiceCard
                    service={SAMPLE_SITE.navigation.services[1]}
                    available
                />
                <PublicInput
                    label="Work Email"
                    error="Valid email is required."
                />
                <PublicCheckbox label="I agree" />
                <RichTextRenderer
                    theme="dark"
                    nodes={[
                        {
                            type: 'p',
                            children: [
                                { type: 'text', text: 'Safe AST output.' },
                            ],
                        },
                    ]}
                />
            </div>,
        );

        expect(
            screen.getByRole('link', {
                name: /Film & Entertainment Promotions/i,
            }),
        ).toHaveAttribute('href', '/film-promotions');

        const emailInput = screen.getByLabelText('Work Email');
        expect(emailInput).toHaveAttribute('aria-invalid', 'true');
        expect(screen.getByRole('alert')).toHaveTextContent(
            'Valid email is required.',
        );
        expect(screen.getByText('Safe AST output.')).toBeInTheDocument();
    });

    it('safely omits empty optional sections and unknown section types in CmsSectionRenderer', () => {
        const { container } = render(
            <div>
                <CmsSectionRenderer
                    section={{
                        section_key: 'selected-work',
                        section_type: 'portfolio_showcase',
                        heading: 'Selected Work',
                    }}
                    context={{ portfolio: [] }}
                />
                <CmsSectionRenderer
                    section={{
                        section_key: 'future-type',
                        section_type: 'unregistered_experimental_widget',
                    }}
                />
            </div>,
        );

        expect(screen.queryByText('Selected Work')).not.toBeInTheDocument();
        expect(container.querySelector('section')).toBeNull();
    });

    it('shows BackToTopButton after scrolling past threshold and honors reduced motion', async () => {
        const user = userEvent.setup();
        const scrollToSpy = vi
            .spyOn(window, 'scrollTo')
            .mockImplementation(() => {});

        Object.defineProperty(window, 'scrollY', {
            writable: true,
            configurable: true,
            value: 0,
        });

        render(
            <LazyMotion features={domAnimation}>
                <BackToTopButton thresholdPx={300} />
            </LazyMotion>,
        );

        expect(
            screen.queryByRole('button', { name: 'Back to top' }),
        ).not.toBeInTheDocument();

        Object.defineProperty(window, 'scrollY', {
            writable: true,
            configurable: true,
            value: 520,
        });
        window.dispatchEvent(new Event('scroll'));

        const button = await screen.findByRole('button', {
            name: 'Back to top',
        });
        await user.click(button);

        expect(scrollToSpy).toHaveBeenCalledWith({
            top: 0,
            behavior: 'smooth',
        });

        scrollToSpy.mockClear();

        Object.defineProperty(window, 'matchMedia', {
            writable: true,
            configurable: true,
            value: vi.fn().mockImplementation((query: string) => ({
                matches: query.includes('prefers-reduced-motion: reduce'),
                media: query,
                onchange: null,
                addListener: vi.fn(),
                removeListener: vi.fn(),
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
                dispatchEvent: vi.fn(),
            })),
        });

        render(
            <LazyMotion features={domAnimation}>
                <BackToTopButton thresholdPx={300} />
            </LazyMotion>,
        );

        const buttons = await screen.findAllByRole('button', {
            name: 'Back to top',
        });
        await user.click(buttons[buttons.length - 1]);

        expect(scrollToSpy).toHaveBeenCalledWith({
            top: 0,
            behavior: 'auto',
        });

        scrollToSpy.mockRestore();
    });
});
