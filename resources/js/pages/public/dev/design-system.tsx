import { usePage } from '@inertiajs/react';
import { Mail, Sparkles, User } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { BrandLogo } from '@/components/public/brand/brand-logo';
import { PublicButton } from '@/components/public/buttons/public-button';
import { FilmCampaignCard } from '@/components/public/cards/film-campaign-card';
import { IndustryCard } from '@/components/public/cards/industry-card';
import { PortfolioCard } from '@/components/public/cards/portfolio-card';
import { ServiceCard } from '@/components/public/cards/service-card';
import { EditorialTextImage } from '@/components/public/content/editorial-text-image';
import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { FeatureGrid } from '@/components/public/content/feature-grid';
import { LogoShowcase } from '@/components/public/content/logo-showcase';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { StatisticsBand } from '@/components/public/content/statistics-band';
import { TestimonialCard } from '@/components/public/content/testimonial-card';
import {
    PublicEmptyState,
    PublicErrorState,
    PublicSkeletonCard,
} from '@/components/public/feedback/public-states';
import {
    PublicCheckbox,
    PublicFormAlert,
    PublicInput,
    PublicMultiSelect,
    PublicRadioGroup,
    PublicSelect,
    PublicTextarea,
} from '@/components/public/forms/form-primitives';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import {
    HeroSlider,
    type HeroSlide,
} from '@/components/public/heroes/hero-slider';
import { PublicContainer } from '@/components/public/layout/container';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { StaggerItem } from '@/components/public/motion/stagger-group';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import { PublicFooter } from '@/components/public/navigation/public-footer';
import { PublicHeader } from '@/components/public/navigation/public-header';
import PageHead from '@/components/public/page-head';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    BodyText,
    CardHeading,
    DisplayHeading,
    EyebrowLabel,
    HeroHeading,
    LeadText,
    PageHeading,
    SectionHeadingText,
    StatValue,
    SubsectionHeading,
    SupportingText,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { RichTextNode } from '@/types/admin';
import type {
    PublicFaqItem,
    PublicFilmCampaignPresentation,
    PublicIndustrySummary,
    PublicMediaDescriptor,
    PublicPageProps,
    PublicPortfolioSummary,
    PublicProcessStep,
    PublicServiceSummary,
    PublicSiteData,
} from '@/types/public';
import type { Seo } from '@/types/seo';

type ShowcaseProps = {
    seo: Seo;
    illustrativeNotice: string;
    fixtures: {
        services: PublicServiceSummary[];
        industries: PublicIndustrySummary[];
        richTextNodes: RichTextNode[];
        processSteps: PublicProcessStep[];
        faqs: PublicFaqItem[];
        sampleLogoAsset: PublicMediaDescriptor | null;
    };
};

const BRAND_SWATCHES = [
    {
        name: 'Signature Gold',
        hex: '#D9B978',
        token: '--brand-gold',
        role: 'Primary accent & CTA',
    },
    {
        name: 'Obsidian Black',
        hex: '#0E0E0E',
        token: '--brand-obsidian',
        role: 'Primary dark canvas',
    },
    {
        name: 'Ivory White',
        hex: '#FAF8F3',
        token: '--brand-ivory',
        role: 'Light surface & dark-mode text',
    },
    {
        name: 'Graphite',
        hex: '#242424',
        token: '--brand-graphite',
        role: 'Elevated dark surfaces',
    },
    {
        name: 'Neutral Silver',
        hex: '#A6A6A6',
        token: '--brand-silver',
        role: 'Supporting text on dark',
    },
    {
        name: 'Soft Champagne',
        hex: '#E9D8B4',
        token: '--brand-champagne',
        role: 'Warm accent bands',
    },
];

const HERO_SLIDES: HeroSlide[] = [
    {
        id: 'slide-digital',
        eyebrow: 'Digital Marketing & Creative Strategy',
        heading: 'We Create. We Connect.',
        highlightedPhrase: 'We Make Brands Visible.',
        description:
            'Illustrative Slide 01 — Reusable hero slider architecture ready for Phase 09K homepage integration.',
        primaryCta: { label: 'Start a Project', href: '#showcase-forms' },
        secondaryCta: { label: 'Explore Components', href: '#showcase-cards' },
    },
    {
        id: 'slide-production',
        eyebrow: 'Creative Media & Video Production',
        heading: 'Cinematic Craft Built for',
        highlightedPhrase: 'Modern Audiences.',
        description:
            'Illustrative Slide 02 — Commercial films, brand stories, and podcast studio production.',
        primaryCta: { label: 'Inspect Media Kit', href: '#showcase-media' },
    },
    {
        id: 'slide-film',
        eyebrow: 'Film & Entertainment Promotions',
        heading: 'From First Look to',
        highlightedPhrase: 'Theatrical Momentum.',
        description:
            'Illustrative Slide 03 — Dedicated pre-release, theatrical launch, and post-release publicity architecture.',
        primaryCta: {
            label: 'Inspect Film Cards',
            href: '#showcase-film-cards',
        },
    },
];

