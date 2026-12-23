import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';

export default function Action({
    children,
    ...props
}: ComponentProps<typeof Button>) {
    return (
        <Button
            {...props}
            className="min-h-12 bg-gold px-6 font-semibold text-obsidian hover:bg-champagne active:opacity-80"
        >
            {children}
        </Button>
    );
}
