import type gsap from 'gsap';
import { useEffect, type RefObject } from 'react';
import { MOTION_BREAKPOINTS } from '@/lib/motion/breakpoints';
import { loadGsap } from '@/lib/motion/gsap';
import { isReducedMotionPreferred } from '@/lib/motion/reduced-motion';

export type CinematicSceneContext = {
    desktop: boolean;
    tablet: boolean;
    mobile: boolean;
    gsap: typeof gsap;
};

/**
 * Component-scoped GSAP + ScrollTrigger lifecycle hook.
 * Lazily loads GSAP post-mount, branches cleanly across desktop/tablet/mobile,
 * skips execution under `prefers-reduced-motion: reduce`, and reverts cleanly on unmount.
 */
export function useCinematicScene(
    scope: RefObject<HTMLElement | null>,
    scene: (ctx: CinematicSceneContext) => void | (() => void),
    deps: ReadonlyArray<unknown> = [],
) {
    useEffect(() => {
        const node = scope.current;
        if (
            !node ||
            typeof window === 'undefined' ||
            isReducedMotionPreferred()
        ) {
            return;
        }

        let cancelled = false;
        let media: gsap.MatchMedia | null = null;

        void loadGsap().then((gsapInstance) => {
            if (cancelled || !gsapInstance || !scope.current) {
                return;
            }

            media = gsapInstance.matchMedia(scope.current);
            media.add(
                {
                    desktop: MOTION_BREAKPOINTS.desktop,
                    tablet: MOTION_BREAKPOINTS.tablet,
                    mobile: MOTION_BREAKPOINTS.mobile,
                    reducedMotion: MOTION_BREAKPOINTS.reducedMotion,
                },
                ({ conditions }) => {
                    if (conditions?.reducedMotion) {
                        return;
                    }

                    return scene({
                        desktop: Boolean(conditions?.desktop),
                        tablet: Boolean(conditions?.tablet),
                        mobile: Boolean(conditions?.mobile),
                        gsap: gsapInstance,
                    });
                },
            );
        });

        return () => {
            cancelled = true;
            media?.revert();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [scope, ...deps]);
}
