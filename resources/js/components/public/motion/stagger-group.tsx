import type { PropsWithChildren } from 'react';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { MOTION_STAGGER, type MotionPresetName } from '@/lib/public/motion';
import { cn } from '@/lib/utils';

export function StaggerGroup({
    children,
    className,
}: PropsWithChildren<{
    className?: string;
}>) {
    return <div className={cn(className)}>{children}</div>;
}

export function StaggerItem({
    children,
    index,
    preset = 'fadeUp',
    interval = MOTION_STAGGER.standard,
    className,
    as = 'div',
}: PropsWithChildren<{
    index: number;
    preset?: MotionPresetName;
    interval?: number;
    className?: string;
    as?: 'div' | 'article' | 'li';
}>) {
    const cappedDelay = Math.min(
        index * interval,
        MOTION_STAGGER.maxCumulativeDelay,
    );

    return (
        <ScrollReveal
            preset={preset}
            delay={cappedDelay}
            className={className}
            as={as}
        >
            {children}
        </ScrollReveal>
    );
}
