import { ArrowRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    EyebrowLabel,
    LeadText,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { PublicIndustrySummary, PublicSectionDto } from '@/types/public';

export function FilmPromotionsIntroduction({
    section,
    filmIndustry,
}: {
    section: PublicSectionDto;
    filmIndustry: PublicIndustrySummary | null;
}) {
    const sectorCta = section.items?.find((item) => item.cta)?.cta ?? null;

    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
                    <div className="lg:col-span-5">
                        <SectionHeading
                            eyebrow={
                                section.eyebrow ?? 'ENTERTAINMENT MARKETING'
                            }
                            sectionNumber="02"
                            heading={section.heading ?? 'Beyond the Screen.'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase ??
                                'Into the Conversation.'
                            }
                            theme="light"
                        />
                        <div className="mt-6 h-px w-20 bg-gold/55" />
                    </div>

                    <div className="space-y-6 lg:col-span-7">
                        {section.description ? (
                            <LeadText className="text-[#e4decb]">
                                {section.description}
                            </LeadText>
                        ) : null}

                        {section.body_nodes && section.body_nodes.length > 0 ? (
                            <RichTextRenderer
                                nodes={section.body_nodes}
                                theme="dark"
                            />
                        ) : null}

                        {filmIndustry ? (
                            <div className="mt-4 flex flex-col gap-3 border border-gold/25 bg-[#12110f] p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <EyebrowLabel
                                        tone="dark"
                                        className="text-gold"
                                    >
                                        Sector Context vs Promotional Execution
                                    </EyebrowLabel>
                                    <p className="mt-1 text-sm leading-relaxed text-[#c6c0b4]">
                                        Exploring broader entertainment sector
                                        communication needs rather than a film
                                        release rollout?
                                    </p>
                                </div>
                                <PublicLink
                                    href={filmIndustry.href}
                                    available={filmIndustry.available !== false}
                                    className="inline-flex shrink-0 items-center gap-2 font-display text-xs font-semibold tracking-[0.14em] text-gold uppercase underline-offset-4 hover:text-champagne hover:underline"
                                >
                                    <span>
                                        {sectorCta?.label ??
                                            'Film & Entertainment Sector'}
                                    </span>
                                    <ArrowRight
                                        className="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                </PublicLink>
                            </div>
                        ) : null}
                    </div>
                </div>
            </ScrollReveal>
        </PublicSection>
    );
}
