import { ExternalLink } from 'lucide-react';
import { PublicSection } from '@/components/public/layout/public-section';
import type { ProjectInformationData } from '@/types/portfolio';

export function ProjectInformation({
    information,
}: {
    information: ProjectInformationData;
}) {
    const items: Array<{ label: string; value: string }> = [];

    if (information.client_name) {
        items.push({ label: 'Client', value: information.client_name });
    }
    if (information.categories.length > 0) {
        items.push({
            label: 'Category',
            value: information.categories.join(', '),
        });
    }
    if (information.industries.length > 0) {
        items.push({
            label: 'Industry',
            value: information.industries.join(', '),
        });
    }
    if (information.services.length > 0) {
        items.push({
            label: 'Services',
            value: information.services.join(', '),
        });
    }
    if (information.year) {
        items.push({ label: 'Year', value: information.year });
    }
    if (information.duration) {
        items.push({ label: 'Timeline', value: information.duration });
    }
    if (information.location) {
        items.push({ label: 'Location', value: information.location });
    }

    if (
        items.length === 0 &&
        !information.external_project_url &&
        !information.client?.logo
    ) {
        return null;
    }

    return (
        <PublicSection theme="graphite" spacing="sm" borderTop>
            <div className="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                {information.client?.logo?.src ? (
                    <div className="flex shrink-0 items-center gap-4 border-b border-white/10 pb-5 lg:border-r lg:border-b-0 lg:pr-8 lg:pb-0">
                        <img
                            src={
                                information.client.logo.variants?.thumb ??
                                information.client.logo.src
                            }
                            alt={information.client.name}
                            className="h-10 w-auto max-w-[140px] object-contain"
                            loading="lazy"
                        />
                        {information.client.website_url ? (
                            <a
                                href={information.client.website_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1 text-xs font-medium text-gold hover:underline"
                            >
                                <span>{information.client.name}</span>
                                <ExternalLink
                                    className="h-3 w-3"
                                    aria-hidden="true"
                                />
                            </a>
                        ) : null}
                    </div>
                ) : null}

                <dl className="grid flex-1 grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    {items.map((item) => (
                        <div key={item.label}>
                            <dt className="font-display text-[11px] font-semibold tracking-[0.16em] text-gold uppercase">
                                {item.label}
                            </dt>
                            <dd className="mt-1.5 font-sans text-sm leading-relaxed text-ivory">
                                {item.value}
                            </dd>
                        </div>
                    ))}
                </dl>

                {information.external_project_url ? (
                    <div className="shrink-0">
                        <a
                            href={information.external_project_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex min-h-10 items-center gap-2 rounded-md border border-gold/40 bg-obsidian px-4 py-2 font-sans text-xs font-semibold text-gold transition-colors hover:bg-gold hover:text-obsidian"
                        >
                            <span>Live Reference</span>
                            <ExternalLink
                                className="h-3.5 w-3.5"
                                aria-hidden="true"
                            />
                        </a>
                    </div>
                ) : null}
            </div>
        </PublicSection>
    );
}
