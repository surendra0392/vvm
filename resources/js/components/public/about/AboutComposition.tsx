import { PublicLink } from '@/components/public/buttons/public-link';
import { EditorialTextImage } from '@/components/public/content/editorial-text-image';
import { FeatureGrid } from '@/components/public/content/feature-grid';
import { LogoShowcase } from '@/components/public/content/logo-showcase';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { TestimonialCard } from '@/components/public/content/testimonial-card';
import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { CtaSection } from '@/components/public/sections/cta-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    CardHeading,
    EyebrowLabel,
    LeadText,
} from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import type { AboutPageData } from '@/types/catalog';
import type { PublicSectionTheme } from '@/types/public';

const SURFACE_THEMES: Record<string, PublicSectionTheme> = {
    dark: 'dark',
    light: 'light',
    graphite: 'graphite',
    champagne: 'champagne',
    media: 'media',
    default: 'dark',
};

function resolveTheme(
    surface?: string | null,
    themeVariant?: string | null,
    fallback: PublicSectionTheme = 'light',
): PublicSectionTheme {
    if (surface && SURFACE_THEMES[surface]) return SURFACE_THEMES[surface];
    const key = themeVariant?.toLowerCase();
    if (key && key !== 'default' && SURFACE_THEMES[key])
        return SURFACE_THEMES[key];
    return fallback;
}

