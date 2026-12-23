import { useEffect, useState } from 'react';

/**
 * SSR-safe, rAF-throttled scroll threshold hook for the transparent-to-solid header transition.
 */
export function useHeaderScroll(thresholdPx = 32): boolean {
    const [scrolled, setScrolled] = useState(false);

    useEffect(() => {
        if (typeof window === 'undefined') {
            return;
        }

        let rafId = 0;

        const measure = () => {
            rafId = 0;
            const next = window.scrollY > thresholdPx;
            setScrolled((prev) => (prev === next ? prev : next));
        };

        const onScroll = () => {
            if (rafId === 0) {
                rafId = window.requestAnimationFrame(measure);
            }
        };

        measure();
        window.addEventListener('scroll', onScroll, { passive: true });

        return () => {
            window.removeEventListener('scroll', onScroll);
            if (rafId !== 0) {
                window.cancelAnimationFrame(rafId);
            }
        };
    }, [thresholdPx]);

    return scrolled;
}
