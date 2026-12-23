import { ArrowDownRight } from 'lucide-react';
import { useRef } from 'react';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { CardHeading } from '@/components/public/typography/typography';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';
import { GSAP_EASE } from '@/lib/motion/easing';
import { MOTION_DURATIONS, SCROLL_TRIGGER_DEFAULTS } from '@/lib/motion/tokens';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicSectionDto } from '@/types/public';

const STAGE_ANCHORS: Record<string, string> = {
    pre_release: '#stage-pre-release',
    theatrical_release: '#stage-theatrical-release',
    post_release: '#stage-post-release',
};

export function FilmLifecycleOverview({
    section,
}: {
    section: PublicSectionDto;
}) {
    const stages = (section.items ?? []).filter((item) => item.title);
    const lifecycleRef = useRef<HTMLOListElement>(null);

    useCinematicScene(
        lifecycleRef,
        ({ desktop, gsap }) => {
            if (!desktop || !lifecycleRef.current) {
                return;
            }

            const rect = lifecycleRef.current.getBoundingClientRect();
            if (rect.top <= window.innerHeight * 0.9) {
                return;
            }

            const lines = lifecycleRef.current.querySelectorAll<HTMLElement>(
                '[data-lifecycle-connector]',
            );
            if (lines.length === 0) {
                return;
            }

            gsap.from(lines, {
                scaleX: 0,
                transformOrigin: 'left center',
                duration: MOTION_DURATIONS.reveal,
                stagger: 0.14,
                ease: GSAP_EASE.editorial,
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: lifecycleRef.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
            });
        },
        [stages.length],
    );

    if (stages.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="dark"
            spacing="lg"
            borderTop
            borderBottom
            className="scroll-mt-24"
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow ?? 'PROMOTIONAL LIFECYCLE'}
                    sectionNumber="03"
                    heading={section.heading ?? 'Three Stages.'}
                    highlightedPhrase={
                        section.config?.highlighted_phrase ??
                        'One Connected Campaign.'
                    }
                    description={section.description}
                    align="split"
                    theme="dark"
                    className="mb-12"
                />
            </ScrollReveal>

            <nav aria-label="Film promotion lifecycle stages">
                <ol
                    ref={lifecycleRef}
                    className="relative grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8"
                >
                    {stages.map((stage, idx) => {
                        const stageNumber =
                            stage.config?.stage_number ??
                            stage.subtitle ??
                            String(idx + 1).padStart(2, '0');
                        const stageKey = stage.config?.stage_key;
                        const anchorHref =
                            (stageKey ? STAGE_ANCHORS[stageKey] : undefined) ??
                            (stage.cta?.href?.includes('#')
                                ? `#${stage.cta.href.split('#')[1]}`
                                : `#stage-${idx + 1}`);

                        return (
                            <li
                                key={`${section.section_key}-${idx}`}
                                className="relative flex flex-col"
                            >
                                {idx < stages.length - 1 ? (
                                    <span
                                        aria-hidden="true"
                                        data-lifecycle-connector
                                        className="pointer-events-none absolute top-11 right-[-2rem] hidden h-px w-8 bg-gold/45 md:block"
                                    />
                                ) : null}

                                <ScrollReveal
                                    delay={idx * 0.06}
                                    className="vvm-spotlight-card flex h-full flex-col justify-between border border-white/12 bg-[#12110f] p-7 transition-colors duration-300 hover:border-gold/55 sm:p-8"
                                >
                                    <div>
                                        <div className="flex items-center justify-between gap-4 border-b border-white/10 pb-4">
                                            <span className="font-display text-3xl font-bold tracking-tight text-gold tabular-nums sm:text-4xl">
                                                {stageNumber}
                                            </span>
                                            {stage.icon_key ? (
                                                <span className="inline-flex h-10 w-10 items-center justify-center rounded-sm border border-gold/30 bg-obsidian text-gold">
                                                    <PublicIcon
                                                        name={stage.icon_key}
                                                        className="h-4 w-4"
                                                    />
                                                </span>
                                            ) : null}
                                        </div>

                                        <CardHeading className="mt-5 text-ivory">
                                            {stage.title}
                                        </CardHeading>

                                        {stage.description ? (
                                            <p className="mt-2.5 text-sm leading-relaxed text-[#d8d3c8]">
                                                {stage.description}
                                            </p>
                                        ) : null}
                                    </div>

                                    <a
                                        href={anchorHref}
                                        className={cn(
                                            'mt-6 inline-flex items-center gap-2 border-t border-white/10 pt-4 font-display text-xs font-semibold tracking-[0.16em] text-gold uppercase transition-colors hover:text-champagne focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-gold',
                                        )}
                                    >
                                        <span>
                                            {stage.cta?.label ??
                                                'View Stage Capabilities'}
                                        </span>
                                        <ArrowDownRight
                                            className="h-4 w-4"
                                            aria-hidden="true"
                                        />
                                    </a>
                                </ScrollReveal>
                            </li>
                        );
                    })}
                </ol>
            </nav>
        </PublicSection>
    );
}
