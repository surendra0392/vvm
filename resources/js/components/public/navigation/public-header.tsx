import { router } from '@inertiajs/react';
import { ChevronDown, Menu } from 'lucide-react';
import { AnimatePresence, m } from 'motion/react';
import { useCallback, useEffect, useId, useRef, useState } from 'react';
import { BrandLogo } from '@/components/public/brand/brand-logo';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicContainer } from '@/components/public/layout/container';
import { IndustriesDropdown } from '@/components/public/navigation/industries-dropdown';
import { MobileNavDrawer } from '@/components/public/navigation/mobile-nav-drawer';
import { ServicesMegaMenu } from '@/components/public/navigation/services-mega-menu';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { useHeaderScroll } from '@/hooks/public/use-header-scroll';
import { isActiveNavPath } from '@/lib/public/links';
import { MOTION_DURATIONS, MOTION_EASE_EDITORIAL } from '@/lib/public/motion';
import { cn } from '@/lib/utils';
import type { PublicSiteData } from '@/types/public';

export type PublicHeaderVariant = 'transparent' | 'solid' | 'light';

export type PublicHeaderProps = {
    site: PublicSiteData;
    variant?: PublicHeaderVariant;
    /** Used only inside the dev-only design system showcase to preview all 7 routes & menus */
    previewMode?: boolean;
    /** Static preview mode inside showcase blocks (prevents fixed positioning collisions) */
    contained?: boolean;
    /** Force compact scrolled appearance in showcase demonstrations */
    forceScrolled?: boolean;
};

