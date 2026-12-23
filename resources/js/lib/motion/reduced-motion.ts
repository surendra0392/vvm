export function isReducedMotionPreferred(): boolean {
    if (
        typeof window === 'undefined' ||
        typeof window.matchMedia !== 'function'
    ) {
        return false;
    }

    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function subscribeReducedMotion(
    callback: (reduced: boolean) => void,
): () => void {
    if (
        typeof window === 'undefined' ||
        typeof window.matchMedia !== 'function'
    ) {
        return () => {};
    }

    const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
    const handler = (event: MediaQueryListEvent) => {
        callback(event.matches);
    };

    mq.addEventListener('change', handler);

    return () => {
        mq.removeEventListener('change', handler);
    };
}
