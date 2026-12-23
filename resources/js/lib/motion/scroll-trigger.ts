import { getRegisteredScrollTrigger } from './gsap';

let pendingRefreshTimer: number | null = null;

/**
 * Schedules a single debounced ScrollTrigger layout recalculation ONLY when GSAP
 * has already been initialized in the current browser session.
 */
export function scheduleScrollTriggerRefresh(delayMs = 120): void {
    if (typeof window === 'undefined' || !window.__vvmGsapRegistered) {
        return;
    }

    if (pendingRefreshTimer !== null) {
        window.clearTimeout(pendingRefreshTimer);
    }

    pendingRefreshTimer = window.setTimeout(() => {
        pendingRefreshTimer = null;
        const st = getRegisteredScrollTrigger();
        st?.refresh();
    }, delayMs);
}

export function clearPendingScrollTriggerRefresh(): void {
    if (typeof window !== 'undefined' && pendingRefreshTimer !== null) {
        window.clearTimeout(pendingRefreshTimer);
        pendingRefreshTimer = null;
    }
}

export function getActiveScrollTriggerCount(): number {
    const st = getRegisteredScrollTrigger();
    return st ? st.getAll().length : 0;
}
