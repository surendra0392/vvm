import { useRef, type PropsWithChildren } from 'react';
import { useParallax } from '@/hooks/motion/use-parallax';
import { cn } from '@/lib/utils';

/**
 * Container-clipped subtle parallax wrapper.
 * Strictly desktop-only (`>= 64rem`), zero mobile overhead, disabled under reduced motion.
 */
export function ParallaxMedia({
    children,
    percent = 7,
    disabled = false,
    className,
}: PropsWithChildren<{
    percent?: number;
    disabled?: boolean;
    className?: string;
}>) {
    const scopeRef = useRef<HTMLDivElement>(null);

    useParallax(scopeRef, {
        percent,
        disabled,
    });

    return (
        <div ref={scopeRef} className={cn('relative overflow-clip', className)}>
            <div data-parallax-target className="h-full w-full">
                {children}
            </div>
        </div>
    );
}
