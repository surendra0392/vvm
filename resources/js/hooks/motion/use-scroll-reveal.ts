import type { RefObject } from 'react';
import { GSAP_EASE } from '@/lib/motion/easing';
import {
    MOTION_DISTANCES,
    MOTION_DURATIONS,
    SCROLL_TRIGGER_DEFAULTS,
} from '@/lib/motion/tokens';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';

export function useScrollReveal(
    scope: RefObject<HTMLElement | null>,
    options: {
        selector?: string;
        duration?: number;
        delay?: number;
        direction?: 'up' | 'left' | 'right' | 'none';
    } = {},
) {
    const {
        selector = '[data-scroll-reveal-target]',
        duration = MOTION_DURATIONS.reveal,
        delay = 0,
        direction = 'up',
    } = options;

    useCinematicScene(
        scope,
        ({ desktop, gsap }) => {
            const targets = scope.current?.querySelectorAll(selector);
            const elements =
                targets && targets.length > 0
                    ? Array.from(targets)
                    : scope.current
                      ? [scope.current]
                      : [];

            if (elements.length === 0) {
                return;
            }

            const y =
                direction === 'up'
                    ? desktop
                        ? MOTION_DISTANCES.desktopRevealY
                        : MOTION_DISTANCES.mobileRevealY
                    : 0;
            const x =
                direction === 'left'
                    ? -MOTION_DISTANCES.maskSlideX
                    : direction === 'right'
                      ? MOTION_DISTANCES.maskSlideX
                      : 0;

            gsap.from(elements, {
                opacity: 0,
                x,
                y,
                duration,
                delay,
                ease: GSAP_EASE.editorial,
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: scope.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
            });
        },
        [selector, duration, delay, direction],
    );
}
