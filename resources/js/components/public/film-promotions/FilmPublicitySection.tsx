import { Calendar, ExternalLink } from 'lucide-react';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    CardHeading,
    EyebrowLabel,
} from '@/components/public/typography/typography';
import { PublicIcon } from '@/lib/public/icons';
import { isSafePublicHref } from '@/lib/public/links';
import type { PublicFilmMediaCoverage } from '@/types/film-promotions';
import type { PublicSectionDto } from '@/types/public';

export function FilmPublicitySection({
    section,
    mediaCoverage = [],
}: {
    section: PublicSectionDto;
    mediaCoverage?: PublicFilmMediaCoverage[];
}) {
    const media =
        section.media?.featured?.[0] ?? section.media?.hero?.[0] ?? null;
    const capabilities = section.items ?? [];

    return (
        <PublicSection
            id={section.section_key}
            theme="dark"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <div className="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-14">
                    <div className="lg:sticky lg:top-28 lg:col-span-6">
                        {media ? (
                            <ImageReveal
                                variant="scale-settle"
                                className="aspect-[4/3] rounded-[2px] border border-white/12 bg-obsidian"
                            >
                                <ResponsiveImage
                                    media={media}
                                    altOverride={
                                        media.alt ||
                                        'Film press meet and publicity coordination visual'
                                    }
                                    fallbackLabel="Film Media & Publicity"
                                    loadingOverride="eager"
                                    sizes="(min-width: 1024px) 580px, 100vw"
                                    className="h-full w-full"
                                />
                            </ImageReveal>
                        ) : null}
                    </div>

                    <div className="lg:col-span-6">
                        <SectionHeading
                            eyebrow={
                                section.eyebrow ?? 'FILM MEDIA & PUBLICITY'
                            }
                            sectionNumber="08"
                            heading={section.heading ?? 'Stories That Travel'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase ??
                                'Beyond the Screen.'
                            }
                            description={section.description}
                            theme="dark"
                            className="mb-8"
                        />

                        <ul className="space-y-3.5">
                            {capabilities.map((item, idx) => (
                                <li
                                    key={`${section.section_key}-pub-${idx}`}
                                    className="vvm-spotlight-card flex items-start gap-3.5 border border-white/12 bg-[#12110f] p-4 transition-colors hover:border-gold/45"
                                >
                                    {item.icon_key ? (
                                        <span className="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-sm border border-gold/30 bg-obsidian text-gold">
                                            <PublicIcon
                                                name={item.icon_key}
                                                className="h-4 w-4"
                                            />
                                        </span>
                                    ) : null}
                                    <div>
                                        <p className="text-sm font-medium text-ivory sm:text-base">
                                            {item.title}
                                        </p>
                                        {item.description ? (
                                            <p className="mt-1 text-xs leading-relaxed text-[#d8d3c8]">
                                                {item.description}
                                            </p>
                                        ) : null}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                {mediaCoverage.length > 0 ? (
                    <div className="mt-12 border-t border-white/12 pt-10">
                        <EyebrowLabel tone="dark" className="mb-6">
                            Verified Campaign Media & Press Highlights
                        </EyebrowLabel>
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                            {mediaCoverage.map((coverage) => (
                                <article
                                    key={coverage.id}
                                    className="flex flex-col justify-between rounded-md border border-white/12 bg-[#141414] p-5"
                                >
                                    <div>
                                        {coverage.thumbnail ? (
                                            <div className="mb-4 aspect-[16/10] overflow-hidden rounded-sm border border-white/10">
                                                <ResponsiveImage
                                                    media={coverage.thumbnail}
                                                    altOverride={coverage.title}
                                                    fallbackLabel={
                                                        coverage.title
                                                    }
                                                    sizes="(min-width: 1024px) 380px, 100vw"
                                                    className="h-full w-full"
                                                />
                                            </div>
                                        ) : null}

                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="rounded-sm border border-gold/35 bg-obsidian px-2 py-0.5 font-display text-[10px] font-semibold tracking-[0.14em] text-gold uppercase">
                                                {coverage.coverage_kind}
                                            </span>
                                            {coverage.published_date ? (
                                                <span className="inline-flex items-center gap-1 text-xs text-silver tabular-nums">
                                                    <Calendar
                                                        className="h-3 w-3 text-gold"
                                                        aria-hidden="true"
                                                    />
                                                    {coverage.published_date}
                                                </span>
                                            ) : null}
                                        </div>

                                        <CardHeading className="mt-3 text-base text-ivory">
                                            {coverage.title}
                                        </CardHeading>

                                        <p className="mt-1 text-xs text-silver">
                                            Campaign: {coverage.film_title}
                                        </p>

                                        {coverage.description ? (
                                            <p className="mt-2.5 text-sm leading-relaxed text-[#d8d3c8]">
                                                {coverage.description}
                                            </p>
                                        ) : null}
                                    </div>

                                    {coverage.external_url &&
                                    isSafePublicHref(coverage.external_url) ? (
                                        <a
                                            href={coverage.external_url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="mt-4 inline-flex items-center gap-1.5 border-t border-white/10 pt-3 text-xs font-semibold tracking-wider text-gold uppercase hover:underline"
                                        >
                                            <span>Open Coverage Record</span>
                                            <ExternalLink
                                                className="h-3.5 w-3.5"
                                                aria-hidden="true"
                                            />
                                        </a>
                                    ) : null}
                                </article>
                            ))}
                        </div>
                    </div>
                ) : null}
            </ScrollReveal>
        </PublicSection>
    );
}
