import type { RefObject } from 'react';
import { GSAP_EASE } from '@/lib/motion/easing';
import { MOTION_DURATIONS, SCROLL_TRIGGER_DEFAULTS } from '@/lib/motion/tokens';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';

export type ImageRevealVariant =
    'opacity' | 'mask-up' | 'mask-left' | 'scale-settle';

export function useImageReveal(
    scope: RefObject<HTMLElement | null>,
    options: {
        variant?: ImageRevealVariant;
        duration?: number;
        delay?: number;
        disabled?: boolean;
    } = {},
) {
    const {
        variant = 'scale-settle',
        duration = MOTION_DURATIONS.cinematic,
        delay = 0,
        disabled = false,
    } = options;

    useCinematicScene(
        scope,
        ({ desktop, gsap }) => {
            if (disabled || !scope.current) {
                return;
            }

            const el = scope.current;
            const img = el.querySelector('img') ?? el;
            const rect = el.getBoundingClientRect();
            const isBelowFold = rect.top > window.innerHeight * 0.92;

            const scrollTrigger = isBelowFold
                ? {
                      trigger: el,
                      start: SCROLL_TRIGGER_DEFAULTS.start,
                      once: true,
                  }
                : undefined;

            if (variant === 'opacity' || !desktop) {
                if (!isBelowFold) {
                    return;
                }
                gsap.from(el, {
                    opacity: 0,
                    y: 12,
                    duration: MOTION_DURATIONS.reveal,
                    delay,
                    ease: GSAP_EASE.editorial,
                    clearProps: 'transform,opacity',
                    scrollTrigger,
                });
                return;
            }

            if (variant === 'mask-up' || variant === 'mask-left') {
                const startClip =
                    variant === 'mask-up'
                        ? 'inset(10% 0% 0% 0%)'
                        : 'inset(0% 10% 0% 0%)';

                gsap.fromTo(
                    el,
                    { clipPath: startClip, opacity: isBelowFold ? 0.65 : 1 },
                    {
                        clipPath: 'inset(0% 0% 0% 0%)',
                        opacity: 1,
                        duration,
                        delay,
                        ease: GSAP_EASE.cinematic,
                        clearProps: 'clipPath,opacity',
                        scrollTrigger,
                    },
                );
            }

            gsap.fromTo(
                img,
                { scale: 1.045 },
                {
                    scale: 1,
                    duration: duration * 1.05,
                    delay,
                    ease: GSAP_EASE.editorial,
                    clearProps: 'transform',
                    scrollTrigger,
                },
            );
        },
        [variant, duration, delay, disabled],
    );
}
