import { ArrowUp } from 'lucide-react';
import { AnimatePresence, m, useScroll, useSpring } from 'motion/react';
import type { MouseEvent } from 'react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { useHeaderScroll } from '@/hooks/public/use-header-scroll';
import { cn } from '@/lib/utils';

const RING_RADIUS = 22;
const RING_CIRCUMFERENCE = 2 * Math.PI * RING_RADIUS;

/**
 * Floating Back to Top control with a live circular champagne-gold scroll-progress ring.
 * Appears smoothly after scrolling past the hero fold, honors reduced-motion,
 * and layers cleanly beneath sticky headers, drawers, modals, and consent banners.
 */
export function BackToTopButton({
    thresholdPx = 360,
    className,
}: {
    thresholdPx?: number;
    className?: string;
}) {
    const visible = useHeaderScroll(thresholdPx);
    const { prefersReducedMotion, mounted } = useMotionPreference();
    const { scrollYProgress } = useScroll();
    const smoothProgress = useSpring(scrollYProgress, {
        stiffness: 200,
        damping: 30,
        restDelta: 0.001,
    });

    const handleScrollTop = (event: MouseEvent<HTMLButtonElement>) => {
        if (typeof window === 'undefined') {
            return;
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? 'auto' : 'smooth',
        });

        if (event.detail === 0 && typeof document !== 'undefined') {
            const topTarget = document.querySelector<HTMLElement>(
                '[href="#main-content"], #main-content',
            );
            topTarget?.focus({ preventScroll: true });
        }
    };

    return (
        <AnimatePresence>
            {mounted && visible ? (
                <m.button
                    key="back-to-top"
                    type="button"
                    aria-label="Back to top"
                    title="Back to top"
                    onClick={handleScrollTop}
                    initial={
                        prefersReducedMotion
                            ? { opacity: 0 }
                            : { opacity: 0, y: 14, scale: 0.9 }
                    }
                    animate={
                        prefersReducedMotion
                            ? { opacity: 1 }
                            : { opacity: 1, y: 0, scale: 1 }
                    }
                    exit={
                        prefersReducedMotion
                            ? { opacity: 0 }
                            : { opacity: 0, y: 14, scale: 0.9 }
                    }
                    whileHover={
                        prefersReducedMotion ? undefined : { scale: 1.06 }
                    }
                    whileTap={
                        prefersReducedMotion ? undefined : { scale: 0.95 }
                    }
                    transition={{
                        duration: prefersReducedMotion ? 0 : 0.28,
                        ease: [0.16, 1, 0.3, 1],
                    }}
                    className={cn(
                        'group fixed right-5 bottom-5 z-30 inline-flex h-12 w-12 cursor-pointer items-center justify-center rounded-full bg-obsidian/92 text-gold shadow-[0_10px_30px_rgba(0,0,0,0.65)] backdrop-blur-md transition-colors duration-300 hover:bg-gold hover:text-obsidian focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold sm:right-7 sm:bottom-7',
                        className,
                    )}
                >
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 48 48"
                        className="pointer-events-none absolute inset-0 h-full w-full -rotate-90"
                    >
                        <circle
                            cx="24"
                            cy="24"
                            r={RING_RADIUS}
                            fill="none"
                            stroke="rgba(217,185,120,0.2)"
                            strokeWidth="1.5"
                        />
                        <m.circle
                            cx="24"
                            cy="24"
                            r={RING_RADIUS}
                            fill="none"
                            stroke="#D9B978"
                            strokeWidth="1.75"
                            strokeLinecap="round"
                            strokeDasharray={RING_CIRCUMFERENCE}
                            style={
                                prefersReducedMotion
                                    ? undefined
                                    : { pathLength: smoothProgress }
                            }
                            pathLength={prefersReducedMotion ? 1 : undefined}
                            className="transition-colors duration-300 group-hover:stroke-obsidian"
                        />
                    </svg>
                    <ArrowUp
                        className="relative z-10 h-4.5 w-4.5 transition-transform duration-300 group-hover:-translate-y-0.5"
                        strokeWidth={1.9}
                        aria-hidden="true"
                    />
                </m.button>
            ) : null}
        </AnimatePresence>
    );
}
