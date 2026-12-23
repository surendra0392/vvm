import type gsapType from 'gsap';
import type { ScrollTrigger as ScrollTriggerType } from 'gsap/dist/ScrollTrigger';

declare global {
    interface Window {
        __vvmGsapRegistered?: boolean;
        __vvmGsapInstance?: typeof gsapType;
        __vvmScrollTrigger?: typeof ScrollTriggerType;
        __vvmGsapPromise?: Promise<typeof gsapType | null>;
    }
}

/**
 * Lazy-loads GSAP + ScrollTrigger asynchronously after client hydration so initial
 * first paint and Hero LCP never wait on ~120 KB of animation runtime.
 * Never executes on the server.
 */
export async function loadGsap(): Promise<typeof gsapType | null> {
    if (typeof window === 'undefined') {
        return null;
    }

    if (window.__vvmGsapInstance) {
        return window.__vvmGsapInstance;
    }

    if (!window.__vvmGsapPromise) {
        window.__vvmGsapPromise = Promise.all([
            import('gsap'),
            import('gsap/dist/ScrollTrigger'),
        ])
            .then(([gsapMod, stMod]) => {
                const gsapInstance = gsapMod.default;
                const ScrollTrigger = stMod.ScrollTrigger;

                if (!window.__vvmGsapRegistered) {
                    gsapInstance.registerPlugin(ScrollTrigger);
                    ScrollTrigger.config({
                        ignoreMobileResize: true,
                    });
                    window.__vvmGsapRegistered = true;
                }

                window.__vvmGsapInstance = gsapInstance;
                window.__vvmScrollTrigger = ScrollTrigger;
                return gsapInstance;
            })
            .catch(() => null);
    }

    return window.__vvmGsapPromise;
}

export function getRegisteredScrollTrigger(): typeof ScrollTriggerType | null {
    if (typeof window === 'undefined' || !window.__vvmGsapRegistered) {
        return null;
    }

    return window.__vvmScrollTrigger ?? null;
}
