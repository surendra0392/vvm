import { ArrowUpRight, Loader2 } from 'lucide-react';
import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { cn } from '@/lib/utils';

export type PublicButtonVariant =
    'primary' | 'secondary' | 'outline' | 'text' | 'icon';

export type PublicButtonSize = 'sm' | 'md' | 'lg';

export type PublicButtonSurface = 'dark' | 'light' | 'champagne';

type SharedProps = {
    variant?: PublicButtonVariant;
    size?: PublicButtonSize;
    surface?: PublicButtonSurface;
    fullWidth?: boolean;
    loading?: boolean;
    leadingIcon?: ReactNode;
    trailingIcon?: ReactNode;
    showArrow?: boolean;
    className?: string;
    children?: ReactNode;
};

export type PublicButtonProps = SharedProps &
    (
        | ({
              href?: undefined;
              available?: undefined;
          } & ButtonHTMLAttributes<HTMLButtonElement>)
        | {
              href: string;
              available?: boolean;
              external?: boolean;
              onClick?: () => void;
              'aria-label'?: string;
              disabled?: boolean;
              type?: never;
          }
    );

function getVariantClasses(
    variant: PublicButtonVariant,
    surface: PublicButtonSurface,
): string {
    // Unified Cinematic Dark Gallery styling across all public button surfaces
    void surface;

    if (variant === 'primary') {
        return 'bg-gold text-obsidian border border-gold hover:bg-champagne hover:border-champagne shadow-[0_0_24px_rgba(217,185,120,0.18)] hover:shadow-[0_0_32px_rgba(217,185,120,0.34)] active:translate-y-px active:scale-[0.985]';
    }

    if (variant === 'secondary') {
        return 'bg-[#1a1815] text-ivory border border-gold/28 hover:border-gold/75 hover:bg-[#221e17] hover:text-gold active:translate-y-px active:scale-[0.985]';
    }

    if (variant === 'outline') {
        return 'bg-obsidian/55 backdrop-blur-xs text-ivory border border-white/24 hover:border-gold hover:text-gold hover:bg-gold/[0.06] active:translate-y-px active:scale-[0.985]';
    }

    if (variant === 'text') {
        return 'bg-transparent text-gold hover:text-champagne border-0 px-0 vvm-link-underline';
    }

    return 'bg-obsidian/50 text-ivory border border-white/20 hover:border-gold hover:text-gold hover:bg-gold/10';
}

const SIZE_CLASSES: Record<PublicButtonSize, string> = {
    sm: 'min-h-9 px-4 py-2 text-[11px] tracking-[0.14em] uppercase gap-1.5',
    md: 'min-h-11 px-6 py-2.5 text-xs tracking-[0.14em] uppercase gap-2',
    lg: 'min-h-13 px-8 py-3.5 text-xs sm:text-[13px] tracking-[0.15em] uppercase gap-2.5',
};

const ICON_SIZE_CLASSES: Record<PublicButtonSize, string> = {
    sm: 'h-9 w-9 p-0',
    md: 'h-11 w-11 p-0',
    lg: 'h-12 w-12 p-0',
};

export function PublicButton(props: PublicButtonProps) {
    const {
        variant = 'primary',
        size = 'md',
        surface = 'dark',
        fullWidth = false,
        loading = false,
        leadingIcon,
        trailingIcon,
        showArrow = false,
        className,
        children,
    } = props;

    const isSweepable =
        variant === 'primary' ||
        variant === 'secondary' ||
        variant === 'outline';

    const baseClasses = cn(
        'group relative inline-flex max-w-full items-center justify-center overflow-hidden rounded-[2px] text-center font-display font-semibold leading-snug whitespace-normal sm:whitespace-nowrap transition-all duration-300 ease-[var(--ease-cinema)] focus-visible:outline-2 focus-visible:outline-offset-3 focus-visible:outline-gold',
        variant === 'icon'
            ? ICON_SIZE_CLASSES[size]
            : variant === 'text'
              ? 'min-h-9 gap-1.5 text-xs tracking-[0.14em] uppercase'
              : SIZE_CLASSES[size],
        getVariantClasses(variant, surface),
        fullWidth && 'w-full',
        (loading || props.disabled) && 'pointer-events-none opacity-55',
        className,
    );

    const content = (
        <>
            {isSweepable ? (
                <span
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute inset-0 -translate-x-full skew-x-[-20deg] transition-transform duration-700 ease-[var(--ease-cinema)] group-hover:translate-x-[120%]',
                        variant === 'primary'
                            ? 'bg-gradient-to-r from-transparent via-white/35 to-transparent'
                            : 'bg-gradient-to-r from-transparent via-gold/18 to-transparent',
                    )}
                />
            ) : null}
            <span className="relative z-10 inline-flex items-center gap-2">
                {loading ? (
                    <Loader2
                        className="h-4 w-4 animate-spin"
                        aria-hidden="true"
                    />
                ) : (
                    leadingIcon
                )}
                {children ? <span>{children}</span> : null}
                {trailingIcon}
                {showArrow && !trailingIcon ? (
                    <ArrowUpRight
                        className="h-4 w-4 shrink-0 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                        aria-hidden="true"
                    />
                ) : null}
            </span>
        </>
    );

    if ('href' in props && props.href !== undefined) {
        return (
            <PublicLink
                href={props.href}
                available={props.available !== false && !props.disabled}
                external={props.external}
                onClick={props.onClick}
                aria-label={props['aria-label']}
                className={baseClasses}
            >
                {content}
            </PublicLink>
        );
    }

    const {
        variant: _v,
        size: _s,
        surface: _sf,
        fullWidth: _fw,
        loading: _l,
        leadingIcon: _li,
        trailingIcon: _ti,
        showArrow: _sa,
        className: _cn,
        children: _ch,
        type = 'button',
        disabled,
        ...buttonProps
    } = props;

    void _v;
    void _s;
    void _sf;
    void _fw;
    void _l;
    void _li;
    void _ti;
    void _sa;
    void _cn;
    void _ch;

    return (
        <button
            type={type}
            disabled={disabled || loading}
            aria-busy={loading || undefined}
            className={baseClasses}
            {...buttonProps}
        >
            {content}
        </button>
    );
}
