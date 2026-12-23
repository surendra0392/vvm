import { useReducedMotion } from 'motion/react';
import { useEffect, useState } from 'react';
import {
    isReducedMotionPreferred,
    subscribeReducedMotion,
} from '@/lib/motion/reduced-motion';

/**
 * Hydration-safe reduced-motion hook.
 * Returns `false` on initial SSR pass unless browser-confirmed post-mount
 * via `subscribeReducedMotion`, avoiding SSR hydration mismatches.
 */
export function useMotionPreference(): {
    prefersReducedMotion: boolean;
    mounted: boolean;
} {
    const motionReduced = useReducedMotion();
    const [mounted, setMounted] = useState(false);
    const [reduced, setReduced] = useState(false);

    useEffect(() => {
        setMounted(true);
        setReduced(Boolean(motionReduced) || isReducedMotionPreferred());

        return subscribeReducedMotion((next) => {
            setReduced(next);
        });
    }, [motionReduced]);

    return {
        prefersReducedMotion: mounted ? reduced : false,
        mounted,
    };
}
