import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import {
    clearPendingScrollTriggerRefresh,
    scheduleScrollTriggerRefresh,
} from '@/lib/motion/scroll-trigger';

/**
 * Integrates Inertia client-side navigation lifecycle with GSAP ScrollTrigger
 * refresh timing and non-blocking subtle transition signaling.
 */
export function usePageTransition() {
    const [navigating, setNavigating] = useState(false);

    useEffect(() => {
        if (typeof window === 'undefined') {
            return;
        }

        const offStart = router.on('start', () => {
            setNavigating(true);
            clearPendingScrollTriggerRefresh();
        });

        const offFinish = router.on('finish', () => {
            setNavigating(false);
            scheduleScrollTriggerRefresh(140);
        });

        return () => {
            offStart();
            offFinish();
            clearPendingScrollTriggerRefresh();
        };
    }, []);

    return { navigating };
}
