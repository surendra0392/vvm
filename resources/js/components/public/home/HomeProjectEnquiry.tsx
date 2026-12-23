import { usePage } from '@inertiajs/react';
import { CtaSection } from '@/components/public/sections/cta-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import type {
    PublicSectionDto,
    PublicSectionTheme,
    PublicSiteData,
} from '@/types/public';

export function HomeProjectEnquiry({
    section,
    theme = 'champagne',
    fallbackEmail = 'info@visualvibemedia.in',
}: {
    section: PublicSectionDto;
    theme?: PublicSectionTheme;
    fallbackEmail?: string;
}) {
    const pageProps = usePage<{ publicSite?: PublicSiteData }>().props;
    const contactReady = Boolean(pageProps.publicSite?.cta?.route_available);
    const ctas = (section.items ?? [])
        .map((item) => item.cta)
        .filter((cta): cta is NonNullable<typeof cta> => Boolean(cta));

    const primaryCta = ctas[0] ?? {
        label: 'Start Your Project',
        href: contactReady ? '/contact' : `mailto:${fallbackEmail}`,
        is_external: !contactReady,
        available: true,
    };
    const secondaryCta = ctas[1] ?? null;
    const backgroundMedia =
        section.media?.featured?.[0] ?? section.media?.hero?.[0] ?? null;

    const ctaVariant =
        theme === 'media'
            ? 'media'
            : theme === 'light'
              ? 'light'
              : theme === 'champagne'
                ? 'champagne'
                : 'dark';

    return (
        <div id={section.section_key}>
            <ScrollReveal>
                <CtaSection
                    eyebrow={section.eyebrow}
                    heading={section.heading ?? "Let's Create"}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    primaryCta={primaryCta}
                    secondaryCta={secondaryCta}
                    variant={ctaVariant}
                    media={backgroundMedia}
                    align="split"
                />
            </ScrollReveal>
        </div>
    );
}
