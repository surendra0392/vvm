import { m } from 'motion/react';
import { useEffect, useRef, useState, type PropsWithChildren } from 'react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import {
    MOTION_DURATIONS,
    MOTION_EASE_EDITORIAL,
    MOTION_PRESET_INITIAL,
    MOTION_PRESET_VISIBLE,
    type MotionPresetName,
} from '@/lib/public/motion';
import { cn } from '@/lib/utils';

export type ScrollRevealProps = PropsWithChildren<{
    preset?: MotionPresetName;
    delay?: number;
    duration?: number;
    className?: string;
    as?: 'div' | 'article' | 'li';
}>;

/**
 * Progressive-enhancement scroll reveal primitive backed by LazyMotion (`m.*`).
 *
 * Guarantees:
 * - 100% SSR-safe with zero hydration mismatches (initial server & client render match).
 * - Content remains visible if JavaScript fails or prefers-reduced-motion is active.
 * - Elements already visible above the fold never flash invisible on mount; elements below
 *   the fold animate gracefully into view once.
 */
export function ScrollReveal({
    children,
    preset = 'fadeUp',
    delay = 0,
    duration = MOTION_DURATIONS.reveal,
    className,
    as = 'div',
}: ScrollRevealProps) {
    const { prefersReducedMotion } = useMotionPreference();
    const ref = useRef<HTMLDivElement | null>(null);
    const [shouldAnimate, setShouldAnimate] = useState(false);

    useEffect(() => {
        if (
            preset === 'none' ||
            prefersReducedMotion ||
            typeof window === 'undefined' ||
            !ref.current
        ) {
            return;
        }

        const rect = ref.current.getBoundingClientRect();
        if (rect.top > window.innerHeight * 0.92) {
            setShouldAnimate(true);
        }
    }, [preset, prefersReducedMotion]);

    if (!shouldAnimate || preset === 'none' || prefersReducedMotion) {
        if (as === 'article') {
            return (
                <article ref={ref} className={cn(className)}>
                    {children}
                </article>
            );
        }
        if (as === 'li') {
            return (
                <li className={cn(className)}>
                    <div ref={ref}>{children}</div>
                </li>
            );
        }
        return (
            <div ref={ref} className={cn(className)}>
                {children}
            </div>
        );
    }

    const MotionTag = as === 'article' ? m.article : as === 'li' ? m.li : m.div;

    return (
        <MotionTag
            className={cn(className)}
            initial={MOTION_PRESET_INITIAL[preset]}
            whileInView={MOTION_PRESET_VISIBLE}
            viewport={{ once: true, amount: 0.12 }}
            transition={{
                duration,
                delay,
                ease: MOTION_EASE_EDITORIAL,
            }}
        >
            {children}
        </MotionTag>
    );
}

export const Reveal = ScrollReveal;
