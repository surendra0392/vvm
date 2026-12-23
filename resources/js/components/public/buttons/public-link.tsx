import { Link } from '@inertiajs/react';
import type {
    AnchorHTMLAttributes,
    MouseEvent,
    PropsWithChildren,
} from 'react';
import {
    isDirectProtocolHref,
    isExternalHref,
    isSafePublicHref,
} from '@/lib/public/links';
import { cn } from '@/lib/utils';

export type PublicLinkProps = PropsWithChildren<{
    href: string | null | undefined;
    available?: boolean;
    dimWhenDisabled?: boolean;
    external?: boolean;
    className?: string;
    title?: string;
    onClick?: (event: MouseEvent<Element>) => void;
    'aria-current'?: AnchorHTMLAttributes<HTMLAnchorElement>['aria-current'];
    'aria-label'?: string;
}>;

/**
 * Canonical public link resolver.
 *
 * - Validates destination safety via `isSafePublicHref` (rejects javascript:, data:, //).
 * - Uses Inertia `<Link>` for internal paths, native `<a>` for mailto:/tel:/#anchor
 *   and external https:// URLs (`target="_blank" rel="noopener noreferrer"`).
 * - Renders an accessible disabled `<span>` when `available === false` during phased rollout
 *   so unfinished routes never produce broken 404 clicks.
 */
export function PublicLink({
    href,
    available = true,
    dimWhenDisabled = true,
    external,
    className,
    children,
    title,
    onClick,
    'aria-current': ariaCurrent,
    'aria-label': ariaLabel,
}: PublicLinkProps) {
    if (!available || !isSafePublicHref(href)) {
        return (
            <span
                aria-disabled="true"
                aria-label={ariaLabel}
                title={title}
                className={cn(
                    'cursor-default',
                    dimWhenDisabled && 'opacity-60',
                    className,
                )}
            >
                {children}
            </span>
        );
    }

    const safeHref = href!.trim();
    const isExt = external ?? isExternalHref(safeHref);

    if (isExt) {
        return (
            <a
                href={safeHref}
                target="_blank"
                rel="noopener noreferrer"
                className={className}
                title={title}
                onClick={onClick}
                aria-label={ariaLabel}
            >
                {children}
            </a>
        );
    }

    if (isDirectProtocolHref(safeHref)) {
        return (
            <a
                href={safeHref}
                className={className}
                title={title}
                onClick={onClick}
                aria-current={ariaCurrent}
                aria-label={ariaLabel}
            >
                {children}
            </a>
        );
    }

    return (
        <Link
            href={safeHref}
            className={className}
            title={title}
            onClick={onClick}
            aria-current={ariaCurrent}
            aria-label={ariaLabel}
        >
            {children}
        </Link>
    );
}
