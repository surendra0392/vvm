import { usePage } from '@inertiajs/react';
import { type PropsWithChildren, useEffect, useState } from 'react';
import { AmbientBackdrop } from '@/components/public/motion/ambient-backdrop';
import { CustomCursor } from '@/components/public/motion/custom-cursor';
import { PageTransition } from '@/components/public/motion/page-transition';
import { ScrollProgressRail } from '@/components/public/motion/scroll-progress-rail';
import { BackToTopButton } from '@/components/public/navigation/back-to-top';
import { PublicFooter } from '@/components/public/navigation/public-footer';
import {
    PublicHeader,
    type PublicHeaderVariant,
} from '@/components/public/navigation/public-header';
import { ConsentBanner } from '@/components/public/privacy/ConsentBanner';
import SkipLink from '@/components/shared/skip-link';
import {
    initializeAuthorizedProviders,
    trackPublicEvent,
} from '@/lib/analytics-tracker';
import { subscribeConsentChanges } from '@/lib/consent-manager';
import type { PublicPageProps, PublicSiteData } from '@/types/public';

const FALLBACK_PUBLIC_SITE: PublicSiteData = {
    brand: {
        name: 'Visual Vibe Media',
        tagline: 'We Create. We Connect. We Make Brands Visible.',
        description: null,
        website_url: 'https://visualvibemedia.in/',
        copyright: `© ${new Date().getFullYear()} Visual Vibe Media. All Rights Reserved.`,
        logos: {
            primary: '/images/brand/vvm-logo-dark.png',
            alternate: null,
            dark: '/images/brand/vvm-logo-dark.png',
            horizontal: '/images/brand/vvm-logo-dark.png',
            symbol: '/images/brand/vvm-symbol-gold.png',
            footer: '/images/brand/vvm-logo-dark.png',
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
        ],
        services: [],
        industries: [],
        footer_explore: [
            {
                key: 'home',
                label: 'Home',
                href: '/',
                route_name: 'public.home',
                available: true,
                dropdown: null,
            },
        ],
        footer_legal: [],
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
    showcase_available: false,
};

export type PublicLayoutProps = PropsWithChildren<{
    headerVariant?: PublicHeaderVariant;
    siteOverride?: PublicSiteData;
    previewMode?: boolean;
}>;

export default function PublicLayout({
    children,
    headerVariant,
    siteOverride,
    previewMode = false,
}: PublicLayoutProps) {
    const page = usePage<PublicPageProps>();
    const site = siteOverride ?? page.props.publicSite ?? FALLBACK_PUBLIC_SITE;
    const resolvedHeaderVariant =
        headerVariant ?? page.props.headerVariant ?? 'solid';
    const [privacyModalOpen, setPrivacyModalOpen] = useState(false);

    const consentVersion = site.consent?.version;
    const currentPath = site.route.current_path;

    useEffect(() => {
        if (previewMode) {
            return;
        }

        const runTracking = () => {
            initializeAuthorizedProviders(
                site.analytics,
                consentVersion,
                previewMode,
            );
            trackPublicEvent(
                'page_view',
                { path: currentPath },
                site.analytics,
                consentVersion,
                undefined,
                previewMode,
            );
        };

        runTracking();

        return subscribeConsentChanges(() => {
            runTracking();
        });
    }, [site.analytics, consentVersion, currentPath, previewMode]);

    return (
        <div className="theme-public relative flex min-h-svh flex-col bg-[#0a0a0a] font-sans text-foreground">
            <AmbientBackdrop />
            <ScrollProgressRail />
            <CustomCursor disabled={previewMode} />
            <SkipLink />
            <PublicHeader
                site={site}
                variant={resolvedHeaderVariant}
                previewMode={previewMode}
            />
            <main
                id="main-content"
                tabIndex={-1}
                className="relative z-10 flex-1 outline-none"
            >
                <PageTransition>{children}</PageTransition>
            </main>
            <div className="relative z-10">
                <PublicFooter
                    site={site}
                    previewMode={previewMode}
                    onOpenPrivacyPreferences={() => setPrivacyModalOpen(true)}
                />
            </div>
            <BackToTopButton />
            {!previewMode ? (
                <ConsentBanner
                    site={site}
                    manageOpen={privacyModalOpen}
                    onManageOpenChange={setPrivacyModalOpen}
                />
            ) : null}
        </div>
    );
}
