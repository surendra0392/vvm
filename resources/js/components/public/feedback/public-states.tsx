import { AlertTriangle, Inbox } from 'lucide-react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { cn } from '@/lib/utils';
import type { PublicCta } from '@/types/public';

export function PublicSkeletonCard({
    theme = 'dark',
    className,
}: {
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;

    return (
        <div
            aria-busy="true"
            aria-label="Loading content"
            className={cn(
                'overflow-hidden border border-white/10 bg-[#12110f]',
                className,
            )}
        >
            <div className="aspect-[16/10] w-full animate-pulse bg-white/10" />
            <div className="space-y-3 p-6">
                <div className="h-3 w-24 animate-pulse rounded-[2px] bg-white/10" />
                <div className="h-5 w-3/4 animate-pulse rounded-[2px] bg-white/10" />
                <div className="h-3.5 w-full animate-pulse rounded-[2px] bg-white/10" />
                <div className="h-3.5 w-2/3 animate-pulse rounded-[2px] bg-white/10" />
            </div>
        </div>
    );
}

export function PublicEmptyState({
    title,
    description,
    cta,
    theme = 'dark',
    className,
}: {
    title: string;
    description: string;
    cta?: PublicCta | null;
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;

    return (
        <div
            className={cn(
                'vvm-spotlight-card flex flex-col items-center justify-center border border-white/12 bg-[#12110f] px-6 py-14 text-center text-ivory',
                className,
            )}
        >
            <span className="flex h-12 w-12 items-center justify-center rounded-full border border-gold/35 bg-[#0a0a0a] text-gold">
                <Inbox className="h-5 w-5" aria-hidden="true" />
            </span>
            <h3 className="mt-4 font-display text-lg font-semibold text-ivory">
                {title}
            </h3>
            <p className="mt-2 max-w-md text-sm leading-relaxed text-[#b8b2a6]">
                {description}
            </p>
            {cta ? (
                <div className="mt-6">
                    <PublicButton
                        href={cta.href}
                        available={cta.available !== false}
                        external={cta.is_external}
                        variant="outline"
                        surface="dark"
                        size="sm"
                        showArrow
                    >
                        {cta.label}
                    </PublicButton>
                </div>
            ) : null}
        </div>
    );
}

export function PublicErrorState({
    code,
    title,
    description,
    ctaHref = '/',
    ctaLabel = 'Return home',
    className,
}: {
    code: '403' | '404' | '500' | '503' | string;
    title: string;
    description: string;
    ctaHref?: string;
    ctaLabel?: string;
    className?: string;
}) {
    return (
        <div
            role="alert"
            className={cn(
                'rounded-md border border-gold/25 bg-[#121212] p-8 text-ivory sm:p-10',
                className,
            )}
        >
            <div className="flex items-center gap-3 text-xs font-semibold tracking-[0.24em] text-gold uppercase">
                <AlertTriangle className="h-4 w-4" aria-hidden="true" />
                <span>Error {code}</span>
            </div>
            <h3 className="mt-3 font-display text-2xl font-semibold text-ivory sm:text-3xl">
                {title}
            </h3>
            <p className="mt-3 max-w-xl text-sm leading-relaxed text-silver">
                {description}
            </p>
            <div className="mt-6">
                <PublicButton href={ctaHref} variant="primary" size="md">
                    {ctaLabel}
                </PublicButton>
            </div>
        </div>
    );
}
