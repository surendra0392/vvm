import {
    Calendar,
    ChevronDown,
    ChevronUp,
    Film,
    Maximize2,
} from 'lucide-react';
import { useCallback, useState } from 'react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { StatisticsBand } from '@/components/public/content/statistics-band';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { VideoPresentation } from '@/components/public/media/video-presentation';
import { ProjectLightbox } from '@/components/public/portfolio/ProjectLightbox';
import {
    CardHeading,
    EyebrowLabel,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import { cn } from '@/lib/utils';
import type { PublicFilmCampaignDetail } from '@/types/film-promotions';

export function FilmCampaignShowcase({
    campaign,
    isPreview = false,
    defaultExpanded = false,
}: {
    campaign: PublicFilmCampaignDetail;
    isPreview?: boolean;
    defaultExpanded?: boolean;
}) {
    const [expanded, setExpanded] = useState(defaultExpanded || isPreview);
    const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);
    const handleLightboxClose = useCallback(() => setLightboxIndex(null), []);

    const visualPoster = campaign.poster_media ?? campaign.banner_media ?? null;
    const isPortraitPoster = Boolean(
        visualPoster?.aspect_ratio !== null &&
        visualPoster?.aspect_ratio !== undefined &&
        visualPoster.aspect_ratio < 1.05,
    );

    const hasExpandableDetails =
        campaign.campaign_overview_nodes.length > 0 ||
        campaign.stages.length > 0 ||
        campaign.gallery.length > 0 ||
        Boolean(campaign.video) ||
        campaign.metrics.length > 0 ||
        campaign.public_activities.length > 0;

    return (
        <article className="overflow-hidden rounded-md border border-white/15 bg-[#141414]">
            <div className="grid grid-cols-1 lg:grid-cols-12">
                <div className="relative bg-obsidian lg:col-span-4">
                    <div
                        className={cn(
                            'relative h-full w-full overflow-hidden',
                            isPortraitPoster
                                ? 'aspect-[3/4] bg-[#0B0B0B]'
                                : 'aspect-[4/3] lg:aspect-auto lg:min-h-[340px]',
                        )}
                    >
                        <ResponsiveImage
                            media={visualPoster}
                            altOverride={
                                visualPoster?.alt ||
                                `${campaign.film_title} campaign poster`
                            }
                            fallbackLabel={campaign.film_title}
                            objectFit={isPortraitPoster ? 'contain' : 'cover'}
                            sizes="(min-width: 1024px) 420px, 100vw"
                            className="h-full w-full"
                        />
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 bg-gradient-to-t from-obsidian/80 via-transparent to-transparent"
                        />
                        {campaign.stage_label ? (
                            <span className="absolute top-4 left-4 rounded-sm border border-gold/40 bg-obsidian/90 px-2.5 py-1 font-display text-[10px] font-semibold tracking-[0.16em] text-gold uppercase">
                                {campaign.stage_label}
                            </span>
                        ) : null}
                    </div>
                </div>

                <div className="flex flex-col justify-between gap-6 p-6 sm:p-8 lg:col-span-8">
                    <div>
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-silver">
                            {campaign.language || campaign.genre ? (
                                <span className="inline-flex items-center gap-1.5">
                                    <Film
                                        className="h-3.5 w-3.5 text-gold"
                                        aria-hidden="true"
                                    />
                                    <span>
                                        {[campaign.language, campaign.genre]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </span>
                            ) : null}
                            {campaign.release_date ? (
                                <span className="inline-flex items-center gap-1.5 tabular-nums">
                                    <Calendar
                                        className="h-3.5 w-3.5 text-gold"
                                        aria-hidden="true"
                                    />
                                    <span>{campaign.release_date}</span>
                                </span>
                            ) : null}
                            {campaign.production_house ? (
                                <span className="text-champagne">
                                    Production: {campaign.production_house}
                                </span>
                            ) : null}
                        </div>

                        <CardHeading className="mt-3 text-2xl text-ivory sm:text-3xl">
                            {campaign.film_title}
                        </CardHeading>

                        {campaign.title &&
                        campaign.title !== campaign.film_title ? (
                            <p className="mt-1 font-display text-xs font-semibold tracking-[0.14em] text-gold uppercase">
                                {campaign.title}
                            </p>
                        ) : null}

                        {campaign.short_description ? (
                            <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[#d8d3c8] sm:text-base">
                                {campaign.short_description}
                            </p>
                        ) : null}

                        {campaign.services.length > 0 ? (
                            <div className="mt-5 flex flex-wrap gap-2">
                                {campaign.services.map((svc) => (
                                    <span
                                        key={svc.slug}
                                        className="rounded-sm border border-white/15 bg-obsidian px-2.5 py-1 text-[11px] font-medium text-champagne"
                                    >
                                        {svc.name}
                                    </span>
                                ))}
                            </div>
                        ) : null}
                    </div>

                    <div className="flex flex-wrap items-center gap-3 border-t border-white/12 pt-5">
                        {campaign.portfolio_href && campaign.available ? (
                            <PublicButton
                                href={campaign.portfolio_href}
                                available={true}
                                variant="primary"
                                surface="dark"
                                size="md"
                                showArrow
                            >
                                {campaign.has_case_study
                                    ? 'View Full Case Study'
                                    : 'View Project Details'}
                            </PublicButton>
                        ) : null}

                        {hasExpandableDetails && !isPreview ? (
                            <button
                                type="button"
                                aria-expanded={expanded}
                                onClick={() => setExpanded((prev) => !prev)}
                                className="inline-flex items-center gap-2 rounded-sm border border-white/20 px-4 py-2.5 font-display text-xs font-semibold tracking-[0.14em] text-ivory uppercase transition-colors hover:border-gold hover:text-gold focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold"
                            >
                                <span>
                                    {expanded
                                        ? 'Hide Campaign Details'
                                        : 'Inspect Campaign Details'}
                                </span>
                                {expanded ? (
                                    <ChevronUp
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                ) : (
                                    <ChevronDown
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                )}
                            </button>
                        ) : null}
                    </div>
                </div>
            </div>

            {expanded && hasExpandableDetails ? (
                <div className="space-y-10 border-t border-white/12 bg-obsidian/60 p-6 sm:p-8">
                    {campaign.campaign_overview_nodes.length > 0 ? (
                        <div className="max-w-3xl">
                            <EyebrowLabel tone="dark" className="mb-3">
                                Campaign Overview
                            </EyebrowLabel>
                            <RichTextRenderer
                                nodes={campaign.campaign_overview_nodes}
                                theme="dark"
                            />
                        </div>
                    ) : null}

                    {campaign.stages.length > 0 ? (
                        <div>
                            <EyebrowLabel tone="dark" className="mb-4">
                                Promotional Stages
                            </EyebrowLabel>
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                {campaign.stages.map((stage, sIdx) => (
                                    <div
                                        key={`${campaign.slug}-st-${sIdx}`}
                                        className="rounded-sm border border-white/12 bg-[#141414] p-4"
                                    >
                                        <p className="font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase">
                                            0{sIdx + 1} · {stage.title}
                                        </p>
                                        {stage.description ? (
                                            <p className="mt-2 text-xs leading-relaxed text-[#d8d3c8]">
                                                {stage.description}
                                            </p>
                                        ) : null}
                                    </div>
                                ))}
                            </div>
                        </div>
                    ) : null}

                    {campaign.video ? (
                        <div>
                            <EyebrowLabel tone="dark" className="mb-4">
                                Campaign Video & Promo
                            </EyebrowLabel>
                            <div className="max-w-3xl">
                                <VideoPresentation
                                    source={campaign.video.source}
                                    poster={campaign.video.poster}
                                    title={campaign.video.title}
                                    caption={campaign.video.caption}
                                />
                            </div>
                        </div>
                    ) : null}

                    {campaign.gallery.length > 0 ? (
                        <div>
                            <EyebrowLabel tone="dark" className="mb-4">
                                Approved Campaign Gallery
                            </EyebrowLabel>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {campaign.gallery.map((gItem, gIdx) => (
                                    <button
                                        key={`${campaign.slug}-gal-${gItem.media.id}-${gIdx}`}
                                        type="button"
                                        onClick={() => setLightboxIndex(gIdx)}
                                        aria-label={`Inspect campaign image ${gIdx + 1}: ${gItem.caption ?? gItem.media.alt ?? campaign.film_title}`}
                                        className="group relative aspect-[4/3] overflow-hidden rounded-sm border border-white/12 bg-[#141414] text-left transition-colors hover:border-gold/55 focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold"
                                    >
                                        <ResponsiveImage
                                            media={gItem.media}
                                            altOverride={
                                                gItem.media.alt ||
                                                campaign.film_title
                                            }
                                            fallbackLabel={campaign.film_title}
                                            objectFit={gItem.fit}
                                            sizes="(min-width: 1024px) 360px, 100vw"
                                            className="h-full w-full"
                                        />
                                        <span
                                            aria-hidden="true"
                                            className="absolute right-2.5 bottom-2.5 inline-flex h-8 w-8 items-center justify-center rounded-full border border-gold/40 bg-obsidian/85 text-gold transition-colors group-hover:bg-gold group-hover:text-obsidian"
                                        >
                                            <Maximize2 className="h-3.5 w-3.5" />
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <ProjectLightbox
                                items={campaign.gallery}
                                activeIndex={lightboxIndex}
                                onChangeIndex={setLightboxIndex}
                                onClose={handleLightboxClose}
                                projectTitle={campaign.film_title}
                            />
                        </div>
                    ) : null}

                    {campaign.metrics.length > 0 ? (
                        <div>
                            <StatisticsBand
                                theme="dark"
                                illustrativeLabel={
                                    isPreview
                                        ? 'Campaign Metrics (Preview Only)'
                                        : 'Verified Public Campaign Outcomes'
                                }
                                items={campaign.metrics
                                    .filter((m) =>
                                        isPreview
                                            ? true
                                            : m.is_verified !== false,
                                    )
                                    .map((m) => ({
                                        label: m.label,
                                        value: String(m.display_value ?? ''),
                                        unit: m.unit,
                                        description: m.measurement_period,
                                        verified:
                                            m.is_verified !== undefined
                                                ? m.is_verified
                                                : true,
                                    }))}
                            />
                        </div>
                    ) : null}
                </div>
            ) : null}
        </article>
    );
}
