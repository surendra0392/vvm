import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';

type HeadingTag = 'h1' | 'h2' | 'h3' | 'h4' | 'h5' | 'p' | 'span' | 'div';

export function DisplayHeading({
    as: Tag = 'h1',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag
            className={cn(
                'public-type-display font-bold text-balance',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function HeroHeading({
    as: Tag = 'h1',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag
            className={cn('public-type-hero font-bold text-balance', className)}
        >
            {children}
        </Tag>
    );
}

export function PageHeading({
    as: Tag = 'h1',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag
            className={cn(
                'public-type-page-title font-bold text-balance',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function SectionHeadingText({
    as: Tag = 'h2',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag
            className={cn(
                'public-type-section font-semibold text-balance',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function SubsectionHeading({
    as: Tag = 'h3',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag
            className={cn(
                'public-type-subsection font-semibold text-balance',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function CardHeading({
    as: Tag = 'h3',
    className,
    children,
}: PropsWithChildren<{ as?: HeadingTag; className?: string }>) {
    return (
        <Tag className={cn('public-type-card font-semibold', className)}>
            {children}
        </Tag>
    );
}

export function LeadText({
    as: Tag = 'p',
    className,
    children,
}: PropsWithChildren<{ as?: 'p' | 'div'; className?: string }>) {
    return (
        <Tag className={cn('public-type-lead max-w-[62ch]', className)}>
            {children}
        </Tag>
    );
}

export function BodyText({
    as: Tag = 'p',
    className,
    children,
}: PropsWithChildren<{ as?: 'p' | 'div'; className?: string }>) {
    return (
        <Tag
            className={cn(
                'max-w-[65ch] text-[15px] leading-relaxed sm:text-base',
                className,
            )}
        >
            {children}
        </Tag>
    );
}

export function SupportingText({
    as: Tag = 'p',
    className,
    children,
}: PropsWithChildren<{ as?: 'p' | 'span' | 'div'; className?: string }>) {
    return (
        <Tag
            className={cn('text-[13px] leading-relaxed sm:text-sm', className)}
        >
            {children}
        </Tag>
    );
}

export function EyebrowLabel({
    index,
    tone = 'dark',
    className,
    children,
}: PropsWithChildren<{
    index?: string;
    tone?: 'dark' | 'light';
    className?: string;
}>) {
    void tone;
    return (
        <p
            className={cn(
                'inline-flex items-center gap-2.5 font-display text-[11px] font-semibold tracking-[0.24em] text-gold uppercase sm:text-xs',
                className,
            )}
        >
            <span
                className="inline-block h-px w-7 shrink-0 bg-gradient-to-r from-gold to-gold/30"
                aria-hidden="true"
            />
            {index ? (
                <span className="shrink-0 whitespace-nowrap tabular-nums opacity-85">
                    {index} /
                </span>
            ) : null}
            <span>{children}</span>
        </p>
    );
}

export function StatValue({
    className,
    children,
}: PropsWithChildren<{ className?: string }>) {
    return (
        <span
            className={cn(
                'font-display text-3xl font-bold tracking-tight tabular-nums sm:text-4xl lg:text-5xl',
                className,
            )}
        >
            {children}
        </span>
    );
}
