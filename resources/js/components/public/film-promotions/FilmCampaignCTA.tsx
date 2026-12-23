import { CtaSection } from '@/components/public/sections/cta-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import type { ContextualEnquiryCta } from '@/types/catalog';
import type { PublicSectionDto } from '@/types/public';

export function FilmCampaignCTA({
    section,
    contextualCta,
}: {
    section?: PublicSectionDto | null;
    contextualCta: ContextualEnquiryCta;
}) {
    const ctas = (section?.items ?? [])
        .map((item) => item.cta)
        .filter((cta): cta is NonNullable<typeof cta> => Boolean(cta));

    const primaryCta = ctas[0] ?? {
        label: contextualCta.label || 'Discuss Your Film Campaign',
        href: contextualCta.href,
        is_external: contextualCta.is_external,
        available: contextualCta.available,
    };

    const secondaryCta = section?.config?.secondary_cta ?? ctas[1] ?? null;

    return (
        <div id={section?.section_key ?? 'film-campaign-cta'}>
            <ScrollReveal>
                <CtaSection
                    eyebrow={section?.eyebrow ?? "LET'S PROMOTE YOUR NEXT FILM"}
                    heading={section?.heading ?? 'Your Film. Your Story.'}
                    highlightedPhrase={
                        section?.config?.highlighted_phrase ??
                        "Let's Make It Visible."
                    }
                    description={
                        section?.description ??
                        'Whether you are planning a first-look announcement, preparing for theatrical release or developing a continued promotional campaign, tell us about your film and the audience you want to reach.'
                    }
                    primaryCta={primaryCta}
                    secondaryCta={secondaryCta}
                    variant="champagne"
                    media={
                        section?.media?.featured?.[0] ??
                        section?.media?.hero?.[0] ??
                        null
                    }
                    align="split"
                />
            </ScrollReveal>
        </div>
    );
}
