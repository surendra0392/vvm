import { ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { CardHeading } from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import type {
    PublicSectionDto,
    PublicSectionTheme,
    PublicServiceSummary,
} from '@/types/public';

/**
 * Editorial Full-Width Horizontal Discipline Ledger (breaks boxy 3-column repetition).
 * Each row spotlights on cursor hover with animated left gold accent bar and giant ghost index.
 */
export function HomeBusinessVerticals({
    section,
    services = [],
    theme = 'graphite',
}: {
    section: PublicSectionDto;
    services?: PublicServiceSummary[];
    theme?: PublicSectionTheme;
}) {
    void theme;
    const items = (section.items ?? []).filter((item) => Boolean(item.title));
    if (items.length === 0) {
        return null;
    }

    const serviceBySlug = new Map(services.map((svc) => [svc.slug, svc]));

    return (
        <PublicSection
            id={section.section_key}
            theme="graphite"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="03"
                    heading={section.heading ?? 'Three Disciplines.'}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    theme="dark"
                    className="mb-14"
                />
            </ScrollReveal>

            <div className="divide-y divide-white/10 border-y border-white/10">
                {items.map((item, idx) => {
                    const slugs = item.config?.related_service_slugs ?? [];
                    const matchedServices = slugs
                        .map((slug) => serviceBySlug.get(slug))
                        .filter((svc): svc is PublicServiceSummary =>
                            Boolean(svc),
                        );
                    const indexText =
                        item.subtitle ?? String(idx + 1).padStart(2, '0');
                    const href = item.cta?.href ?? '/services';
                    const available = item.cta?.available !== false;

                    return (
                        <ScrollReveal
                            key={`${section.section_key}-${idx}`}
                            preset="tiltUp"
                            delay={idx * 0.06}
                        >
                            <Tilt3DCard
                                maxTilt={0}
                                cursorLabel="EXPLORE"
                                className="transition-colors duration-500 hover:bg-[#171511]"
                            >
                                <article className="relative z-10 grid grid-cols-1 items-center gap-6 px-4 py-10 sm:px-8 lg:grid-cols-12 lg:gap-10 lg:py-12">
                                    {/* Animated left champagne bar on hover */}
                                    <span
                                        aria-hidden="true"
                                        className="pointer-events-none absolute inset-y-0 left-0 w-[2px] origin-top scale-y-0 bg-gold transition-transform duration-500 ease-[var(--ease-cinema)] group-hover:scale-y-100"
                                    />

                                    <div className="flex items-center gap-5 lg:col-span-2">
                                        <span className="vvm-text-stroke font-display text-4xl leading-none font-black tabular-nums transition-all duration-300 group-hover:text-gold sm:text-5xl">
                                            {indexText}
                                        </span>
                                        {item.icon_key ? (
                                            <span className="inline-flex h-11 w-11 shrink-0 items-center justify-center border border-gold/30 bg-[#0d0c0a] text-gold transition-colors duration-300 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                                <PublicIcon
                                                    name={item.icon_key}
                                                    className="h-5 w-5"
                                                />
                                            </span>
                                        ) : null}
                                    </div>

                                    <div className="lg:col-span-3">
                                        <CardHeading
                                            as="h3"
                                            className="text-2xl text-ivory transition-transform duration-300 group-hover:translate-x-1 group-hover:text-gold sm:text-3xl"
                                        >
                                            {item.title}
                                        </CardHeading>
                                    </div>

                                    <div className="space-y-4 lg:col-span-5">
                                        {item.description ? (
                                            <p className="text-sm leading-relaxed text-[#c6c0b4]">
                                                {item.description}
                                            </p>
                                        ) : null}

                                        {matchedServices.length > 0 ? (
                                            <ul
                                                aria-label={`${item.title} disciplines`}
                                                className="flex flex-wrap gap-1.5"
                                            >
                                                {matchedServices.map((svc) => (
                                                    <li
                                                        key={svc.slug}
                                                        className="border border-gold/20 bg-[#0d0c0a]/80 px-2.5 py-1 font-display text-[10px] font-medium tracking-[0.09em] whitespace-nowrap text-[#d4cec2] uppercase"
                                                    >
                                                        {svc.name}
                                                    </li>
                                                ))}
                                            </ul>
                                        ) : null}
                                    </div>

                                    <div className="flex lg:col-span-2 lg:justify-end">
                                        <PublicLink
                                            href={href}
                                            available={available}
                                            external={item.cta?.is_external}
                                            aria-label={
                                                item.cta?.label ??
                                                `Explore ${item.title}`
                                            }
                                            className="inline-flex h-12 w-12 items-center justify-center rounded-full border border-gold/40 bg-[#0b0a08] text-gold transition-all duration-300 group-hover:rotate-45 group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian"
                                        >
                                            <ArrowUpRight className="h-5 w-5" />
                                        </PublicLink>
                                    </div>
                                </article>
                            </Tilt3DCard>
                        </ScrollReveal>
                    );
                })}
            </div>
        </PublicSection>
    );
}
