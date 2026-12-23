import type { RefObject } from 'react';
import { GSAP_EASE } from '@/lib/motion/easing';
import { MOTION_DISTANCES, SCROLL_TRIGGER_DEFAULTS } from '@/lib/motion/tokens';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';

/**
 * Restrained desktop-only GSAP ScrollTrigger parallax depth drift (`yPercent`).
 * Automatically disabled on tablet/mobile viewports and `prefers-reduced-motion: reduce`.
 */
export function useParallax(
    scope: RefObject<HTMLElement | null>,
    options: {
        targetSelector?: string;
        percent?: number;
        disabled?: boolean;
    } = {},
) {
    const {
        targetSelector = '[data-parallax-target]',
        percent = MOTION_DISTANCES.parallaxDesktopPercent,
        disabled = false,
    } = options;

    useCinematicScene(
        scope,
        ({ desktop, gsap }) => {
            if (disabled || !desktop || !scope.current) {
                return;
            }

            const target =
                scope.current.querySelector(targetSelector) ?? scope.current;

            gsap.fromTo(
                target,
                { yPercent: -percent / 2, scale: 1.06 },
                {
                    yPercent: percent / 2,
                    scale: 1.06,
                    ease: GSAP_EASE.linear,
                    scrollTrigger: {
                        trigger: scope.current,
                        start: SCROLL_TRIGGER_DEFAULTS.scrubStart,
                        end: SCROLL_TRIGGER_DEFAULTS.scrubEnd,
                        scrub: 0.65,
                    },
                },
            );
        },
        [targetSelector, percent, disabled],
    );
}
