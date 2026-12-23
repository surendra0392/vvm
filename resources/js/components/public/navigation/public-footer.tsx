import { ArrowUpRight, Clock, Mail, MapPin, Phone } from 'lucide-react';
import { BrandEmblem } from '@/components/public/brand/brand-emblem';
import { BrandLogo } from '@/components/public/brand/brand-logo';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicContainer } from '@/components/public/layout/container';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import type { PublicSiteData } from '@/types/public';

export function PublicFooter({
    site,
    previewMode = false,
    onOpenPrivacyPreferences,
}: {
    site: PublicSiteData;
    previewMode?: boolean;
    onOpenPrivacyPreferences?: () => void;
}) {
    const exploreLinks = previewMode
        ? site.navigation.footer_explore
        : site.navigation.footer_explore.filter((item) => item.available);

    const serviceLinks = site.navigation.services;
    const industryLinks = site.navigation.industries;

    const legalLinks = previewMode
        ? site.navigation.footer_legal
        : site.navigation.footer_legal.filter((item) => item.available);

    const servicesIndexAvailable =
        previewMode || site.navigation.routes_available.services_index;
    const industriesIndexAvailable =
        previewMode || site.navigation.routes_available.industries_index;
    const hasHomeExplore = exploreLinks.some(
        (item) => item.key === 'home' || item.href === '/',
    );

    return (
        <footer className="vvm-gold-beam relative overflow-hidden border-t border-gold/25 bg-[#070707] text-ivory">
            {/* Ambient bottom champagne light horizon */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-32 left-1/2 h-80 w-[min(92vw,72rem)] -translate-x-1/2 rounded-full bg-gold/[0.06] blur-3xl"
            />

            <PublicContainer
                variant="wide"
                className="relative z-10 pt-16 pb-10 lg:pt-24 lg:pb-12"
            >
                {/* Top Architectural Brand & Direct Contact Strip */}
                <div className="flex flex-col gap-10 border-b border-white/[0.08] pb-12 lg:flex-row lg:items-end lg:justify-between lg:gap-12">
                    <div className="max-w-xl">
                        <PublicLink
                            href="/"
                            aria-label={`${site.brand.name} Home`}
                            className="inline-block"
                        >
                            <BrandLogo
                                surface="dark"
                                size="lg"
                                imageSrc={
                                    site.brand.logos.footer ??
                                    site.brand.logos.primary
                                }
                                brandName={site.brand.name}
                            />
                        </PublicLink>

                        <p className="vvm-text-gold-foil mt-5 font-display text-sm font-semibold tracking-[0.14em] uppercase sm:text-base">
                            {site.brand.tagline}
                        </p>

                        <p className="mt-3 max-w-lg text-sm leading-relaxed text-[#bcb6ab]">
                            {site.brand.description ||
                                site.footer?.brand_statement ||
                                'Multidisciplinary creative, digital marketing, media production, and film promotions agency.'}
                        </p>

                        {site.social.length > 0 ? (
                            <div
                                className="mt-6 flex flex-wrap items-center gap-2.5"
                                aria-label="Verified social profiles"
                            >
                                {site.social.map((item) => (
                                    <a
                                        key={item.platform}
                                        href={item.href}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label={`${site.brand.name} on ${item.label}`}
                                        className="inline-flex min-h-9 items-center rounded-[2px] border border-gold/28 bg-[#11100e] px-3.5 font-display text-[11px] font-medium tracking-[0.12em] text-ivory uppercase transition-colors hover:border-gold hover:bg-gold hover:text-obsidian"
                                    >
                                        {item.label}
                                    </a>
                                ))}
                            </div>
                        ) : null}
                    </div>

                    {/* Direct Verified Contact + Magnetic Primary CTA */}
                    <div className="flex flex-col gap-6 lg:items-end lg:text-right">
                        <ul className="flex flex-col gap-3 text-sm text-[#c8c2b7] lg:items-end">
                            <li className="flex items-center gap-2.5">
                                <Mail
                                    className="h-4 w-4 shrink-0 text-gold"
                                    aria-hidden="true"
                                />
                                <a
                                    href={`mailto:${site.contact.email}`}
                                    className="vvm-link-underline font-medium break-all text-ivory transition-colors hover:text-gold"
                                >
                                    {site.contact.email}
                                </a>
                            </li>

                            {site.contact.phone ? (
                                <li className="flex items-center gap-2.5">
                                    <Phone
                                        className="h-4 w-4 shrink-0 text-gold"
                                        aria-hidden="true"
                                    />
                                    <a
                                        href={`tel:${site.contact.phone.replace(/\s+/g, '')}`}
                                        className="vvm-link-underline text-ivory transition-colors hover:text-gold"
                                    >
                                        {site.contact.phone}
                                    </a>
                                </li>
                            ) : null}

                            {site.contact.whatsapp_url ? (
                                <li className="flex items-center gap-2.5">
                                    <Phone
                                        className="h-4 w-4 shrink-0 text-gold"
                                        aria-hidden="true"
                                    />
                                    <a
                                        href={site.contact.whatsapp_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="vvm-link-underline text-ivory transition-colors hover:text-gold"
                                    >
                                        WhatsApp Business
                                    </a>
                                </li>
                            ) : null}

                            {site.contact.address ? (
                                <li className="flex items-start gap-2.5 lg:justify-end">
                                    <MapPin
                                        className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                                        aria-hidden="true"
                                    />
                                    <span>{site.contact.address}</span>
                                </li>
                            ) : null}

                            {site.contact.business_hours ? (
                                <li className="flex items-center gap-2.5">
                                    <Clock
                                        className="h-4 w-4 shrink-0 text-gold"
                                        aria-hidden="true"
                                    />
                                    <span>{site.contact.business_hours}</span>
                                </li>
                            ) : null}
                        </ul>

                        <MagneticWrapper>
                            <PublicButton
                                href={site.cta.href}
                                external={
                                    site.cta.is_external &&
                                    site.cta.href.startsWith('https://')
                                }
                                variant="primary"
                                size="lg"
                                showArrow
                            >
                                {site.cta.label}
                            </PublicButton>
                        </MagneticWrapper>
                    </div>
                </div>

                {/* Balanced Multi-Column Directory */}
                <div className="grid grid-cols-1 gap-x-8 gap-y-10 pt-12 sm:grid-cols-2 lg:grid-cols-12 lg:gap-x-10">
                    {/* Column 01 — Explore */}
                    <div className="sm:col-span-2 lg:col-span-3">
                        <div className="flex items-center justify-between gap-4 border-b border-gold/20 pb-3">
                            <h2 className="font-display text-[11px] font-semibold tracking-[0.24em] text-gold uppercase">
                                Explore
                            </h2>
                        </div>
                        <ul className="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 text-sm lg:grid-cols-1">
                            {!hasHomeExplore ? (
                                <li>
                                    <PublicLink
                                        href="/"
                                        available
                                        className="vvm-link-underline text-[#b8b2a7] transition-colors hover:text-gold"
                                    >
                                        Home
                                    </PublicLink>
                                </li>
                            ) : null}
                            {exploreLinks.map((item) => (
                                <li key={item.key}>
                                    <PublicLink
                                        href={item.href}
                                        available={
                                            previewMode || item.available
                                        }
                                        className="vvm-link-underline text-[#b8b2a7] transition-colors hover:text-gold"
                                    >
                                        {item.label}
                                    </PublicLink>
                                </li>
                            ))}
                        </ul>
                    </div>

                    {/* Column 02 — Complete Services Directory */}
                    <div className="sm:col-span-2 lg:col-span-6">
                        <div className="flex items-center justify-between gap-4 border-b border-gold/20 pb-3">
                            <h2 className="font-display text-[11px] font-semibold tracking-[0.24em] text-gold uppercase">
                                Services
                            </h2>
                            {servicesIndexAvailable ? (
                                <PublicLink
                                    href="/services"
                                    available={servicesIndexAvailable}
                                    className="group inline-flex items-center gap-1 font-display text-[11px] font-semibold tracking-[0.14em] text-gold uppercase transition-colors hover:text-champagne"
                                >
                                    <span>View All Services</span>
                                    <ArrowUpRight
                                        className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                        aria-hidden="true"
                                    />
                                </PublicLink>
                            ) : null}
                        </div>

                        {serviceLinks.length > 0 ? (
                            <ul className="mt-5 grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                                {serviceLinks.map((service) => (
                                    <li key={service.slug}>
                                        <PublicLink
                                            href={service.href}
                                            available={
                                                previewMode ||
                                                service.available !== false
                                            }
                                            className="vvm-link-underline text-[#b8b2a7] transition-colors hover:text-gold"
                                        >
                                            {service.name}
                                        </PublicLink>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="mt-5 text-sm text-[#b8b2a7]">
                                Digital marketing, creative branding, media
                                production, and film promotions.
                            </p>
                        )}
                    </div>

                    {/* Column 03 — Dedicated Industries Directory */}
                    <div className="sm:col-span-2 lg:col-span-3">
                        <div className="flex items-center justify-between gap-4 border-b border-gold/20 pb-3">
                            <h2 className="font-display text-[11px] font-semibold tracking-[0.24em] text-gold uppercase">
                                Industries
                            </h2>
                            {industriesIndexAvailable ? (
                                <PublicLink
                                    href="/industries"
                                    available={industriesIndexAvailable}
                                    className="group inline-flex items-center gap-1 font-display text-[11px] font-semibold tracking-[0.14em] text-gold uppercase transition-colors hover:text-champagne"
                                >
                                    <span>View All</span>
                                    <ArrowUpRight
                                        className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                        aria-hidden="true"
                                    />
                                </PublicLink>
                            ) : null}
                        </div>

                        {industryLinks.length > 0 ? (
                            <ul className="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 text-sm lg:grid-cols-1">
                                {industryLinks.map((ind) => (
                                    <li key={ind.slug}>
                                        <PublicLink
                                            href={ind.href}
                                            available={
                                                previewMode ||
                                                ind.available !== false
                                            }
                                            className="vvm-link-underline text-[#b8b2a7] transition-colors hover:text-gold"
                                        >
                                            {ind.name}
                                        </PublicLink>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="mt-5 text-sm text-[#b8b2a7]">
                                Film &amp; entertainment, real estate, fashion,
                                hospitality, corporate, and consumer brands.
                            </p>
                        )}
                    </div>
                </div>

                {/* Centered Bird Emblem Crest Divider */}
                <div
                    aria-hidden="true"
                    className="mt-14 flex items-center gap-6 select-none"
                >
                    <span className="h-px flex-1 bg-gradient-to-r from-transparent via-gold/25 to-gold/45" />
                    <BrandEmblem
                        variant="gold"
                        className="h-7 w-auto opacity-75 sm:h-8"
                    />
                    <span className="h-px flex-1 bg-gradient-to-l from-transparent via-gold/25 to-gold/45" />
                </div>

                {/* Monumental Architectural Ghost Wordmark */}
                <div
                    aria-hidden="true"
                    className="mt-8 overflow-hidden select-none"
                >
                    <p className="vvm-text-stroke-subtle text-center font-display text-[clamp(1.85rem,7.8vw,7.5rem)] leading-[0.9] font-black tracking-[-0.03em] whitespace-nowrap uppercase">
                        Visual Vibe Media
                    </p>
                </div>
            </PublicContainer>

            {/* Bottom Legal & Copyright Bar */}
            <div className="relative z-10 border-t border-white/[0.08] bg-[#050505]/85">
                <PublicContainer
                    variant="wide"
                    className="flex flex-col gap-3 py-6 pr-20 text-xs text-[#9c968b] sm:flex-row sm:items-center sm:justify-between sm:pr-24 lg:pr-28 xl:pr-28"
                >
                    <p>{site.brand.copyright}</p>
                    <nav
                        aria-label="Legal navigation"
                        className="flex flex-wrap items-center gap-5"
                    >
                        {legalLinks.map((item) => (
                            <PublicLink
                                key={item.key}
                                href={item.href}
                                available={previewMode || item.available}
                                className="vvm-link-underline text-[#a8a296] transition-colors hover:text-gold"
                            >
                                {item.label}
                            </PublicLink>
                        ))}
                        {!previewMode && onOpenPrivacyPreferences ? (
                            <button
                                type="button"
                                onClick={onOpenPrivacyPreferences}
                                className="vvm-link-underline cursor-pointer text-[#a8a296] transition-colors hover:text-gold"
                            >
                                Privacy Preferences
                            </button>
                        ) : null}
                    </nav>
                </PublicContainer>
            </div>
        </footer>
    );
}
