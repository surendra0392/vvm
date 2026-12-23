import { useRef, type PropsWithChildren } from 'react';
import {
    type ImageRevealVariant,
    useImageReveal,
} from '@/hooks/motion/use-image-reveal';
import { cn } from '@/lib/utils';

/**
 * GSAP editorial image entrance boundary.
 * Preserves aspect ratio, focal point, srcset, and instant SSR/reduced-motion visibility.
 */
export function ImageReveal({
    children,
    variant = 'scale-settle',
    delay = 0,
    disabled = false,
    className,
}: PropsWithChildren<{
    variant?: ImageRevealVariant;
    delay?: number;
    disabled?: boolean;
    className?: string;
}>) {
    const containerRef = useRef<HTMLDivElement>(null);

    useImageReveal(containerRef, {
        variant,
        delay,
        disabled,
    });

    return (
        <div
            ref={containerRef}
            className={cn('relative overflow-hidden', className)}
        >
            {children}
        </div>
    );
}
