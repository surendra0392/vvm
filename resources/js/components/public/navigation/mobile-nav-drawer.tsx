import { ChevronDown, Mail, X } from 'lucide-react';
import { AnimatePresence, m } from 'motion/react';
import { useRef, useState } from 'react';
import { BrandLogo } from '@/components/public/brand/brand-logo';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicLink } from '@/components/public/buttons/public-link';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { useFocusTrap } from '@/hooks/public/use-focus-trap';
import { isActiveNavPath } from '@/lib/public/links';
import { MOTION_DURATIONS, MOTION_EASE_EDITORIAL } from '@/lib/public/motion';
import { cn } from '@/lib/utils';
import type {
    PublicIndustrySummary,
    PublicNavItem,
    PublicServiceSummary,
    PublicSocialLink,
} from '@/types/public';

export type MobileNavDrawerProps = {
    open: boolean;
    onClose: () => void;
    brandName: string;
    logoSrc?: string | null;
    items: PublicNavItem[];
    services: PublicServiceSummary[];
    industries: PublicIndustrySummary[];
    ctaLabel: string;
    ctaHref: string;
    ctaExternal?: boolean;
    email: string;
    social: PublicSocialLink[];
    currentPath: string;
    currentRouteName?: string | null;
    previewMode?: boolean;
};