export function PublicHeader({
    site,
    variant = 'solid',
    previewMode = false,
    contained = false,
    forceScrolled = false,
}: PublicHeaderProps) {
    const windowScrolled = useHeaderScroll(12);
    const isScrolled = contained ? forceScrolled : windowScrolled;
    const { prefersReducedMotion } = useMotionPreference();

    const [openMenu, setOpenMenu] = useState<'services' | 'industries' | null>(
        null,
    );
    const [openSource, setOpenSource] = useState<'hover' | 'click' | null>(
        null,
    );
    const [mobileOpen, setMobileOpen] = useState(false);

    const headerRef = useRef<HTMLElement | null>(null);
    const servicesTriggerRef = useRef<HTMLButtonElement | null>(null);
    const industriesTriggerRef = useRef<HTMLButtonElement | null>(null);
    const closeTimerRef = useRef<number | null>(null);

    const servicesMenuId = useId();
    const industriesMenuId = useId();

    const closeDropdowns = useCallback(() => {
        setOpenMenu(null);
        setOpenSource(null);
    }, []);

    const cancelPendingClose = useCallback(() => {
        if (closeTimerRef.current !== null && typeof window !== 'undefined') {
            window.clearTimeout(closeTimerRef.current);
            closeTimerRef.current = null;
        }
    }, []);

    const scheduleClose = useCallback(() => {
        if (typeof window === 'undefined' || openSource === 'click') {
            return;
        }
        cancelPendingClose();
        closeTimerRef.current = window.setTimeout(() => {
            setOpenMenu(null);
            setOpenSource(null);
        }, 160);
    }, [cancelPendingClose, openSource]);

    // Close open menus on outside click or Escape key
    useEffect(() => {
        if (typeof document === 'undefined' || openMenu === null) {
            return;
        }

        const handlePointerDown = (event: MouseEvent) => {
            if (
                headerRef.current &&
                !headerRef.current.contains(event.target as Node)
            ) {
                setOpenMenu(null);
                setOpenSource(null);
            }
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                const previous = openMenu;
                setOpenMenu(null);
                setOpenSource(null);
                if (previous === 'services') {
                    servicesTriggerRef.current?.focus();
                } else if (previous === 'industries') {
                    industriesTriggerRef.current?.focus();
                }
            }
        };

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);
        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [openMenu]);

    // Dismiss mobile drawer & desktop dropdowns on Inertia route navigation
    useEffect(() => {
        if (contained) {
            return;
        }
        const removeListener = router.on('navigate', () => {
            setOpenMenu(null);
            setMobileOpen(false);
        });
        return () => {
            removeListener();
        };
    }, [contained]);

    useEffect(() => {
        return () => cancelPendingClose();
    }, [cancelPendingClose]);

    const visiblePrimary = previewMode
        ? site.navigation.primary
        : site.navigation.primary.filter((item) => item.available);

    const isLightSurface = variant === 'light' && !isScrolled;
    const isTransparentTop = variant === 'transparent' && !isScrolled;

    const headerClasses = cn(
        'z-40 w-full transition-all duration-500 ease-[var(--ease-cinema)]',
        contained
            ? 'relative'
            : variant === 'transparent'
              ? 'fixed top-0 inset-x-0'
              : 'sticky top-0',
        isTransparentTop
            ? 'bg-gradient-to-b from-[#080808]/92 via-[#080808]/58 to-transparent border-b border-white/[0.06] text-ivory backdrop-blur-[2px]'
            : 'bg-[#0a0a0a]/88 border-b border-gold/22 text-ivory backdrop-blur-xl shadow-[0_12px_40px_rgba(0,0,0,0.45)]',
    );

    const logoSurface: 'dark' | 'light' = 'dark';
    const logoImage = isLightSurface
        ? (site.brand.logos.primary ?? site.brand.logos.alternate)
        : site.brand.logos.primary;

    return (
        <>
            <header ref={headerRef} className={headerClasses}>
                <PublicContainer
                    variant="wide"
                    className={
                        contained ? 'px-4 sm:px-6 lg:px-6 xl:px-8' : undefined
                    }
                >
                    <div
                        className={cn(
                            'flex items-center justify-between gap-3 transition-[height] duration-300 xl:gap-5',
                            isScrolled
                                ? 'h-[68px] lg:h-[72px]'
                                : 'h-[68px] lg:h-[84px]',
                        )}
                    >
                        {/* Brand mark */}
                        <PublicLink
                            href="/"
                            aria-label={`${site.brand.name} Home`}
                            className="shrink-0"
                        >
                            <BrandLogo
                                surface={logoSurface}
                                size={isScrolled ? 'sm' : 'md'}
                                imageSrc={logoImage}
                                lightSurfaceAsset={
                                    site.brand.logos.light_surface_asset
                                }
                                brandName={site.brand.name}
                            />
                        </PublicLink>

                        {/* Desktop primary navigation (strictly single-line) */}
                        <nav
                            aria-label="Primary navigation"
                            className={cn(
                                'hidden items-center lg:flex',
                                contained
                                    ? 'gap-0.5 xl:gap-1'
                                    : 'gap-1 xl:gap-2',
                            )}
                        >
                            <ul
                                className={cn(
                                    'flex items-center',
                                    contained
                                        ? 'gap-0.5 xl:gap-1'
                                        : 'gap-1 xl:gap-2',
                                )}
                            >
                                {visiblePrimary.map((item) => {
                                    const active = isActiveNavPath(
                                        item.key,
                                        item.href,
                                        site.route.current_path,
                                        site.route.current_name,
                                    );
                                    const isServicesDropdown =
                                        item.dropdown === 'services' &&
                                        (previewMode ||
                                            site.navigation.services.length >
                                                0);
                                    const isIndustriesDropdown =
                                        item.dropdown === 'industries' &&
                                        (previewMode ||
                                            site.navigation.industries.length >
                                                0);
                                    const hasDropdown =
                                        isServicesDropdown ||
                                        isIndustriesDropdown;
                                    const isMenuOpen =
                                        (isServicesDropdown &&
                                            openMenu === 'services') ||
                                        (isIndustriesDropdown &&
                                            openMenu === 'industries');

                                    const linkTextClasses = cn(
                                        'group/nav relative inline-flex items-center gap-1 py-2 font-display font-medium tracking-[0.06em] uppercase whitespace-nowrap transition-colors duration-300',
                                        contained
                                            ? 'px-1.5 text-[11px] xl:px-2 xl:text-xs'
                                            : 'px-2 text-[11px] xl:px-2.5 xl:text-xs',
                                        active
                                            ? 'text-gold'
                                            : 'text-ivory/85 hover:text-gold',
                                    );

                                    return (
                                        <li
                                            key={item.key}
                                            className={cn(
                                                isServicesDropdown
                                                    ? 'static'
                                                    : 'relative',
                                            )}
                                            onMouseEnter={() => {
                                                if (hasDropdown) {
                                                    cancelPendingClose();
                                                    const target =
                                                        isServicesDropdown
                                                            ? 'services'
                                                            : 'industries';
                                                    if (
                                                        openMenu !== target &&
                                                        openSource !== 'click'
                                                    ) {
                                                        setOpenMenu(target);
                                                        setOpenSource('hover');
                                                    }
                                                }
                                            }}
                                            onMouseLeave={() => {
                                                if (hasDropdown) {
                                                    scheduleClose();
                                                }
                                            }}
                                        >
                                            {hasDropdown ? (
                                                <div className="inline-flex items-center">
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
                                                        onClick={closeDropdowns}
                                                        className={cn(
                                                            linkTextClasses,
                                                            'pr-1',
                                                        )}
                                                    >
                                                        <span className="vvm-link-underline">
                                                            {item.label}
                                                        </span>
                                                        {active ? (
                                                            <m.span
                                                                layoutId="vvm-active-nav"
                                                                aria-hidden="true"
                                                                transition={{
                                                                    type: 'spring',
                                                                    stiffness: 380,
                                                                    damping: 34,
                                                                }}
                                                                className="absolute right-1 bottom-0.5 left-2.5 h-[1.5px] bg-gold shadow-[0_0_8px_rgba(217,185,120,0.65)]"
                                                            />
                                                        ) : null}
                                                    </PublicLink>
                                                    <button
                                                        ref={
                                                            isServicesDropdown
                                                                ? servicesTriggerRef
                                                                : industriesTriggerRef
                                                        }
                                                        type="button"
                                                        aria-expanded={
                                                            isMenuOpen
                                                        }
                                                        aria-controls={
                                                            isServicesDropdown
                                                                ? servicesMenuId
                                                                : industriesMenuId
                                                        }
                                                        aria-label={`Toggle ${item.label} menu`}
                                                        onClick={() => {
                                                            const target =
                                                                isServicesDropdown
                                                                    ? 'services'
                                                                    : 'industries';
                                                            if (
                                                                openMenu ===
                                                                    target &&
                                                                openSource ===
                                                                    'click'
                                                            ) {
                                                                setOpenMenu(
                                                                    null,
                                                                );
                                                                setOpenSource(
                                                                    null,
                                                                );
                                                            } else {
                                                                cancelPendingClose();
                                                                setOpenMenu(
                                                                    target,
                                                                );
                                                                setOpenSource(
                                                                    'click',
                                                                );
                                                            }
                                                        }}
                                                        className="inline-flex h-8 w-6 items-center justify-center rounded-[2px] text-ivory/75 transition-colors hover:text-gold"
                                                    >
                                                        <ChevronDown
                                                            className={cn(
                                                                'h-3.5 w-3.5 transition-transform duration-200',
                                                                isMenuOpen &&
                                                                    'rotate-180',
                                                            )}
                                                            aria-hidden="true"
                                                        />
                                                    </button>
                                                </div>
                                            ) : (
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
                                                    onClick={closeDropdowns}
                                                    className={linkTextClasses}
                                                >
                                                    <span className="vvm-link-underline">
                                                        {item.label}
                                                    </span>
                                                    {active ? (
                                                        <m.span
                                                            layoutId="vvm-active-nav"
                                                            aria-hidden="true"
                                                            transition={{
                                                                type: 'spring',
                                                                stiffness: 380,
                                                                damping: 34,
                                                            }}
                                                            className="absolute right-2.5 bottom-0.5 left-2.5 h-[1.5px] bg-gold shadow-[0_0_8px_rgba(217,185,120,0.65)]"
                                                        />
                                                    ) : null}
                                                </PublicLink>
                                            )}

                                            {/* Services Mega Menu */}
                                            <AnimatePresence>
                                                {isServicesDropdown &&
                                                isMenuOpen ? (
                                                    <m.div
                                                        key="services-mega"
                                                        initial={
                                                            prefersReducedMotion
                                                                ? false
                                                                : {
                                                                      opacity: 0,
                                                                      y: 8,
                                                                      rotateX:
                                                                          -8,
                                                                      transformPerspective: 1100,
                                                                  }
                                                        }
                                                        animate={{
                                                            opacity: 1,
                                                            y: 0,
                                                            rotateX: 0,
                                                        }}
                                                        exit={
                                                            prefersReducedMotion
                                                                ? undefined
                                                                : {
                                                                      opacity: 0,
                                                                      y: 6,
                                                                      rotateX:
                                                                          -6,
                                                                  }
                                                        }
                                                        style={{
                                                            transformOrigin:
                                                                'top center',
                                                        }}
                                                        transition={{
                                                            duration:
                                                                MOTION_DURATIONS.ui,
                                                            ease: MOTION_EASE_EDITORIAL,
                                                        }}
                                                        className={cn(
                                                            'absolute inset-x-0 top-full z-50 flex justify-center px-4 pt-3 sm:px-6',
                                                            contained && 'px-2',
                                                        )}
                                                    >
                                                        <ServicesMegaMenu
                                                            id={servicesMenuId}
                                                            services={
                                                                site.navigation
                                                                    .services
                                                            }
                                                            viewAllAvailable={
                                                                site.navigation
                                                                    .routes_available
                                                                    .services_index
                                                            }
                                                            previewMode={
                                                                previewMode
                                                            }
                                                            onNavigate={
                                                                closeDropdowns
                                                            }
                                                        />
                                                    </m.div>
                                                ) : null}
                                            </AnimatePresence>

                                            {/* Industries Dropdown */}
                                            <AnimatePresence>
                                                {isIndustriesDropdown &&
                                                isMenuOpen ? (
                                                    <m.div
                                                        key="industries-dropdown"
                                                        initial={
                                                            prefersReducedMotion
                                                                ? false
                                                                : {
                                                                      opacity: 0,
                                                                      y: 8,
                                                                      rotateX:
                                                                          -8,
                                                                      transformPerspective: 1100,
                                                                  }
                                                        }
                                                        animate={{
                                                            opacity: 1,
                                                            y: 0,
                                                            rotateX: 0,
                                                        }}
                                                        exit={
                                                            prefersReducedMotion
                                                                ? undefined
                                                                : {
                                                                      opacity: 0,
                                                                      y: 6,
                                                                      rotateX:
                                                                          -6,
                                                                  }
                                                        }
                                                        style={{
                                                            transformOrigin:
                                                                'top center',
                                                        }}
                                                        transition={{
                                                            duration:
                                                                MOTION_DURATIONS.ui,
                                                            ease: MOTION_EASE_EDITORIAL,
                                                        }}
                                                        className="absolute top-full left-1/2 z-50 -translate-x-1/2 pt-3"
                                                    >
                                                        <IndustriesDropdown
                                                            id={
                                                                industriesMenuId
                                                            }
                                                            industries={
                                                                site.navigation
                                                                    .industries
                                                            }
                                                            viewAllAvailable={
                                                                site.navigation
                                                                    .routes_available
                                                                    .industries_index
                                                            }
                                                            previewMode={
                                                                previewMode
                                                            }
                                                            onNavigate={
                                                                closeDropdowns
                                                            }
                                                        />
                                                    </m.div>
                                                ) : null}
                                            </AnimatePresence>
                                        </li>
                                    );
                                })}
                            </ul>
                        </nav>

                        {/* Right CTA + Mobile Menu Trigger */}
                        <div className="flex items-center gap-3">
                            <div
                                className="hidden h-5 w-px bg-gold/25 lg:block"
                                aria-hidden="true"
                            />
                            <div className="hidden lg:block">
                                <PublicButton
                                    href={site.cta.href}
                                    external={
                                        site.cta.is_external &&
                                        site.cta.href.startsWith('https://')
                                    }
                                    variant="primary"
                                    surface="dark"
                                    size="sm"
                                    showArrow
                                >
                                    {site.cta.label}
                                </PublicButton>
                            </div>

                            <button
                                type="button"
                                aria-label="Open navigation menu"
                                aria-expanded={mobileOpen}
                                onClick={() => setMobileOpen(true)}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-[2px] border border-white/20 text-ivory transition-colors hover:border-gold hover:text-gold lg:hidden"
                            >
                                <Menu className="h-5 w-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </PublicContainer>
            </header>

            <MobileNavDrawer
                open={mobileOpen}
                onClose={() => setMobileOpen(false)}
                brandName={site.brand.name}
                logoSrc={site.brand.logos.primary}
                items={site.navigation.primary}
                services={site.navigation.services}
                industries={site.navigation.industries}
                ctaLabel={site.cta.label}
                ctaHref={site.cta.href}
                ctaExternal={
                    site.cta.is_external && site.cta.href.startsWith('https://')
                }
                email={site.contact.email}
                social={site.social}
                currentPath={site.route.current_path}
                currentRouteName={site.route.current_name}
                previewMode={previewMode}
            />
        </>
    );
}
