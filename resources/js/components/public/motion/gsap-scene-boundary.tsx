import { useRef, type PropsWithChildren } from 'react';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';

/**
 * Reusable GSAP lifecycle boundary for future Phase 09Q scroll-linked editorial choreography.
 * Automatically scopes animations, respects prefers-reduced-motion, and reverts cleanly on unmount.
 */
export function GsapSceneBoundary({
    children,
    scene,
    className,
}: PropsWithChildren<{
    scene: (options: { desktop: boolean }) => void;
    className?: string;
}>) {
    const scopeRef = useRef<HTMLDivElement>(null);
    useCinematicScene(scopeRef, scene);

    return (
        <div ref={scopeRef} className={className}>
            {children}
        </div>
    );
}
