import { ArrowRight } from 'lucide-react';
import { useRef } from 'react';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';
import { GSAP_EASE } from '@/lib/motion/easing';
import { MOTION_DURATIONS, SCROLL_TRIGGER_DEFAULTS } from '@/lib/motion/tokens';
import { PublicIcon } from '@/lib/public/icons';
import { cn } from '@/lib/utils';
import type { PublicProcessStep } from '@/types/public';

/**
 * CMS-driven architectural process rail with GSAP spine-draw choreography,
 * glowing orbital icon rings, and crisp dark-gallery hover feedback.
 */
export function ProcessSteps({
    steps,
    theme = 'dark',
    className,
}: {
    steps: PublicProcessStep[];
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;
    const listRef = useRef<HTMLOListElement>(null);

    useCinematicScene(
        listRef,
        ({ desktop, gsap }) => {
            if (!desktop || !listRef.current || steps.length === 0) {
                return;
            }

            const rect = listRef.current.getBoundingClientRect();
            if (rect.top <= window.innerHeight * 0.9) {
                return;
            }

            const badges = listRef.current.querySelectorAll<HTMLElement>(
                '[data-process-badge]',
            );
            const connectors = listRef.current.querySelectorAll<HTMLElement>(
                '[data-process-connector]',
            );

            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: listRef.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
            });

            if (badges.length > 0) {
                tl.from(badges, {
                    scale: 0.88,
                    duration: MOTION_DURATIONS.ui,
                    stagger: 0.05,
                    ease: GSAP_EASE.editorial,
                    clearProps: 'transform',
                });
            }

            if (connectors.length > 0) {
                tl.from(
                    connectors,
                    {
                        scaleX: 0,
                        transformOrigin: 'left center',
                        duration: MOTION_DURATIONS.ui,
                        stagger: 0.05,
                        ease: GSAP_EASE.editorial,
                        clearProps: 'transform',
                    },
                    0.06,
                );
            }
        },
        [steps.length],
    );

    if (steps.length === 0) {
        return null;
    }

    return (
        <ol
            ref={listRef}
            className={cn(
                'grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-5 lg:gap-5',
                className,
            )}
        >
            {steps.map((step, idx) => {
                const isLast = idx === steps.length - 1;
                return (
                    <li
                        key={`${step.step}-${step.title}`}
                        className="group relative flex gap-5 lg:flex-col lg:gap-5"
                    >
                        <div className="flex flex-col items-center lg:flex-row lg:items-center lg:gap-3">
                            <span
                                data-process-badge
                                className="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-gold/55 bg-[#0c0b09] text-gold shadow-[0_0_24px_rgba(217,185,120,0.12)] transition-all duration-300 group-hover:scale-105 group-hover:border-champagne group-hover:bg-gold group-hover:text-obsidian group-hover:shadow-[0_0_32px_rgba(217,185,120,0.42)]"
                            >
                                {step.icon_key ? (
                                    <PublicIcon
                                        name={step.icon_key}
                                        className="h-5 w-5"
                                    />
                                ) : (
                                    <span className="font-display text-sm font-bold tabular-nums">
                                        {step.step}
                                    </span>
                                )}
                            </span>

                            {!isLast ? (
                                <span
                                    aria-hidden="true"
                                    className="mt-2 w-px flex-1 bg-gradient-to-b from-gold/40 to-gold/10 lg:hidden"
                                />
                            ) : null}

                            {!isLast ? (
                                <div
                                    aria-hidden="true"
                                    className="hidden flex-1 items-center lg:flex"
                                >
                                    <span
                                        data-process-connector
                                        className="h-px flex-1 bg-gradient-to-r from-gold/55 to-gold/20"
                                    />
                                    <ArrowRight className="h-3.5 w-3.5 shrink-0 text-gold/70" />
                                </div>
                            ) : null}
                        </div>

                        <div className="pb-4 lg:pr-2 lg:pb-0">
                            <span className="font-display text-[11px] font-bold tracking-[0.24em] text-gold tabular-nums">
                                {step.step}
                            </span>
                            <h3 className="mt-2 font-display text-lg font-semibold text-ivory transition-colors group-hover:text-gold">
                                {step.title}
                            </h3>
                            <p className="mt-2 text-sm leading-relaxed text-[#b8b2a6]">
                                {step.description}
                            </p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
