import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { LegalPageComposition } from '@/components/public/legal/LegalPageComposition';
import PageHead from '@/components/public/page-head';
import { ConsentBanner } from '@/components/public/privacy/ConsentBanner';
import {
    canTrackPublicAnalytics,
    initializeAuthorizedProviders,
    resetAnalyticsTrackerState,
    sanitizeAnalyticsPayload,
    trackPublicEvent,
} from '@/lib/analytics-tracker';
import {
    clearConsentState,
    readConsentState,
    saveConsentState,
} from '@/lib/consent-manager';
import type { PublicSiteData } from '@/types/public';

vi.mock('@inertiajs/react', async () => {
    return {
        Link: ({
            href,
            children,
            ...rest
        }: AnchorHTMLAttributes<HTMLAnchorElement> & { href: string }) => (
            <a href={href} {...rest}>
                {children}
            </a>
        ),
        Head: ({ children }: { children?: ReactNode }) => (
            <div data-testid="mock-head">{children}</div>
        ),
        usePage: () => ({
            props: {
                publicSite: {
                    seo_defaults: {
                        site_name: 'Visual Vibe Media',
                        canonical_base: 'https://visualvibemedia.in',
                        default_og_image: null,
                    },
                    verification: {
                        google: 'google-token-xyz',
                        bing: 'bing-token-123',
                    },
                },
            },
        }),
    };
});

const baseSite: PublicSiteData = {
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
        href: '/contact',
        route_available: true,
        is_external: false,
    },
    navigation: {
        primary: [],
        services: [],
        industries: [],
        footer_explore: [],
        footer_legal: [],
        routes_available: {
            services_index: true,
            industries_index: true,
            portfolio_index: true,
            film_promotions: true,
            contact: true,
        },
    },
    seo_defaults: {
        site_name: 'Visual Vibe Media',
        canonical_base: 'https://visualvibemedia.in',
        default_og_image: null,
    },
    consent: {
        enabled: true,
        version: 'privacy-policy:v2',
        heading: 'Privacy Preferences',
        description: 'Control optional analytics storage.',
        categories: {},
        privacy_policy_href: '/privacy-policy',
    },
    analytics: {
        enabled: true,
        require_consent: true,
        ga4_id: 'G-TEST123456',
        gtm_id: null,
        meta_pixel_id: null,
        allowed_events: ['page_view', 'enquiry_submission_success'],
    },
    route: {
        current_name: 'public.home',
        current_path: '/',
    },
    showcase_available: false,
};

