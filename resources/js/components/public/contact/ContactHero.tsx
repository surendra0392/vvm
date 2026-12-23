import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import type {
    PublicBreadcrumbItem,
    PublicCta,
    PublicSectionDto,
} from '@/types/public';

function normalizeHeroCta(
    cta: PublicCta | null | undefined,
    isPreview: boolean,
): PublicCta | null {
    if (!cta) {
        return null;
    }

    const hashIdx = cta.href.indexOf('#');
    if (hashIdx >= 0 && cta.href.slice(0, hashIdx) === '/contact') {
        const anchor = cta.href.slice(hashIdx);
        return {
            ...cta,
            href: isPreview ? `/admin/pages/7/preview${anchor}` : anchor,
            available: true,
        };
    }

    return cta;
}

export function ContactHero({
    section,
    breadcrumbs,
    fallbackEmail = 'info@visualvibemedia.in',
    isPreview = false,
    headerOffset = true,
}: {
    section?: PublicSectionDto | null;
    breadcrumbs: PublicBreadcrumbItem[];
    fallbackEmail?: string;
    isPreview?: boolean;
    headerOffset?: boolean;
}) {
    const heroMedia =
        section?.media?.hero?.[0] ?? section?.media?.featured?.[0] ?? null;

    const rawPrimary = section?.items?.[0]?.cta ?? {
        label: 'Start a Project',
        href: '#enquiry-form',
        available: true,
    };
    const primaryCta = normalizeHeroCta(rawPrimary, isPreview);

    const secondaryCta: PublicCta | null = section?.config?.secondary_cta ?? {
        label: 'Email Us',
        href: `mailto:${fallbackEmail}`,
        is_external: true,
        available: true,
    };

    return (
        <CinematicHero
            eyebrow={section?.eyebrow ?? 'CONTACT VISUAL VIBE MEDIA'}
            heading={section?.heading ?? 'Great Ideas Begin'}
            highlightedPhrase={
                section?.config?.highlighted_phrase ?? 'With a Conversation.'
            }
            description={
                section?.description ??
                "Tell us what you want to achieve. Whether you are building a brand, planning a digital campaign, creating media content or promoting a film, let's explore the possibilities together."
            }
            primaryCta={primaryCta}
            secondaryCta={secondaryCta}
            desktopMedia={heroMedia}
            breadcrumbs={breadcrumbs}
            height="compact"
            overlay="editorial-left"
            withTransparentHeaderOffset={headerOffset}
        />
    );
}
