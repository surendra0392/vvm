import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { PublicIcon } from '@/lib/public/icons';
import type {
    PublicFeatureItem,
    PublicSectionDto,
    PublicSectionTheme,
} from '@/types/public';

/**
 * Sticky Editorial Manifesto paired with borderless spotlight hairline rows (zero box soup).
 */
export function HomeDifferentiators({
    section,
    theme = 'light',
}: {
    section: PublicSectionDto;
    theme?: PublicSectionTheme;
}) {
    void theme;
    const features: PublicFeatureItem[] = (section.items ?? [])
        .filter((item) => Boolean(item.title))
        .map((item, idx) => ({
            id: `${section.section_key}-${idx}`,
            title: item.title ?? '',
            description: item.description,
            icon_key: item.icon_key,
            href: item.cta?.href ?? null,
            available: item.cta?.available,
        }));

    if (features.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="dark"
            spacing="lg"
            borderTop
            texture="grid"
        >
            <div className="grid grid-cols-1 gap-12 lg:grid-cols-12 lg:gap-16">
                <div className="lg:col-span-5">
                    <ScrollReveal className="lg:sticky lg:top-28">
                        <SectionHeading
                            eyebrow={section.eyebrow}
                            sectionNumber="09"
                            heading={section.heading ?? 'Why Brands Choose'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase
                            }
                            description={section.description}
                            theme="dark"
                        />
                    </ScrollReveal>
                </div>

                <div className="divide-y divide-white/10 border-y border-white/10 lg:col-span-7">
                    {features.map((item, idx) => (
                        <ScrollReveal key={item.id ?? idx} delay={idx * 0.05}>
                            <Tilt3DCard
                                maxTilt={0}
                                className="px-4 py-8 transition-colors duration-300 hover:bg-[#141310] sm:px-6"
                            >
                                <div className="relative z-10 flex items-start gap-6">
                                    <span className="font-display text-sm font-bold tracking-[0.22em] text-gold tabular-nums">
                                        {String(idx + 1).padStart(2, '0')}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-center justify-between gap-4">
                                            <h3 className="font-display text-xl font-semibold text-ivory transition-transform duration-300 group-hover:translate-x-1 group-hover:text-gold sm:text-2xl">
                                                {item.title}
                                            </h3>
                                            {item.icon_key ? (
                                                <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center border border-gold/25 bg-[#0a0a0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                                    <PublicIcon
                                                        name={item.icon_key}
                                                        className="h-4.5 w-4.5"
                                                    />
                                                </span>
                                            ) : null}
                                        </div>
                                        {item.description ? (
                                            <p className="mt-2.5 max-w-[54ch] text-sm leading-relaxed text-[#bdb7aa] sm:text-[15px]">
                                                {item.description}
                                            </p>
                                        ) : null}
                                    </div>
                                </div>
                            </Tilt3DCard>
                        </ScrollReveal>
                    ))}
                </div>
            </div>
        </PublicSection>
    );
}
