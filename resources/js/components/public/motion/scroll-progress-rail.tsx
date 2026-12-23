import { m, useScroll, useSpring } from 'motion/react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';

/**
 * Razor-thin fixed champagne-gold scroll progress rail at the top edge of the viewport.
 */
export function ScrollProgressRail() {
    const { prefersReducedMotion, mounted } = useMotionPreference();
    const { scrollYProgress } = useScroll();
    const scaleX = useSpring(scrollYProgress, {
        stiffness: 220,
        damping: 32,
        restDelta: 0.001,
    });

    if (!mounted || prefersReducedMotion) {
        return null;
    }

    return (
        <div
            aria-hidden="true"
            className="pointer-events-none fixed inset-x-0 top-0 z-[70] h-[2px] bg-white/[0.04]"
        >
            <m.div
                style={{ scaleX, transformOrigin: 'left center' }}
                className="h-full w-full bg-gradient-to-r from-[#b89249] via-champagne to-gold shadow-[0_0_12px_rgba(217,185,120,0.65)]"
            />
        </div>
    );
}