const ILLUSTRATIVE_PORTFOLIO: PublicPortfolioSummary[] = [
    {
        id: 101,
        title: 'Illustrative Specimen — Brand Launch System',
        slug: 'illustrative-brand-launch',
        project_type: 'Branding & Digital',
        client_name: 'Illustrative Fixture Only',
        year: '2026',
        short_description:
            'Component layout specimen demonstrating 16:10 editorial portfolio card framing, metadata row, and missing-media fallback.',
        href: '#showcase-cards',
        categories: [{ name: 'Illustrative Specimen', slug: 'specimen' }],
        services: ['Creative Designing & Branding', 'Digital Marketing'],
        card_media: null,
    },
    {
        id: 102,
        title: 'Illustrative Specimen — Commercial Film Production',
        slug: 'illustrative-film-production',
        project_type: 'Video Production',
        client_name: 'Illustrative Fixture Only',
        year: '2026',
        short_description:
            'Demonstrates restrained hover borders, typography hierarchy, and strict empty-state fallback when genuine work is pending.',
        href: '#showcase-cards',
        categories: [{ name: 'Illustrative Specimen', slug: 'specimen' }],
        services: ['Video Production & Content Creation'],
        card_media: null,
    },
];

const ILLUSTRATIVE_FILMS: PublicFilmCampaignPresentation[] = [
    {
        id: 201,
        title: 'Illustrative Specimen — Theatrical Rollout',
        slug: 'illustrative-theatrical-rollout',
        film_title: 'Sample Feature Campaign (Illustrative)',
        language: 'Multilingual',
        genre: 'Drama',
        release_date: 'TBD',
        stage_label: 'Pre-Release Marketing',
        short_description:
            'Demonstrates 3:4 portrait poster framing so cinema posters are never forced into destructive landscape crops.',
        href: '#showcase-film-cards',
    },
    {
        id: 202,
        title: 'Illustrative Specimen — Release Publicity',
        slug: 'illustrative-release-publicity',
        film_title: 'Sample Premiere Campaign (Illustrative)',
        language: 'Regional Cinema',
        genre: 'Action',
        release_date: 'TBD',
        stage_label: 'Theatrical Release Promotions',
        short_description:
            'Demonstrates stage labeling, metadata layout, and public-only field serialization.',
        href: '#showcase-film-cards',
    },
];

