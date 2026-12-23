import { Head } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import AdminStatus from '@/components/admin/status';

export default function AuthPanel({
    heading,
    description,
    children,
}: PropsWithChildren<{ heading: string; description?: string }>) {
    return (
        <>
            <Head title={heading + ' | Visual Vibe Media'} />
            <div className="mb-8">
                <h1 className="font-display text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                    {heading}
                </h1>
                {description && (
                    <p className="mt-3 text-sm leading-relaxed text-pretty text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <AdminStatus />
            {children}
        </>
    );
}
