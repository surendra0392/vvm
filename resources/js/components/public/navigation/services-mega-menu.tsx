import { ArrowRight, ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicIcon } from '@/lib/public/icons';
import type { PublicServiceSummary } from '@/types/public';

export function ServicesMegaMenu({
    id,
    services,
    viewAllHref = '/services',
    viewAllAvailable = false,
    previewMode = false,
    onNavigate,
}: {
    id: string;
    services: PublicServiceSummary[];
    viewAllHref?: string;
    viewAllAvailable?: boolean;
    previewMode?: boolean;
    onNavigate?: () => void;
}) {
    return (
        <div
            id={id}
            role="region"
            aria-label="Services menu"
            className="max-h-[calc(100svh-5.5rem)] w-[min(92vw,68rem)] max-w-full overflow-y-auto rounded-[2px] border border-gold/28 bg-[#0e0d0b]/96 text-ivory shadow-[0_28px_80px_rgba(0,0,0,0.82)] backdrop-blur-xl"
        >
            <div className="grid grid-cols-1 lg:grid-cols-12">
                {/* Editorial introduction column */}
                <div className="public-bg-graphite-atmosphere flex flex-col justify-between border-b border-white/10 bg-[#181818] p-5 lg:col-span-3 lg:border-r lg:border-b-0 lg:p-6">
                    <div>
                        <p className="font-display text-[11px] font-semibold tracking-[0.22em] text-gold uppercase">
                            Capabilities
                        </p>
                        <h3 className="mt-3 font-display text-2xl font-semibold text-ivory">
                            Our Services
                        </h3>
                        <p className="mt-3 text-sm leading-relaxed text-silver">
                            Multidisciplinary creative, digital marketing, media
                            production, and theatrical film promotions built to
                            make brands visible.
                        </p>
                    </div>

                    <div className="mt-6 pt-5 border-t border-white/10">
                        <PublicLink
                            href={viewAllHref}
                            available={previewMode || viewAllAvailable}
                            onClick={onNavigate}
                            className="group inline-flex items-center gap-2 text-sm font-semibold text-gold transition-colors hover:text-champagne"
                        >
                            <span>View All Services</span>
                            <ArrowUpRight
                                className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                aria-hidden="true"
                            />
                        </PublicLink>
                    </div>
                </div>

                {/* Balanced 9-service catalog grid (3x3 on xl so all 9 services + footer CTA remain visible without clipping) */}
                <div className="p-4 lg:col-span-9 lg:p-5">
                    {services.length === 0 ? (
                        <div className="flex min-h-40 items-center justify-center rounded-sm border border-white/10 bg-obsidian/50 p-6 text-center text-sm text-silver">
                            Published service offerings will appear here once
                            approved in the administration panel.
                        </div>
                    ) : (
                        <ul className="grid grid-cols-1 gap-x-4 gap-y-1 sm:grid-cols-2 xl:grid-cols-3">
                            {services.map((service) => {
                                const isClickable =
                                    previewMode || service.available !== false;
                                return (
                                    <li
                                        key={service.slug}
                                        className="border-b border-white/8 xl:border-b-0"
                                    >
                                        <PublicLink
                                            href={service.href}
                                            available={isClickable}
                                            onClick={onNavigate}
                                            className="group flex items-start justify-between gap-2.5 rounded-sm px-2.5 py-2.5 transition-colors hover:bg-white/[0.04]"
                                        >
                                            <div className="flex items-start gap-3">
                                                <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] border border-gold/28 bg-[#0a0a0a] text-gold transition-colors group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                                    <PublicIcon
                                                        name={
                                                            service.icon_key ??
                                                            'sparkles'
                                                        }
                                                        className="h-4 w-4"
                                                    />
                                                </span>
                                                <span className="min-w-0">
                                                    <span className="block font-display text-sm font-semibold text-ivory transition-colors group-hover:text-gold">
                                                        {service.name}
                                                    </span>
                                                    {service.short_description ? (
                                                        <span className="mt-0.5 line-clamp-1 block text-xs text-silver">
                                                            {
                                                                service.short_description
                                                            }
                                                        </span>
                                                    ) : null}
                                                </span>
                                            </div>
                                            <ArrowRight
                                                className="mt-1.5 h-3.5 w-3.5 shrink-0 text-gold/70 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-gold"
                                                aria-hidden="true"
                                            />
                                        </PublicLink>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </div>
            </div>
        </div>
    );
}
