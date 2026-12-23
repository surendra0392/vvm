import type { RefObject } from 'react';
import { GSAP_EASE } from '@/lib/motion/easing';
import {
    MOTION_DISTANCES,
    MOTION_DURATIONS,
    MOTION_STAGGER,
    SCROLL_TRIGGER_DEFAULTS,
} from '@/lib/motion/tokens';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';

export function useStaggerReveal(
    scope: RefObject<HTMLElement | null>,
    options: {
        itemSelector?: string;
        stagger?: number;
        duration?: number;
    } = {},
) {
    const {
        itemSelector = '[data-stagger-item]',
        stagger = MOTION_STAGGER.standard,
        duration = MOTION_DURATIONS.reveal,
    } = options;

    useCinematicScene(
        scope,
        ({ desktop, gsap }) => {
            if (!scope.current) {
                return;
            }

            const items = Array.from(
                scope.current.querySelectorAll(itemSelector),
            );
            if (items.length === 0) {
                return;
            }

            const effectiveStagger = Math.min(
                stagger,
                MOTION_STAGGER.maxCumulativeDelay / Math.max(items.length, 1),
            );

            gsap.from(items, {
                opacity: 0,
                y: desktop
                    ? MOTION_DISTANCES.desktopRevealY
                    : MOTION_DISTANCES.mobileRevealY,
                duration,
                stagger: effectiveStagger,
                ease: GSAP_EASE.editorial,
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: scope.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
            });
        },
        [itemSelector, stagger, duration],
    );
}