describe('Phase 09P — SEO Head, Consent Management & Privacy-Safe Analytics', () => {
    beforeEach(() => {
        window.localStorage.clear();
        window.sessionStorage.clear();
        window.dataLayer = [];
        window.__vvmLoadedProviders = {};
        document
            .querySelectorAll('script[data-vvm-provider]')
            .forEach((n) => n.remove());
        resetAnalyticsTrackerState();
        clearConsentState();
    });

    it('renders full Open Graph, Twitter cards, verification tags, and escapes closing script sequence in JSON-LD', () => {
        const { container } = render(
            <PageHead
                title="Services | Visual Vibe Media"
                description="Agency services overview"
                canonical="https://visualvibemedia.in/services"
                og_image={{
                    src: '/storage/1/conversions/hero.webp',
                    alt: 'Services Hero',
                    width: 1600,
                    height: 900,
                }}
                robots_index={false}
                robots_follow={true}
                jsonLd={[
                    {
                        '@type': 'WebPage',
                        name: '</script><script>alert(1)</script>',
                    },
                ]}
            />,
        );

        const headHtml = `${document.head.innerHTML}\n${screen.getByTestId('mock-head').innerHTML}`;
        expect(headHtml).toContain('property="og:image:width" content="1600"');
        expect(headHtml).toContain(
            'name="twitter:card" content="summary_large_image"',
        );
        expect(headHtml).toContain('hreflang="en-IN"');
        expect(headHtml).toContain('hreflang="x-default"');
        expect(headHtml).toContain(
            'name="google-site-verification" content="google-token-xyz"',
        );
        expect(headHtml).toContain(
            'name="msvalidate.01" content="bing-token-123"',
        );
        expect(headHtml).toContain('\\u003c/script>');
        expect(
            container.querySelector('script[type="application/ld+json"]')
                ?.textContent,
        ).not.toContain('</script>');
    });

    it('enforces consent before tracking, allows preference withdrawal, strips PII, and deduplicates events', () => {
        // 1. Pre-consent: tracking blocked and no provider script injected
        expect(
            canTrackPublicAnalytics(
                baseSite.analytics,
                'privacy-policy:v2',
                false,
            ),
        ).toBe(false);
        initializeAuthorizedProviders(
            baseSite.analytics,
            'privacy-policy:v2',
            false,
        );
        expect(
            document.querySelector('script[data-vvm-provider="ga4"]'),
        ).toBeNull();
        expect(
            trackPublicEvent(
                'page_view',
                { path: '/' },
                baseSite.analytics,
                'privacy-policy:v2',
            ),
        ).toBe(false);

        // 2. Render ConsentBanner: optional categories unchecked initially, Reject Optional keeps analytics false
        render(
            <ConsentBanner
                site={baseSite}
                manageOpen={false}
                onManageOpenChange={() => {}}
            />,
        );
        fireEvent.click(
            screen.getByRole('button', { name: 'Reject Optional' }),
        );
        expect(readConsentState('privacy-policy:v2').analytics).toBe(false);
        expect(
            canTrackPublicAnalytics(
                baseSite.analytics,
                'privacy-policy:v2',
                false,
            ),
        ).toBe(false);

        // 3. Accept analytics consent -> provider initializes, non-PII tracks, PII stripped, duplicates suppressed
        saveConsentState(
            { preferences: true, analytics: true, marketing: false },
            'privacy-policy:v2',
        );
        expect(
            canTrackPublicAnalytics(
                baseSite.analytics,
                'privacy-policy:v2',
                false,
            ),
        ).toBe(true);
        initializeAuthorizedProviders(
            baseSite.analytics,
            'privacy-policy:v2',
            false,
        );
        expect(
            document.querySelector('script[data-vvm-provider="ga4"]'),
        ).not.toBeNull();

        expect(
            trackPublicEvent(
                'enquiry_submission_success',
                {
                    enquiry_type: 'film_promotion',
                    full_name: 'Private Client',
                    email: 'client@example.com',
                    enquiry_reference: 'VVM-20261216-ABCDEF',
                },
                baseSite.analytics,
                'privacy-policy:v2',
                'enq-success:VVM-20261216-ABCDEF',
            ),
        ).toBe(true);

        // Second identical submission event in same session is deduplicated
        expect(
            trackPublicEvent(
                'enquiry_submission_success',
                { enquiry_type: 'film_promotion' },
                baseSite.analytics,
                'privacy-policy:v2',
                'enq-success:VVM-20261216-ABCDEF',
            ),
        ).toBe(false);

        const trackedEvent = (window.dataLayer ?? []).find(
            (entry) => entry.event === 'enquiry_submission_success',
        );
        expect(trackedEvent?.enquiry_type).toBe('film_promotion');
        expect(trackedEvent?.full_name).toBeUndefined();
        expect(trackedEvent?.email).toBeUndefined();
        expect(trackedEvent?.enquiry_reference).toBeUndefined();

        expect(
            sanitizeAnalyticsPayload({
                path: '/contact',
                phone: '+91 9999999999',
                film_title: 'Secret Film',
            }),
        ).toEqual({ path: '/contact' });

        // 4. Withdrawal blocks subsequent tracking cleanly
        saveConsentState(
            { preferences: false, analytics: false, marketing: false },
            'privacy-policy:v2',
        );
        expect(
            trackPublicEvent(
                'page_view',
                { path: '/about' },
                baseSite.analytics,
                'privacy-policy:v2',
            ),
        ).toBe(false);
    });

    it('renders readable legal page composition with table of contents and confirmed contact mailto', () => {
        render(
            <LegalPageComposition
                data={{
                    page: {
                        id: 8,
                        title: 'Privacy Policy',
                        slug: 'privacy-policy',
                        page_type: 'legal',
                        excerpt: 'How Visual Vibe Media handles enquiry data.',
                        published_at: '2026-12-16T00:00:00+00:00',
                    },
                    breadcrumbs: [
                        { label: 'Home', href: '/', available: true },
                        {
                            label: 'Privacy Policy',
                            href: '/privacy-policy',
                            available: true,
                        },
                    ],
                    toc: [
                        { id: 'overview', label: '1. Overview' },
                        { id: 'crm', label: '2. CRM Data' },
                    ],
                    sections: [
                        {
                            section_key: 'overview',
                            section_type: 'custom_structured',
                            heading: '1. Overview',
                            body_nodes: [
                                {
                                    type: 'p',
                                    children: [
                                        {
                                            type: 'text',
                                            text: 'Official agency privacy statement.',
                                        },
                                    ],
                                },
                            ],
                        },
                    ],
                    contact_email: 'info@visualvibemedia.in',
                    contact_cta: {
                        label: 'Contact Our Team',
                        href: '/contact',
                        available: true,
                    },
                    seo: {
                        title: 'Privacy Policy | Visual Vibe Media',
                        description: 'Privacy statement',
                        canonical: 'https://visualvibemedia.in/privacy-policy',
                    },
                    json_ld: [],
                }}
            />,
        );

        expect(
            screen.getByRole('heading', { name: 'Privacy Policy' }),
        ).toBeInTheDocument();
        expect(
            screen.getByText('Official agency privacy statement.'),
        ).toBeInTheDocument();
        expect(
            screen.getByRole('link', { name: 'info@visualvibemedia.in' }),
        ).toHaveAttribute('href', 'mailto:info@visualvibemedia.in');
    });
});