export function MobileNavDrawer({
    open,
    onClose,
    brandName,
    logoSrc,
    items,
    services,
    industries,
    ctaLabel,
    ctaHref,
    ctaExternal = false,
    email,
    social,
    currentPath,
    currentRouteName,
    previewMode = false,
}: MobileNavDrawerProps) {
    const panelRef = useRef<HTMLDivElement | null>(null);
    const { prefersReducedMotion } = useMotionPreference();
    const [expandedGroup, setExpandedGroup] = useState<
        'services' | 'industries' | null
    >(null);

    useFocusTrap({
        active: open,
        containerRef: panelRef,
        onClose,
        lockScroll: true,
    });

    const visibleItems = previewMode
        ? items
        : items.filter((item) => item.available);

    return (
        <AnimatePresence>
            {open ? (
                <div
                    className="fixed inset-0 z-50 lg:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Mobile navigation"
                >
                    {/* Backdrop */}
                    <m.div
                        aria-hidden="true"
                        onClick={onClose}
                        initial={prefersReducedMotion ? false : { opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={prefersReducedMotion ? undefined : { opacity: 0 }}
                        transition={{ duration: MOTION_DURATIONS.micro }}
                        className="fixed inset-0 bg-black/80"
                    />

                    {/* Full-height Obsidian panel */}
                    <m.div
                        ref={panelRef}
                        tabIndex={-1}
                        initial={prefersReducedMotion ? false : { x: '100%' }}
                        animate={{ x: 0 }}
                        exit={prefersReducedMotion ? undefined : { x: '100%' }}
                        transition={{
                            duration: MOTION_DURATIONS.nav,
                            ease: MOTION_EASE_EDITORIAL,
                        }}
                        className="fixed inset-y-0 right-0 flex w-full max-w-md flex-col border-l border-gold/20 bg-obsidian text-ivory shadow-2xl"
                    >
                        <div className="flex min-h-[68px] items-center justify-between border-b border-white/10 px-5">
                            <PublicLink
                                href="/"
                                onClick={onClose}
                                aria-label={`${brandName} Home`}
                            >
                                <BrandLogo
                                    surface="dark"
                                    size="sm"
                                    imageSrc={logoSrc}
                                    brandName={brandName}
                                />
                            </PublicLink>
                            <button
                                type="button"
                                onClick={onClose}
                                aria-label="Close navigation menu"
                                className="inline-flex h-11 w-11 items-center justify-center rounded-[2px] border border-white/18 text-ivory transition-colors hover:border-gold hover:text-gold"
                            >
                                <X className="h-5 w-5" aria-hidden="true" />
                            </button>
                        </div>

                        <nav
                            aria-label="Mobile primary navigation"
                            className="flex-1 overflow-y-auto px-5 py-6"
                        >
                            <ul className="divide-y divide-white/10">
                                {visibleItems.map((item) => {
                                    const active = isActiveNavPath(
                                        item.key,
                                        item.href,
                                        currentPath,
                                        currentRouteName,
                                    );
                                    const hasServicesSub =
                                        item.dropdown === 'services' &&
                                        services.length > 0;
                                    const hasIndustriesSub =
                                        item.dropdown === 'industries' &&
                                        industries.length > 0;
                                    const hasSub =
                                        hasServicesSub || hasIndustriesSub;
                                    const isExpanded =
                                        (hasServicesSub &&
                                            expandedGroup === 'services') ||
                                        (hasIndustriesSub &&
                                            expandedGroup === 'industries');

                                    return (
                                        <li key={item.key} className="py-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <PublicLink
                                                    href={item.href}
                                                    available={
                                                        previewMode ||
                                                        item.available
                                                    }
                                                    aria-current={
                                                        active
                                                            ? 'page'
                                                            : undefined
                                                    }
                                                    onClick={onClose}
                                                    className={cn(
                                                        'flex min-h-12 flex-1 items-center font-display text-xl font-semibold transition-colors',
                                                        active
                                                            ? 'text-gold'
                                                            : 'text-ivory hover:text-gold',
                                                    )}
                                                >
                                                    {item.label}
                                                </PublicLink>
                                                {hasSub ? (
                                                    <button
                                                        type="button"
                                                        aria-expanded={
                                                            isExpanded
                                                        }
                                                        aria-label={`Toggle ${item.label} submenu`}
                                                        onClick={() =>
                                                            setExpandedGroup(
                                                                isExpanded
                                                                    ? null
                                                                    : (item.dropdown as
                                                                          | 'services'
                                                                          | 'industries'),
                                                            )
                                                        }
                                                        className="inline-flex h-11 w-11 items-center justify-center rounded-md text-silver transition-colors hover:text-gold"
                                                    >
                                                        <ChevronDown
                                                            className={cn(
                                                                'h-5 w-5 transition-transform duration-200',
                                                                isExpanded &&
                                                                    'rotate-180 text-gold',
                                                            )}
                                                            aria-hidden="true"
                                                        />
                                                    </button>
                                                ) : null}
                                            </div>

                                            {hasServicesSub && isExpanded ? (
                                                <ul className="mt-1 mb-3 space-y-1 border-l border-gold/25 pl-4">
                                                    {services.map((svc) => (
                                                        <li key={svc.slug}>
                                                            <PublicLink
                                                                href={svc.href}
                                                                available={
                                                                    previewMode ||
                                                                    svc.available !==
                                                                        false
                                                                }
                                                                onClick={
                                                                    onClose
                                                                }
                                                                className="block py-2 text-sm text-silver transition-colors hover:text-gold"
                                                            >
                                                                {svc.name}
                                                            </PublicLink>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : null}

                                            {hasIndustriesSub && isExpanded ? (
                                                <ul className="mt-1 mb-3 space-y-1 border-l border-gold/25 pl-4">
                                                    {industries.map((ind) => (
                                                        <li key={ind.slug}>
                                                            <PublicLink
                                                                href={ind.href}
                                                                available={
                                                                    previewMode ||
                                                                    ind.available !==
                                                                        false
                                                                }
                                                                onClick={
                                                                    onClose
                                                                }
                                                                className="block py-2 text-sm text-silver transition-colors hover:text-gold"
                                                            >
                                                                {ind.name}
                                                            </PublicLink>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : null}
                                        </li>
                                    );
                                })}
                            </ul>

                            <div className="mt-8 border-t border-white/10 pt-6">
                                <PublicButton
                                    href={ctaHref}
                                    external={ctaExternal}
                                    fullWidth
                                    size="lg"
                                    showArrow
                                    onClick={onClose}
                                >
                                    {ctaLabel}
                                </PublicButton>

                                <div className="mt-6 space-y-3 text-sm text-silver">
                                    <a
                                        href={`mailto:${email}`}
                                        className="inline-flex items-center gap-2.5 text-ivory transition-colors hover:text-gold"
                                    >
                                        <Mail
                                            className="h-4 w-4 text-gold"
                                            aria-hidden="true"
                                        />
                                        <span>{email}</span>
                                    </a>

                                    {social.length > 0 ? (
                                        <div className="flex flex-wrap items-center gap-3 pt-2">
                                            {social.map((item) => (
                                                <a
                                                    key={item.platform}
                                                    href={item.href}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    aria-label={`${brandName} on ${item.label}`}
                                                    className="inline-flex min-h-9 items-center rounded-sm border border-white/15 px-3 text-xs font-medium text-ivory transition-colors hover:border-gold hover:text-gold"
                                                >
                                                    {item.label}
                                                </a>
                                            ))}
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                        </nav>
                    </m.div>
                </div>
            ) : null}
        </AnimatePresence>
    );
}
