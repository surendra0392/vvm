import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';
import type { PublicContainerVariant } from '@/types/public';

const CONTAINER_CLASSES: Record<PublicContainerVariant, string> = {
    standard: 'mx-auto w-full max-w-[80rem] px-5 sm:px-8 lg:px-12 xl:px-16',
    wide: 'mx-auto w-full max-w-[92rem] px-5 sm:px-8 lg:px-12 xl:px-16',
    narrow: 'mx-auto w-full max-w-[52rem] px-5 sm:px-8 lg:px-10',
    full: 'w-full',
};

export function PublicContainer({
    children,
    variant = 'standard',
    className,
}: PropsWithChildren<{
    variant?: PublicContainerVariant;
    className?: string;
}>) {
    return (
        <div className={cn(CONTAINER_CLASSES[variant], className)}>
            {children}
        </div>
    );
}
