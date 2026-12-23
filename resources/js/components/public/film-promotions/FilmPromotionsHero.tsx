import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import type { ContextualEnquiryCta } from '@/types/catalog';
import type { PublicBreadcrumbItem, PublicSectionDto } from '@/types/public';

export function FilmPromotionsHero({
    section,
    breadcrumbs,
    contextualCta,
    isPreview = false,
    headerOffset = true,
}: {
    section: PublicSectionDto;
    breadcrumbs: PublicBreadcrumbItem[];
    contextualCta: ContextualEnquiryCta;
    isPreview?: boolean;
    headerOffset?: boolean;
}) {
    const heroMedia =
        section.media?.hero?.[0] ?? section.media?.featured?.[0] ?? null;
    const mobileMedia = section.media?.mobile_hero?.[0] ?? null;
    const primaryCta = section.items?.find((item) => item.cta)?.cta ?? {
        label: contextualCta.label,
        href: contextualCta.href,
        is_external: contextualCta.is_external,
        available: contextualCta.available,
    };
    const rawSecondaryCta = section.config?.secondary_cta ?? {
        label: 'Explore Our Approach',
        href: '#film-lifecycle-overview',
        available: true,
    };
    const secondaryCta =
        isPreview && rawSecondaryCta.href.includes('#')
            ? {
                  ...rawSecondaryCta,
                  href: `#${rawSecondaryCta.href.split('#')[1]}`,
              }
            : rawSecondaryCta;

    const baseEyebrow = section.eyebrow ?? 'FILM & ENTERTAINMENT PROMOTIONS';
    const supportingStages =
        section.subheading ?? 'PRE-RELEASE · THEATRICAL RELEASE · POST-RELEASE';

    return (
        <CinematicHero
            eyebrow={`${baseEyebrow} · ${supportingStages}`}
            heading={section.heading ?? 'Every Story Deserves'}
            highlightedPhrase={
                section.config?.highlighted_phrase ?? 'an Audience.'
            }
            description={section.description}
            desktopMedia={heroMedia}
            mobileMedia={mobileMedia}
            primaryCta={primaryCta}
            secondaryCta={secondaryCta}
            breadcrumbs={breadcrumbs}
            withTransparentHeaderOffset={headerOffset}
            overlay="editorial-left"
            height="media"
        />
    );
}
