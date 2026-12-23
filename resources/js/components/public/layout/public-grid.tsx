import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';

export type PublicGridVariant =
    | 'two-col'
    | 'three-col'
    | 'four-col'
    | 'portfolio-two'
    | 'editorial-split'
    | 'asymmetric';

const GRID_CLASSES: Record<PublicGridVariant, string> = {
    'two-col': 'grid grid-cols-1 gap-6 md:grid-cols-2 lg:gap-8',
    'three-col':
        'grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3 lg:gap-8',
    'four-col': 'grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4 lg:gap-7',
    'portfolio-two': 'grid grid-cols-1 gap-8 md:grid-cols-2 lg:gap-10',
    'editorial-split':
        'grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-14',
    asymmetric: 'grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-10',
};

export function PublicGrid({
    children,
    variant = 'three-col',
    className,
}: PropsWithChildren<{
    variant?: PublicGridVariant;
    className?: string;
}>) {
    return (
        <div className={cn(GRID_CLASSES[variant], className)}>{children}</div>
    );
}