export default function DesignSystemShowcase({
    seo,
    illustrativeNotice,
    fixtures,
}: ShowcaseProps) {
    const page = usePage<PublicPageProps>();
    const liveSite = page.props.publicSite;

    // Build preview-only site payload showcasing all 9 services & 6 industries in Header/MegaMenu/Footer
    const previewSite: PublicSiteData = {
        ...(liveSite ?? {
            brand: {
                name: 'Visual Vibe Media',
                tagline: 'We Create. We Connect. We Make Brands Visible.',
                description: null,
                website_url: 'https://visualvibemedia.in/',
                copyright: `© ${new Date().getFullYear()} Visual Vibe Media. All Rights Reserved.`,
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
            seo_defaults: {
                site_name: 'Visual Vibe Media',
                canonical_base: 'https://visualvibemedia.in',
                default_og_image: null,
            },
            route: {
                current_name: 'public.dev.design-system',
                current_path: '/dev/design-system',
            },
            showcase_available: true,
        }),
        navigation: {
            primary: liveSite?.navigation.primary ?? [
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
            services: fixtures.services,
            industries: fixtures.industries,
            footer_explore: liveSite?.navigation.footer_explore ?? [],
            footer_legal: liveSite?.navigation.footer_legal ?? [],
            routes_available: liveSite?.navigation.routes_available ?? {
                services_index: false,
                industries_index: false,
                portfolio_index: false,
                film_promotions: false,
                contact: false,
            },
        },
        route: {
            current_name: 'public.home',
            current_path: '/',
        },
    };

    const [formTheme, setFormTheme] = useState<'dark' | 'light'>('dark');
    const [selectedServices, setSelectedServices] = useState<string[]>([
        'digital-marketing',
    ]);
    const [enquiryType, setEnquiryType] = useState('general');
    const [demoName, setDemoName] = useState('');
    const [demoEmail, setDemoEmail] = useState('');
    const [demoSubmitted, setDemoSubmitted] = useState<'idle' | 'error' | 'ok'>(
        'idle',
    );

    const handleDemoSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (!demoName.trim() || !demoEmail.includes('@')) {
            setDemoSubmitted('error');
            return;
        }
        setDemoSubmitted('ok');
    };

    return (
        <>
            <PageHead {...seo} />

            {/* Development-Only Environment Notice */}
            <div className="border-b border-gold/30 bg-[#1a160f] text-champagne">
                <PublicContainer
                    variant="wide"
                    className="flex flex-col gap-2 py-3 text-xs sm:flex-row sm:items-center sm:justify-between"
                >
                    <p className="font-medium">
                        <span className="mr-2 inline-block rounded-sm bg-gold px-2 py-0.5 font-display text-[10px] font-bold tracking-wider text-obsidian uppercase">
                            Dev Only · Noindex
                        </span>
                        {illustrativeNotice}
                    </p>
                    <nav
                        aria-label="Showcase quick jumps"
                        className="flex shrink-0 flex-wrap gap-3 text-[11px] font-semibold whitespace-nowrap text-gold"
                    >
                        <a href="#showcase-tokens" className="hover:underline">
                            Tokens
                        </a>
                        <a href="#showcase-headers" className="hover:underline">
                            Headers
                        </a>
                        <a href="#showcase-heroes" className="hover:underline">
                            Heroes
                        </a>
                        <a href="#showcase-cards" className="hover:underline">
                            Cards
                        </a>
                        <a href="#showcase-media" className="hover:underline">
                            Media
                        </a>
                        <a href="#showcase-forms" className="hover:underline">
                            Forms
                        </a>
                    </nav>
                </PublicContainer>
            </div>

            {/* 1. Standard Cinematic Hero Demonstration */}
            <div id="showcase-heroes">
                <CinematicHero
                    eyebrow="Phase 09J · Public Design System"
                    heading="Visual Vibe Media"
                    highlightedPhrase="Component Architecture."
                    description="Production-oriented Obsidian, Ivory, and Signature Gold UI primitives built with React 19, Inertia 3, TypeScript, Tailwind CSS v4, Motion, and GSAP."
                    breadcrumbs={[
                        { label: 'Home', href: '/', available: true },
                        { label: 'Design System Showcase', available: true },
                    ]}
                    primaryCta={{
                        label: 'Inspect Navigation',
                        href: '#showcase-headers',
                    }}
                    secondaryCta={{
                        label: 'Inspect Form Primitives',
                        href: '#showcase-forms',
                    }}
                    height="standard"
                    showScrollCue
                    scrollTargetId="showcase-tokens"
                />
            </div>

            {/* 2. Brand Tokens, Colors & Logo Matrix */}
            <PublicSection id="showcase-tokens" theme="dark" borderTop>
                <SectionHeading
                    sectionNumber="01"
                    eyebrow="Brand System"
                    heading="Approved Palette &"
                    highlightedPhrase="Logo Presentation"
                    description="Exact six-color Visual Vibe Media palette with WCAG 2.2 AA derived foreground tokens and surface-appropriate logo handling."
                    className="mb-10"
                />

                <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    {BRAND_SWATCHES.map((swatch) => (
                        <div
                            key={swatch.hex}
                            className="overflow-hidden rounded-md border border-white/12 bg-[#141414]"
                        >
                            <div
                                className="h-24 w-full border-b border-white/10"
                                style={{ backgroundColor: swatch.hex }}
                            />
                            <div className="p-3.5">
                                <p className="font-display text-sm font-semibold text-ivory">
                                    {swatch.name}
                                </p>
                                <p className="mt-0.5 font-mono text-xs text-gold">
                                    {swatch.hex}
                                </p>
                                <p className="mt-1 text-[11px] text-silver">
                                    {swatch.role}
                                </p>
                            </div>
                        </div>
                    ))}
                </div>

                {/* Logo Variants */}
                <div className="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div className="rounded-md border border-gold/25 bg-obsidian p-8">
                        <p className="mb-4 text-xs font-semibold tracking-wider text-gold uppercase">
                            Dark Surface (Obsidian #0E0E0E) — Typographic
                            Fallback
                        </p>
                        <BrandLogo surface="dark" size="lg" showTagline />
                        <p className="mt-5 text-xs text-silver">
                            Awaiting approved white/gold vector or PNG export
                            from{' '}
                            <code className="text-champagne">
                                Logo VVM Main.ai
                            </code>
                            .
                        </p>
                    </div>
                    <div className="rounded-md border border-obsidian/15 bg-ivory p-8 text-obsidian">
                        <p className="mb-4 text-xs font-semibold tracking-wider text-[#71511d] uppercase">
                            Light Surface (Ivory #FAF8F3) — Owner-Supplied
                            Artwork
                        </p>
                        <BrandLogo
                            surface="light"
                            size="lg"
                            lightSurfaceAsset={
                                previewSite.brand.logos.light_surface_asset
                            }
                        />
                        <p className="mt-5 text-xs text-[#59554d]">
                            Rendered from scaled lossless{' '}
                            <code>vvm-logo-light.png</code> preserving exact
                            4394:2661 aspect ratio.
                        </p>
                    </div>
                </div>
            </PublicSection>

            {/* 3. Typography & Buttons */}
            <PublicSection theme="graphite" borderTop>
                <SectionHeading
                    sectionNumber="02"
                    eyebrow="Typography & Actions"
                    heading="Fluid Type Scale &"
                    highlightedPhrase="Button System"
                    description="Montserrat for display/headings and Poppins for body/UI. Semantic heading tags are decoupled from visual scale."
                    className="mb-10"
                />

                <div
                    data-form-theme={formTheme}
                    className="grid grid-cols-1 gap-10 lg:grid-cols-12"
                >
                    <div className="space-y-4 rounded-md border border-white/12 bg-obsidian/70 p-6 lg:col-span-7">
                        <EyebrowLabel tone="dark" index="01">
                            Eyebrow Label Specimen
                        </EyebrowLabel>
                        <DisplayHeading as="p" className="text-ivory">
                            Display Scale
                        </DisplayHeading>
                        <HeroHeading as="p" className="text-ivory">
                            Hero Headline Scale
                        </HeroHeading>
                        <PageHeading as="p" className="text-ivory">
                            Page Title Scale
                        </PageHeading>
                        <SectionHeadingText as="p" className="text-ivory">
                            Section Heading Scale
                        </SectionHeadingText>
                        <SubsectionHeading as="p" className="text-ivory">
                            Subsection Heading Scale
                        </SubsectionHeading>
                        <CardHeading as="p" className="text-ivory">
                            Card Heading Scale
                        </CardHeading>
                        <LeadText className="text-[#d8d3c8]">
                            Editorial lead paragraph sized for comfortable
                            scanning across desktop and mobile viewports.
                        </LeadText>
                        <BodyText className="text-silver">
                            Standard body text constrained to a 65-character
                            readable measure in Poppins with balanced
                            line-height.
                        </BodyText>
                        <SupportingText className="text-silver">
                            Supporting caption & metadata copy (13–14px).
                        </SupportingText>
                        <div className="pt-2">
                            <StatValue className="text-gold">24 / 7</StatValue>
                        </div>
                    </div>

                    <div className="space-y-6 lg:col-span-5">
                        <div className="rounded-md border border-white/12 bg-obsidian p-6">
                            <p className="mb-4 text-xs font-semibold tracking-wider text-gold uppercase">
                                Dark Surface Buttons
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <PublicButton variant="primary" showArrow>
                                    Primary Action
                                </PublicButton>
                                <PublicButton variant="secondary">
                                    Secondary
                                </PublicButton>
                                <PublicButton variant="outline">
                                    Outline
                                </PublicButton>
                                <PublicButton variant="text" showArrow>
                                    Text Link
                                </PublicButton>
                                <PublicButton
                                    variant="icon"
                                    aria-label="Featured spark action"
                                >
                                    <Sparkles
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                </PublicButton>
                                <PublicButton variant="primary" loading>
                                    Loading
                                </PublicButton>
                                <PublicButton variant="outline" disabled>
                                    Disabled
                                </PublicButton>
                            </div>
                        </div>

                        <div className="rounded-md border border-obsidian/15 bg-ivory p-6 text-obsidian">
                            <p className="mb-4 text-xs font-semibold tracking-wider text-[#71511d] uppercase">
                                Light Ivory Surface Buttons
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <PublicButton
                                    variant="primary"
                                    surface="light"
                                    showArrow
                                >
                                    Primary Action
                                </PublicButton>
                                <PublicButton
                                    variant="secondary"
                                    surface="light"
                                >
                                    Secondary
                                </PublicButton>
                                <PublicButton variant="outline" surface="light">
                                    Outline
                                </PublicButton>
                                <PublicButton
                                    variant="text"
                                    surface="light"
                                    showArrow
                                >
                                    Text Link
                                </PublicButton>
                            </div>
                        </div>
                    </div>
                </div>
            </PublicSection>

            {/* 4. Header & Navigation Variants (Interactive Preview) */}
            <PublicSection
                id="showcase-headers"
                theme="dark"
                container="wide"
                borderTop
            >
                <SectionHeading
                    sectionNumber="03"
                    eyebrow="Global Navigation"
                    heading="Header Variants, Mega Menu &"
                    highlightedPhrase="Industries Dropdown"
                    description="Click or keyboard-navigate the Services and Industries toggles below to inspect all 9 approved services (including N-HOUSE PR & PUBLIC RELATIONS) and 6 industries."
                    className="mb-10"
                />

                <div className="space-y-8">
                    <div className="rounded-md border border-white/15 bg-[#121212] p-4">
                        <p className="mb-3 text-xs font-medium tracking-wider text-gold uppercase">
                            Transparent Cinematic Header (Over Hero)
                        </p>
                        <div className="rounded-sm bg-gradient-to-r from-[#1e1810] via-obsidian to-[#1a1510]">
                            <PublicHeader
                                site={previewSite}
                                variant="transparent"
                                previewMode
                                contained
                            />
                        </div>
                    </div>

                    <div className="rounded-md border border-white/15 bg-[#121212] p-4">
                        <p className="mb-3 text-xs font-medium tracking-wider text-gold uppercase">
                            Compact Solid Scrolled Header (Obsidian)
                        </p>
                        <PublicHeader
                            site={previewSite}
                            variant="solid"
                            previewMode
                            contained
                            forceScrolled
                        />
                    </div>

                    <div className="rounded-md border border-obsidian/15 bg-ivory p-4 text-obsidian">
                        <p className="mb-3 text-xs font-medium tracking-wider text-[#71511d] uppercase">
                            Light Header Variant (Ivory Surface)
                        </p>
                        <PublicHeader
                            site={previewSite}
                            variant="light"
                            previewMode
                            contained
                        />
                    </div>
                </div>
            </PublicSection>

            {/* 5. Interactive Hero Slider Foundation */}
            <PublicSection
                theme="dark"
                container="full"
                spacing="none"
                borderTop
            >
                <div className="border-b border-white/10 bg-[#141414] py-4">
                    <PublicContainer variant="wide">
                        <EyebrowLabel tone="dark" index="04">
                            Hero Slider Foundation (3-Slide Accessible Carousel
                            with Pause & Reduced-Motion Support)
                        </EyebrowLabel>
                    </PublicContainer>
                </div>
                <HeroSlider
                    slides={HERO_SLIDES}
                    autoplay
                    intervalMs={7000}
                    headingTag="h2"
                    ariaLabel="Design system hero slider demonstration"
                />
            </PublicSection>

            {/* 6. Service & Industry Cards */}
            <PublicSection id="showcase-cards" theme="dark" borderTop>
                <SectionHeading
                    sectionNumber="05"
                    eyebrow="Services Catalog (9 Approved Services)"
                    heading="Service Card"
                    highlightedPhrase="Variants"
                    description="Displays all 9 approved services with exact naming and canonical /film-promotions routing for Film & Entertainment Promotions."
                    className="mb-10"
                />

                <PublicGrid variant="three-col">
                    {fixtures.services.map((service, idx) => (
                        <StaggerItem key={service.slug} index={idx}>
                            <ServiceCard
                                service={service}
                                variant={idx < 3 ? 'overlay' : 'image-led'}
                                available={false}
                            />
                        </StaggerItem>
                    ))}
                </PublicGrid>

                <div className="mt-16">
                    <SectionHeading
                        sectionNumber="06"
                        eyebrow="Industries (6 Approved Verticals)"
                        heading="Industry Card"
                        highlightedPhrase="System"
                        className="mb-8"
                    />
                    <PublicGrid variant="three-col">
                        {fixtures.industries.map((industry) => (
                            <IndustryCard
                                key={industry.slug}
                                industry={industry}
                                available={false}
                            />
                        ))}
                    </PublicGrid>
                </div>
            </PublicSection>

            {/* 7. Portfolio & Film Campaign Cards (Illustrative Fixtures) */}
            <PublicSection id="showcase-film-cards" theme="graphite" borderTop>
                <SectionHeading
                    sectionNumber="07"
                    eyebrow="Illustrative Showcase Fixtures"
                    heading="Portfolio &"
                    highlightedPhrase="Film Campaign Cards"
                    description="Illustrative component cards only. Real client projects and film titles remain empty on production pages until approved records are published."
                    className="mb-10"
                />

                <PublicGrid variant="portfolio-two">
                    {ILLUSTRATIVE_PORTFOLIO.map((project) => (
                        <PortfolioCard
                            key={project.slug}
                            project={project}
                            available
                        />
                    ))}
                </PublicGrid>

                <div className="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
                    {ILLUSTRATIVE_FILMS.map((campaign) => (
                        <FilmCampaignCard
                            key={campaign.slug}
                            campaign={campaign}
                            format="poster"
                            available
                        />
                    ))}
                    <div className="md:col-span-2">
                        <PublicEmptyState
                            title="Selected Work Awaits Approved Case Studies"
                            description="Production pages omit or gracefully handle empty portfolio and film collections without inventing fake client records."
                            cta={{
                                label: 'Contact Our Team',
                                href: 'mailto:info@visualvibemedia.in',
                            }}
                        />
                    </div>
                </div>
            </PublicSection>

            {/* 8. Editorial Layout, Features, Process & Illustrative Stats */}
            <PublicSection theme="light" borderTop>
                <EditorialTextImage
                    sectionNumber="08"
                    eyebrow="Light Ivory Editorial Surface"
                    heading="More Than a Marketing Agency."
                    highlightedPhrase="Your Creative Growth Partners."
                    bodyNodes={fixtures.richTextNodes}
                    media={fixtures.sampleLogoAsset}
                    layout="image-right"
                    theme="light"
                    cta={{
                        label: 'Explore Form Primitives',
                        href: '#showcase-forms',
                    }}
                />

                <div className="mt-16">
                    <FeatureGrid
                        theme="light"
                        variant="dividers"
                        columns={4}
                        items={[
                            {
                                title: 'Creative Excellence',
                                description:
                                    'Editorial art direction rooted in brand distinction.',
                                icon_key: 'award',
                            },
                            {
                                title: 'End-to-End Capabilities',
                                description:
                                    'Strategy, production, digital growth, and publicity unified.',
                                icon_key: 'layers',
                            },
                            {
                                title: 'Industry Understanding',
                                description:
                                    'Tailored communication across film, real estate, and consumer brands.',
                                icon_key: 'compass',
                            },
                            {
                                title: 'Measurable Outcomes',
                                description:
                                    'Transparent reporting focused on genuine business growth.',
                                icon_key: 'bar-chart-3',
                            },
                        ]}
                    />
                </div>

                <div className="mt-16">
                    <SectionHeading
                        eyebrow="CMS-Driven Process"
                        heading="Our Working"
                        highlightedPhrase="Process"
                        theme="light"
                        className="mb-10"
                    />
                    <ProcessSteps steps={fixtures.processSteps} theme="light" />
                </div>

                <div className="mt-16">
                    <StatisticsBand
                        theme="light"
                        illustrativeLabel="Illustrative Showcase Values (Never Rendered as Live Claims)"
                        items={[
                            {
                                value: '09',
                                label: 'Core Services',
                                description: 'Approved agency service catalog',
                            },
                            {
                                value: '06',
                                label: 'Target Industries',
                                description: 'Dedicated sector verticals',
                            },
                            {
                                value: '05',
                                label: 'Delivery Stages',
                                description: 'Structured creative workflow',
                            },
                            {
                                value: '100',
                                unit: '%',
                                label: 'SSR-Safe UI',
                                description: 'Zero dangerouslySetInnerHTML',
                            },
                        ]}
                    />
                </div>
            </PublicSection>

            {/* 9. Media, Video, Rich Text Dark, FAQs, Testimonial & Logos */}
            <PublicSection id="showcase-media" theme="dark" borderTop>
                <SectionHeading
                    sectionNumber="09"
                    eyebrow="Media, Video & Rich Text"
                    heading="Responsive Media &"
                    highlightedPhrase="Safe Content Rendering"
                    className="mb-10"
                />

                <div className="grid grid-cols-1 gap-8 lg:grid-cols-2">
                    <div>
                        <p className="mb-3 text-xs font-semibold tracking-wider text-gold uppercase">
                            ResponsiveImage (Valid Descriptor vs. Missing Asset
                            Fallback)
                        </p>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="rounded-md border border-obsidian/15 bg-ivory p-4">
                                <ResponsiveImage
                                    media={fixtures.sampleLogoAsset}
                                    objectFit="contain"
                                    aspectClassName="aspect-[16/10]"
                                    fallbackTone="light"
                                />
                            </div>
                            <ResponsiveImage
                                media={null}
                                fallbackLabel="Editorial Asset Fallback"
                                aspectClassName="aspect-[16/10]"
                                className="rounded-md"
                            />
                        </div>

                        <div className="mt-8 rounded-md border border-white/12 bg-[#141414] p-6">
                            <p className="mb-3 text-xs font-semibold tracking-wider text-gold uppercase">
                                Public RichTextRenderer (Dark Theme AST)
                            </p>
                            <RichTextRenderer
                                nodes={fixtures.richTextNodes}
                                theme="dark"
                            />
                        </div>
                    </div>

                    <div className="space-y-6">
                        <p className="text-xs font-semibold tracking-wider text-gold uppercase">
                            VideoPresentation (Modal + Validated Provider
                            Security)
                        </p>
                        <VideoPresentation
                            title="Illustrative Video Modal Specimen (Validated YouTube URL)"
                            caption="Opens an accessible focus-trapped modal using youtube-nocookie.com. Arbitrary HTML embeds are rejected."
                            presentation="modal"
                            source={{
                                provider: 'youtube',
                                url: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                            }}
                        />
                    </div>
                </div>

                {/* FAQ, Illustrative Testimonial & Logo Showcase */}
                <div className="mt-16 grid grid-cols-1 gap-10 lg:grid-cols-12">
                    <div className="lg:col-span-7">
                        <SectionHeading
                            eyebrow="FAQ Accordion"
                            heading="Accessible Disclosures"
                            className="mb-6"
                        />
                        <FaqAccordion items={fixtures.faqs} theme="dark" />
                    </div>
                    <div className="space-y-6 lg:col-span-5">
                        <SectionHeading
                            eyebrow="Illustrative Social Proof"
                            heading="Testimonial Card"
                            className="mb-6"
                        />
                        <TestimonialCard
                            theme="dark"
                            item={{
                                id: 'demo-1',
                                testimonial:
                                    'Illustrative testimonial fixture verifying typographic hierarchy, quote marks, and responsive card padding.',
                                author_name: 'Illustrative Reviewer',
                                author_designation: 'Creative Lead (Fixture)',
                                organization_name: 'Sample Partner Studio',
                                rating: 5,
                            }}
                        />
                    </div>
                </div>

                <div className="mt-12">
                    <p className="mb-4 text-xs font-semibold tracking-wider text-gold uppercase">
                        LogoShowcase Specimen (Illustrative — Production Renders
                        Only Approved Logos)
                    </p>
                    <LogoShowcase
                        theme="dark"
                        items={[
                            { name: 'Specimen Partner 01' },
                            { name: 'Specimen Partner 02' },
                            { name: 'Specimen Partner 03' },
                            { name: 'Specimen Partner 04' },
                            { name: 'Specimen Partner 05' },
                        ]}
                    />
                </div>
            </PublicSection>

            {/* 10. Signature Champagne CTA Section */}
            <CtaSection
                variant="champagne"
                eyebrow="Have a Project in Mind?"
                heading="Let's Create Something"
                highlightedPhrase="Extraordinary."
                description="Reusable Champagne Satin CTA band engineered for high contrast and visual authority."
                primaryCta={{
                    label: 'Start a Project',
                    href: 'mailto:info@visualvibemedia.in',
                }}
                secondaryCta={{
                    label: 'Inspect Forms Below',
                    href: '#showcase-forms',
                }}
            />

            {/* 11. Accessible Public Form Primitives & Feedback States */}
            <PublicSection id="showcase-forms" theme={formTheme} borderTop>
                <SectionHeading
                    sectionNumber="10"
                    eyebrow="Form Design Primitives (Phase 09O Ready)"
                    heading="Accessible Form"
                    highlightedPhrase="Controls"
                    description="Client-side design-system demonstration only (no public submission endpoint exposed in Phase 09J)."
                    theme={formTheme}
                    align="split"
                    actionSlot={
                        <PublicButton
                            variant="outline"
                            surface={formTheme}
                            size="sm"
                            onClick={() =>
                                setFormTheme((t) =>
                                    t === 'dark' ? 'light' : 'dark',
                                )
                            }
                        >
                            Switch to{' '}
                            {formTheme === 'dark'
                                ? 'Light Ivory'
                                : 'Dark Obsidian'}{' '}
                            Form
                        </PublicButton>
                    }
                    className="mb-10"
                />

                <div
                    data-form-theme={formTheme}
                    className="grid grid-cols-1 gap-10 lg:grid-cols-12"
                >
                    <form
                        onSubmit={handleDemoSubmit}
                        noValidate
                        className="space-y-5 lg:col-span-7"
                    >
                        {demoSubmitted === 'error' ? (
                            <PublicFormAlert
                                status="error"
                                theme={formTheme}
                                title="Please review the highlighted fields"
                                message="Enter your name and a valid email address to verify form validation styling."
                            />
                        ) : null}

                        {demoSubmitted === 'ok' ? (
                            <PublicFormAlert
                                status="success"
                                theme={formTheme}
                                title="Form primitive check passed"
                                message="Client-side validation preview succeeded. Actual CRM enquiry submission routes will be enabled in Phase 09O."
                            />
                        ) : null}

                        <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <PublicInput
                                label="Full Name"
                                required
                                autoComplete="name"
                                placeholder="Your full name"
                                value={demoName}
                                onChange={(e) => setDemoName(e.target.value)}
                                error={
                                    demoSubmitted === 'error' &&
                                    !demoName.trim()
                                        ? 'Please enter your name.'
                                        : undefined
                                }
                                leadingIcon={<User className="h-4 w-4" />}
                                theme={formTheme}
                            />
                            <PublicInput
                                label="Email Address"
                                type="email"
                                required
                                autoComplete="email"
                                placeholder="you@company.com"
                                value={demoEmail}
                                onChange={(e) => setDemoEmail(e.target.value)}
                                error={
                                    demoSubmitted === 'error' &&
                                    !demoEmail.includes('@')
                                        ? 'Please enter a valid email address.'
                                        : undefined
                                }
                                leadingIcon={<Mail className="h-4 w-4" />}
                                theme={formTheme}
                            />
                        </div>

                        <PublicRadioGroup
                            legend="Enquiry Category"
                            name="showcase_enquiry_type"
                            value={enquiryType}
                            onChange={setEnquiryType}
                            theme={formTheme}
                            options={[
                                {
                                    value: 'general',
                                    label: 'Brand & Digital Project',
                                    description:
                                        'Marketing, branding, or media production',
                                },
                                {
                                    value: 'film_promotion',
                                    label: 'Film & Entertainment Promotion',
                                    description:
                                        'Pre-release, theatrical, or post-release campaign',
                                },
                            ]}
                        />

                        <PublicSelect
                            label="Primary Service of Interest"
                            placeholder="Select a service..."
                            theme={formTheme}
                            options={fixtures.services.map((s) => ({
                                value: s.slug,
                                label: s.name,
                            }))}
                        />

                        <PublicMultiSelect
                            legend="Additional Capabilities"
                            theme={formTheme}
                            selected={selectedServices}
                            onChange={setSelectedServices}
                            options={fixtures.services.slice(0, 5).map((s) => ({
                                value: s.slug,
                                label: s.name,
                            }))}
                            helpText="Keyboard-accessible toggle pills using aria-pressed."
                        />

                        <PublicTextarea
                            label="Project Brief"
                            placeholder="Share your brand objectives, launch timeline, and goals..."
                            theme={formTheme}
                        />

                        <PublicCheckbox
                            theme={formTheme}
                            label="I understand this is a development-only preview and does not transmit personal data."
                        />

                        <PublicButton
                            type="submit"
                            variant="primary"
                            surface={formTheme}
                            size="lg"
                            showArrow
                        >
                            Test Form Validation
                        </PublicButton>
                    </form>

                    {/* Feedback, Skeletons & Branded Error State */}
                    <div className="space-y-6 lg:col-span-5">
                        <ScrollReveal preset="fadeUp">
                            <p className="mb-3 text-xs font-semibold tracking-wider text-gold uppercase">
                                Loading Skeleton Primitive
                            </p>
                            <PublicSkeletonCard theme={formTheme} />
                        </ScrollReveal>

                        <PublicErrorState
                            code="404"
                            title="Page not found"
                            description="Consistent public error presentation matching the standalone Blade error views (403, 404, 500, 503)."
                        />

                        <div className="rounded-md border border-white/12 bg-[#141414] p-5 text-ivory">
                            <p className="mb-2 text-xs font-semibold tracking-wider text-gold uppercase">
                                Breadcrumbs Specimen
                            </p>
                            <Breadcrumbs
                                items={[
                                    {
                                        label: 'Home',
                                        href: '/',
                                        available: true,
                                    },
                                    {
                                        label: 'Services',
                                        href: '/services',
                                        available: false,
                                    },
                                    {
                                        label: 'Digital Marketing',
                                        available: false,
                                    },
                                ]}
                            />
                        </div>
                    </div>
                </div>
            </PublicSection>

            {/* 12. Preview-Mode Global Footer with Full 9-Service / 6-Industry Catalog */}
            <div className="border-t border-gold/25 bg-[#121212] py-4">
                <PublicContainer variant="wide">
                    <EyebrowLabel tone="dark" index="11">
                        Full Populated Footer Preview (Showing Complete Catalog
                        Columns)
                    </EyebrowLabel>
                </PublicContainer>
            </div>
            <PublicFooter site={previewSite} previewMode />
        </>
    );
}
