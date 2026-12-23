import { ExternalLink, Sparkles } from 'lucide-react';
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
import type { PublicFilmCollaboration } from '@/types/film-promotions';
import type { PublicSectionDto } from '@/types/public';

export function FilmCollaborationsSection({
    section,
    collaborations = [],
}: {
    section: PublicSectionDto;
    collaborations?: PublicFilmCollaboration[];
}) {
    const media =
        section.media?.featured?.[0] ?? section.media?.hero?.[0] ?? null;
    const allItems = section.items ?? [];
    const memeItems = allItems.filter(
        (item) => item.subtitle?.toLowerCase() === 'meme marketing',
    );
    const generalItems = allItems.filter((item) => !memeItems.includes(item));

    return (
        <PublicSection
            id={section.section_key}
            theme="graphite"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <div className="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-14">
                    <div className="lg:col-span-7">
                        <SectionHeading
                            eyebrow={
                                section.eyebrow ??
                                'CELEBRITY, CREATORS & MEME MARKETING'
                            }
                            sectionNumber="07"
                            heading={section.heading ?? 'The Right Voices.'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase ??
                                'Meaningful Audience Connections.'
                            }
                            description={section.description}
                            theme="dark"
                            className="mb-8"
                        />

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            {generalItems.map((item, idx) => (
                                <div
                                    key={`${section.section_key}-collab-${idx}`}
                                    className="vvm-spotlight-card flex items-start gap-3.5 border border-white/12 bg-[#0c0b09]/80 p-4 transition-colors hover:border-gold/45"
                                >
                                    {item.icon_key ? (
                                        <span className="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-sm border border-gold/30 bg-[#141414] text-gold">
                                            <PublicIcon
                                                name={item.icon_key}
                                                className="h-4 w-4"
                                            />
                                        </span>
                                    ) : null}
                                    <p className="text-sm font-medium text-ivory">
                                        {item.title}
                                    </p>
                                </div>
                            ))}
                        </div>

                        {memeItems.length > 0 ? (
                            <div className="mt-6 rounded-md border border-gold/30 bg-obsidian/85 p-6">
                                <div className="flex items-center gap-2">
                                    <Sparkles
                                        className="h-4 w-4 text-gold"
                                        aria-hidden="true"
                                    />
                                    <EyebrowLabel tone="dark">
                                        Meme Marketing & Digital Culture
                                    </EyebrowLabel>
                                </div>
                                <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    {memeItems.map((meme, idx) => (
                                        <div
                                            key={`${section.section_key}-meme-${idx}`}
                                        >
                                            <p className="font-display text-sm font-semibold text-ivory">
                                                {meme.title}
                                            </p>
                                            {meme.description ? (
                                                <p className="mt-1 text-xs leading-relaxed text-[#d8d3c8]">
                                                    {meme.description}
                                                </p>
                                            ) : null}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ) : null}
                    </div>

                    <div className="lg:sticky lg:top-28 lg:col-span-5">
                        {media ? (
                            <ImageReveal
                                variant="mask-up"
                                className="aspect-[4/3] rounded-[2px] border border-white/12 bg-obsidian lg:aspect-[5/6]"
                            >
                                <ResponsiveImage
                                    media={media}
                                    altOverride={
                                        media.alt ||
                                        'Film celebrity and creator collaborations visual'
                                    }
                                    fallbackLabel="Collaborations & Creators"
                                    loadingOverride="eager"
                                    sizes="(min-width: 1024px) 520px, 100vw"
                                    className="h-full w-full"
                                />
                            </ImageReveal>
                        ) : null}
                    </div>
                </div>

                {collaborations.length > 0 ? (
                    <div className="mt-12 border-t border-white/12 pt-10">
                        <EyebrowLabel tone="dark" className="mb-6">
                            Approved Campaign Collaborations
                        </EyebrowLabel>
                        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                            {collaborations.map((collab) => (
                                <article
                                    key={collab.id}
                                    className="flex flex-col justify-between rounded-md border border-white/12 bg-obsidian p-5"
                                >
                                    <div className="flex items-start gap-4">
                                        {collab.portrait_media ? (
                                            <div className="h-14 w-14 shrink-0 overflow-hidden rounded-sm border border-gold/25">
                                                <ResponsiveImage
                                                    media={
                                                        collab.portrait_media
                                                    }
                                                    altOverride={collab.title}
                                                    fallbackLabel={collab.title}
                                                    sizes="56px"
                                                    className="h-full w-full"
                                                />
                                            </div>
                                        ) : null}
                                        <div>
                                            <p className="font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase">
                                                {collab.role}
                                            </p>
                                            <CardHeading className="mt-1 text-base text-ivory">
                                                {collab.title}
                                            </CardHeading>
                                            <p className="mt-1 text-xs text-silver">
                                                Campaign: {collab.film_title}
                                            </p>
                                        </div>
                                    </div>

                                    {collab.description ? (
                                        <p className="mt-4 text-sm leading-relaxed text-[#d8d3c8]">
                                            {collab.description}
                                        </p>
                                    ) : null}

                                    {collab.external_url &&
                                    isSafePublicHref(collab.external_url) ? (
                                        <a
                                            href={collab.external_url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider text-gold uppercase hover:underline"
                                        >
                                            <span>View Collaboration</span>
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
