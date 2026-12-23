import { CinematicHero } from '@/components/public/heroes/cinematic-hero';
import {
    HeroSlider,
    type HeroSlide,
} from '@/components/public/heroes/hero-slider';
import type { PublicSectionDto } from '@/types/public';

export function HomeHero({
    section,
    headerOffset = true,
}: {
    section: PublicSectionDto;
    headerOffset?: boolean;
}) {
    const items = section.items ?? [];
    const slideItems = items.filter((item) => item.item_type === 'slide');
    const fallbackDesktopMedia =
        section.media?.hero?.[0] ?? section.media?.featured?.[0] ?? null;
    const fallbackMobileMedia = section.media?.mobile_hero?.[0] ?? null;

    if (slideItems.length <= 1) {
        const single = slideItems[0];
        const primaryCta = single?.cta ?? items.find((i) => i.cta)?.cta ?? null;
        const secondaryCta = single?.config?.secondary_cta ?? null;

        return (
            <CinematicHero
                eyebrow={single?.subtitle ?? section.eyebrow}
                heading={single?.title ?? section.heading ?? ''}
                highlightedPhrase={
                    single?.config?.highlighted_phrase ??
                    section.config?.highlighted_phrase ??
                    null
                }
                description={single?.description ?? section.description}
                desktopMedia={
                    single?.media?.hero?.[0] ??
                    single?.media?.featured?.[0] ??
                    fallbackDesktopMedia
                }
                mobileMedia={
                    single?.media?.mobile_hero?.[0] ?? fallbackMobileMedia
                }
                primaryCta={primaryCta}
                secondaryCta={secondaryCta}
                className={headerOffset ? 'md:pt-20' : undefined}
            />
        );
    }

    const slides: HeroSlide[] = slideItems.map((item, idx) => ({
        id: `${section.section_key}-slide-${idx}`,
        eyebrow: item.subtitle ?? section.eyebrow,
        heading: item.title ?? section.heading ?? '',
        highlightedPhrase: item.config?.highlighted_phrase ?? null,
        description: item.description ?? section.description,
        primaryCta: item.cta ?? null,
        secondaryCta: item.config?.secondary_cta ?? null,
        desktopMedia:
            item.media?.hero?.[0] ??
            item.media?.featured?.[0] ??
            fallbackDesktopMedia,
        mobileMedia: item.media?.mobile_hero?.[0] ?? fallbackMobileMedia,
    }));

    return (
        <HeroSlider
            slides={slides}
            autoplay={section.config?.autoplay !== false}
            intervalMs={section.config?.interval_ms ?? 5500}
            headerOffset={headerOffset}
            ariaLabel="Visual Vibe Media highlights"
        />
    );
}
