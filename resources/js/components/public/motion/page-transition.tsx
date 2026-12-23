import type { PropsWithChildren } from 'react';
import { usePageTransition } from '@/hooks/motion/use-page-transition';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { cn } from '@/lib/utils';

/**
 * Non-blocking Inertia navigation transition cue & scroll-trigger sync.
 * Never delays routing, never hides SSR content behind blank overlays, and
 * respects `prefers-reduced-motion`.
 */
export function PageTransition({
    children,
    className,
}: PropsWithChildren<{
    className?: string;
}>) {
    const { navigating } = usePageTransition();
    const { prefersReducedMotion } = useMotionPreference();

    return (
        <div
            className={cn(
                'relative transition-opacity duration-200 ease-[var(--ease-editorial)]',
                navigating && !prefersReducedMotion
                    ? 'opacity-90'
                    : 'opacity-100',
                className,
            )}
        >
            {navigating && !prefersReducedMotion ? (
                <div
                    aria-hidden="true"
                    className="pointer-events-none fixed inset-x-0 top-0 z-50 h-0.5 bg-gradient-to-r from-gold/80 via-champagne to-gold/40"
                />
            ) : null}
            {children}
        </div>
    );
}
