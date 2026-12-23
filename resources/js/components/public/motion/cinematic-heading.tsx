import { useRef, type PropsWithChildren } from 'react';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';
import { GSAP_EASE } from '@/lib/motion/easing';
import {
    MOTION_DISTANCES,
    MOTION_DURATIONS,
    SCROLL_TRIGGER_DEFAULTS,
} from '@/lib/motion/tokens';
import { cn } from '@/lib/utils';

/**
 * Scoped GSAP typography entrance wrapper.
 * Never duplicates accessible text nodes, keeps initial SSR headlines visible above fold,
 * and subtly refines below-the-fold section headline cadence on scroll.
 */
export function CinematicHeading({
    children,
    as: Tag = 'div',
    delay = 0,
    aboveFold = false,
    className,
}: PropsWithChildren<{
    as?: 'div' | 'header';
    delay?: number;
    aboveFold?: boolean;
    className?: string;
}>) {
    const scopeRef = useRef<HTMLDivElement>(null);

    useCinematicScene(
        scopeRef,
        ({ desktop, gsap }) => {
            if (!scopeRef.current || aboveFold) {
                return;
            }

            const rect = scopeRef.current.getBoundingClientRect();
            if (rect.top <= window.innerHeight * 0.92) {
                return;
            }

            gsap.from(scopeRef.current, {
                opacity: 0,
                y: desktop
                    ? MOTION_DISTANCES.desktopRevealY
                    : MOTION_DISTANCES.mobileRevealY,
                duration: MOTION_DURATIONS.reveal,
                delay,
                ease: GSAP_EASE.editorial,
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: scopeRef.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
            });
        },
        [aboveFold, delay],
    );

    return (
        <Tag ref={scopeRef} className={cn(className)}>
            {children}
        </Tag>
    );
}