export function AboutComposition({
    about,
    headerOffset = true,
}: {
    about: AboutPageData;
    headerOffset?: boolean;
}) {
    if (!about.is_published || about.sections.length === 0) {
        return (
            <PublicSection theme="dark" spacing="lg">
                <div className="mx-auto max-w-3xl py-12">
                    <Breadcrumbs
                        items={about.breadcrumbs}
                        tone="dark"
                        className="mb-6"
                    />
                    <EyebrowLabel tone="dark" className="mb-4">
                        VISUAL VIBE MEDIA
                    </EyebrowLabel>
                    <SectionHeading
                        heading="About Visual Vibe Media"
                        description="This page content is currently prepared in draft editorial review and will appear once published."
                        theme="dark"
                        headingTag="h1"
                    />
                </div>
            </PublicSection>
        );
    }

    const socialLogos = [...about.clients, ...about.partners];

    return (
        <>
            {about.sections.map((section) => {
                const theme = resolveTheme(
                    section.config?.surface_theme,
                    section.theme_variant,
                    'light',
                );
                const contentTone =
                    theme === 'light' || theme === 'champagne'
                        ? 'light'
                        : 'dark';
                const items = section.items ?? [];
                const primaryMedia =
                    section.media?.hero?.[0] ??
                    section.media?.featured?.[0] ??
                    section.media?.background?.[0] ??
                    null;

                switch (section.section_type) {
                    case 'hero':
                        return (
                            <CinematicHero
                                key={section.section_key}
                                eyebrow={section.eyebrow}
                                heading={section.heading ?? 'About Us'}
                                highlightedPhrase={
                                    section.config?.highlighted_phrase
                                }
                                description={section.description}
                                desktopMedia={primaryMedia}
                                mobileMedia={section.media?.mobile?.[0] ?? null}
                                primaryCta={
                                    items.find((i) => i.cta)?.cta ??
                                    about.contextual_cta
                                }
                                breadcrumbs={about.breadcrumbs}
                                withTransparentHeaderOffset={headerOffset}
                                height="standard"
                            />
                        );

                    case 'introduction':
                    case 'image_text':
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <ScrollReveal>
                                    <EditorialTextImage
                                        eyebrow={section.eyebrow}
                                        heading={section.heading ?? ''}
                                        highlightedPhrase={
                                            section.config?.highlighted_phrase
                                        }
                                        bodyNodes={section.body_nodes}
                                        plainBody={section.description}
                                        media={primaryMedia}
                                        cta={
                                            items.find((i) => i.cta)?.cta ??
                                            null
                                        }
                                        layout={
                                            section.layout_variant ===
                                                'image-left' ||
                                            section.layout_variant ===
                                                'asymmetric'
                                                ? section.layout_variant
                                                : 'image-right'
                                        }
                                        theme={contentTone}
                                    />
                                </ScrollReveal>
                            </PublicSection>
                        );

                    case 'mission_vision': {
                        const pillars = items.filter((i) => Boolean(i.title));
                        if (pillars.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="md"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ?? 'Vision & Mission'
                                    }
                                    description={section.description}
                                    theme={contentTone}
                                    className="mb-10"
                                />
                                <div className="grid grid-cols-1 gap-8 md:grid-cols-2 lg:gap-12">
                                    {pillars.map((item, idx) => (
                                        <div
                                            key={`${section.section_key}-${idx}`}
                                            className="border-t-2 border-gold pt-7"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="font-display text-xs font-semibold tracking-[0.22em] text-gold uppercase">
                                                    {item.subtitle ??
                                                        item.title}
                                                </span>
                                                {item.icon_key ? (
                                                    <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-gold/35 bg-[#0c0b09] text-gold">
                                                        <PublicIcon
                                                            name={item.icon_key}
                                                            className="h-4.5 w-4.5"
                                                        />
                                                    </span>
                                                ) : null}
                                            </div>
                                            <CardHeading
                                                as="h3"
                                                className="mt-4 text-ivory"
                                            >
                                                {item.title}
                                            </CardHeading>
                                            {item.description ? (
                                                <LeadText className="mt-3 text-[#c8c2b7]">
                                                    {item.description}
                                                </LeadText>
                                            ) : null}
                                        </div>
                                    ))}
                                </div>
                            </PublicSection>
                        );
                    }

                    case 'business_verticals': {
                        const disciplines = items.filter((i) =>
                            Boolean(i.title),
                        );
                        if (disciplines.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Three Disciplines. One Vision.'
                                    }
                                    description={section.description}
                                    theme={contentTone}
                                    className="mb-12"
                                />
                                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                                    {disciplines.map((item, idx) => (
                                        <article
                                            key={`${section.section_key}-${idx}`}
                                            className="vvm-spotlight-card flex flex-col justify-between border border-white/12 bg-[#0d0c0a]/90 p-7 transition-colors duration-300 hover:border-gold/55"
                                        >
                                            <div>
                                                <div className="flex items-center justify-between border-b border-gold/25 pb-4">
                                                    <span className="font-display text-sm font-semibold tracking-[0.2em] text-gold tabular-nums">
                                                        {item.subtitle ??
                                                            String(
                                                                idx + 1,
                                                            ).padStart(2, '0')}
                                                    </span>
                                                    {item.icon_key ? (
                                                        <PublicIcon
                                                            name={item.icon_key}
                                                            className="h-5 w-5 text-gold"
                                                        />
                                                    ) : null}
                                                </div>
                                                <CardHeading
                                                    as="h3"
                                                    className="mt-5 text-ivory"
                                                >
                                                    {item.title}
                                                </CardHeading>
                                                {item.description ? (
                                                    <p className="mt-3 text-sm leading-relaxed text-[#d0cbc0]">
                                                        {item.description}
                                                    </p>
                                                ) : null}
                                            </div>
                                            {item.cta ? (
                                                <div className="mt-6 border-t border-white/10 pt-4">
                                                    <PublicLink
                                                        href={item.cta.href}
                                                        available={
                                                            item.cta
                                                                .available !==
                                                            false
                                                        }
                                                        external={
                                                            item.cta.is_external
                                                        }
                                                        className="text-xs font-semibold tracking-wider text-gold uppercase hover:text-champagne"
                                                    >
                                                        {item.cta.label} →
                                                    </PublicLink>
                                                </div>
                                            ) : null}
                                        </article>
                                    ))}
                                </div>
                            </PublicSection>
                        );
                    }

                    case 'core_values':
                    case 'why_choose_us': {
                        const features = items
                            .filter((i) => Boolean(i.title))
                            .map((i, idx) => ({
                                id: `${section.section_key}-${idx}`,
                                title: i.title ?? '',
                                description: i.description,
                                icon_key: i.icon_key,
                            }));
                        if (features.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={section.heading ?? ''}
                                    description={section.description}
                                    theme={contentTone}
                                    className="mb-12"
                                />
                                <FeatureGrid
                                    items={features}
                                    variant={
                                        section.layout_variant === 'numbered'
                                            ? 'numbered'
                                            : 'bordered'
                                    }
                                    columns={3}
                                    theme={contentTone}
                                />
                            </PublicSection>
                        );
                    }

                    case 'capabilities': {
                        const capFeatures = items
                            .filter((i) => Boolean(i.title))
                            .map((i, idx) => ({
                                id: `${section.section_key}-${idx}`,
                                title: i.title ?? '',
                                description: i.description,
                                icon_key: i.icon_key,
                            }));
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <div className="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-12">
                                    <div className="lg:col-span-5">
                                        <SectionHeading
                                            eyebrow={section.eyebrow}
                                            heading={
                                                section.heading ??
                                                'Creative Capabilities'
                                            }
                                            description={section.description}
                                            theme={contentTone}
                                        />
                                        {primaryMedia ? (
                                            <div className="mt-8 overflow-hidden border border-gold/25 bg-[#0a0a0a] p-1.5">
                                                <ResponsiveImage
                                                    media={primaryMedia}
                                                    altOverride={
                                                        section.heading ??
                                                        'Creative Capabilities'
                                                    }
                                                    aspectClassName="aspect-[16/10]"
                                                    sizes="(min-width: 1024px) 42vw, 100vw"
                                                />
                                            </div>
                                        ) : null}
                                    </div>
                                    <div className="lg:col-span-7">
                                        <FeatureGrid
                                            items={capFeatures}
                                            variant="numbered"
                                            columns={2}
                                            theme={contentTone}
                                        />
                                    </div>
                                </div>
                            </PublicSection>
                        );
                    }

                    case 'working_process': {
                        const steps = items
                            .filter((i) => Boolean(i.title))
                            .map((i, idx) => ({
                                step:
                                    i.subtitle ??
                                    String(idx + 1).padStart(2, '0'),
                                title: i.title ?? '',
                                description: i.description ?? '',
                                icon_key: i.icon_key,
                            }));
                        if (steps.length === 0) return null;
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={section.heading ?? 'How We Work'}
                                    description={section.description}
                                    theme={contentTone}
                                    className="mb-12"
                                />
                                <ProcessSteps
                                    steps={steps}
                                    theme={contentTone}
                                />
                            </PublicSection>
                        );
                    }

                    case 'client_logos':
                    case 'testimonials':
                        if (
                            socialLogos.length === 0 &&
                            about.testimonials.length === 0
                        ) {
                            return null;
                        }
                        return (
                            <PublicSection
                                key={section.section_key}
                                id={section.section_key}
                                theme={theme}
                                spacing="lg"
                                borderTop
                            >
                                <SectionHeading
                                    eyebrow={section.eyebrow}
                                    heading={
                                        section.heading ??
                                        'Approved Collaborations'
                                    }
                                    theme={contentTone}
                                    className="mb-10"
                                />
                                {socialLogos.length > 0 ? (
                                    <LogoShowcase
                                        items={socialLogos}
                                        theme={contentTone}
                                        className="mb-10"
                                    />
                                ) : null}
                                {about.testimonials.length > 0 ? (
                                    <PublicGrid variant="two-col">
                                        {about.testimonials.map((t) => (
                                            <TestimonialCard
                                                key={t.id}
                                                item={t}
                                                theme={contentTone}
                                            />
                                        ))}
                                    </PublicGrid>
                                ) : null}
                            </PublicSection>
                        );

                    case 'cta':
                        return (
                            <CtaSection
                                key={section.section_key}
                                eyebrow={section.eyebrow}
                                heading={
                                    section.heading ??
                                    "Let's Create Something Memorable."
                                }
                                highlightedPhrase={
                                    section.config?.highlighted_phrase
                                }
                                description={section.description}
                                primaryCta={
                                    items[0]?.cta ?? about.contextual_cta
                                }
                                secondaryCta={items[1]?.cta ?? null}
                                variant="champagne"
                                media={primaryMedia}
                            />
                        );

                    default:
                        return (
                            <CmsSectionRenderer
                                key={section.section_key}
                                section={section}
                                context={{
                                    services: about.services,
                                    logos: socialLogos,
                                    testimonials: about.testimonials,
                                }}
                            />
                        );
                }
            })}
        </>
    );
}
