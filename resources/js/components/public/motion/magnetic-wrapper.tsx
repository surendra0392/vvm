import { m, useMotionValue, useSpring } from 'motion/react';
import {
    useCallback,
    useRef,
    type MouseEvent,
    type PropsWithChildren,
} from 'react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { cn } from '@/lib/utils';

/**
 * Physics-based magnetic attraction wrapper for CTAs and focal icons.
 * Uses Motion `useMotionValue` + `useSpring` strictly outside the React render cycle.
 */
export function MagneticWrapper({
    children,
    strength = 0.24,
    maxOffset = 10,
    disabled = false,
    className,
}: PropsWithChildren<{
    strength?: number;
    maxOffset?: number;
    disabled?: boolean;
    className?: string;
}>) {
    const ref = useRef<HTMLDivElement | null>(null);
    const { prefersReducedMotion } = useMotionPreference();

    const rawX = useMotionValue(0);
    const rawY = useMotionValue(0);
    const x = useSpring(rawX, { stiffness: 280, damping: 18, mass: 0.35 });
    const y = useSpring(rawY, { stiffness: 280, damping: 18, mass: 0.35 });

    const handleMove = useCallback(
        (event: MouseEvent<HTMLDivElement>) => {
            if (
                disabled ||
                prefersReducedMotion ||
                !ref.current ||
                typeof window === 'undefined' ||
                !window.matchMedia('(hover: hover) and (pointer: fine)').matches
            ) {
                return;
            }
            const rect = ref.current.getBoundingClientRect();
            const dx =
                (event.clientX - (rect.left + rect.width / 2)) * strength;
            const dy =
                (event.clientY - (rect.top + rect.height / 2)) * strength;
            rawX.set(Math.max(-maxOffset, Math.min(maxOffset, dx)));
            rawY.set(Math.max(-maxOffset, Math.min(maxOffset, dy)));
        },
        [disabled, prefersReducedMotion, strength, maxOffset, rawX, rawY],
    );

    const handleLeave = useCallback(() => {
        rawX.set(0);
        rawY.set(0);
    }, [rawX, rawY]);

    return (
        <m.div
            ref={ref}
            style={{ x, y }}
            onMouseMove={handleMove}
            onMouseLeave={handleLeave}
            className={cn('inline-block', className)}
        >
            {children}
        </m.div>
    );
}
