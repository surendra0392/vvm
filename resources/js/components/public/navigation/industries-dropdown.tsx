import { ArrowRight, ArrowUpRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { PublicIcon } from '@/lib/public/icons';
import type { PublicIndustrySummary } from '@/types/public';

export function IndustriesDropdown({
    id,
    industries,
    viewAllHref = '/industries',
    viewAllAvailable = false,
    previewMode = false,
    onNavigate,
}: {
    id: string;
    industries: PublicIndustrySummary[];
    viewAllHref?: string;
    viewAllAvailable?: boolean;
    previewMode?: boolean;
    onNavigate?: () => void;
}) {
    return (
        <div
            id={id}
            role="region"
            aria-label="Industries menu"
            className="w-[min(90vw,34rem)] overflow-hidden rounded-[2px] border border-gold/28 bg-[#0e0d0b]/96 p-5 text-ivory shadow-[0_28px_80px_rgba(0,0,0,0.82)] backdrop-blur-xl"
        >
            <div className="mb-3 flex items-center justify-between border-b border-white/10 pb-3">
                <span className="font-display text-[11px] font-semibold tracking-[0.22em] text-gold uppercase">
                    Industries We Serve
                </span>
                <PublicLink
                    href={viewAllHref}
                    available={previewMode || viewAllAvailable}
                    onClick={onNavigate}
                    className="group inline-flex items-center gap-1 text-xs font-semibold text-gold transition-colors hover:text-champagne"
                >
                    <span>View All Industries</span>
                    <ArrowUpRight
                        className="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                        aria-hidden="true"
                    />
                </PublicLink>
            </div>

            {industries.length === 0 ? (
                <div className="rounded-sm border border-white/10 bg-obsidian/50 p-4 text-center text-sm text-silver">
                    Published industry verticals will appear here once approved.
                </div>
            ) : (
                <ul className="grid grid-cols-1 gap-1 sm:grid-cols-2">
                    {industries.map((industry) => {
                        const isClickable =
                            previewMode || industry.available !== false;
                        return (
                            <li key={industry.slug}>
                                <PublicLink
                                    href={industry.href}
                                    available={isClickable}
                                    onClick={onNavigate}
                                    className="group flex items-center justify-between gap-2.5 rounded-sm px-2.5 py-2.5 transition-colors hover:bg-white/[0.05]"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] border border-gold/28 bg-[#0a0a0a] text-gold transition-colors group-hover:border-gold group-hover:bg-gold group-hover:text-obsidian">
                                            <PublicIcon
                                                name={
                                                    industry.icon_key ??
                                                    'briefcase'
                                                }
                                                className="h-3.5 w-3.5"
                                            />
                                        </span>
                                        <span className="font-display text-sm font-medium text-ivory transition-colors group-hover:text-gold">
                                            {industry.name}
                                        </span>
                                    </span>
                                    <ArrowRight
                                        className="h-3.5 w-3.5 shrink-0 text-gold/70 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-gold"
                                        aria-hidden="true"
                                    />
                                </PublicLink>
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
