import { Link } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { FilmCampaignShowcase } from '@/components/public/film-promotions/FilmCampaignShowcase';
import { IndustryDetailComposition } from '@/components/public/industries/IndustryDetailComposition';
import { PublicFooter } from '@/components/public/navigation/public-footer';
import { PublicHeader } from '@/components/public/navigation/public-header';
import { PortfolioProjectDetailComposition } from '@/components/public/portfolio/PortfolioProjectDetailComposition';
import { ServiceDetailComposition } from '@/components/public/services/ServiceDetailComposition';
import { Button } from '@/components/ui/button';
import type { IndustryDetailData, ServiceDetailData } from '@/types/catalog';
import type { PublicFilmCampaignDetail } from '@/types/film-promotions';
import type { PortfolioProjectDetailData } from '@/types/portfolio';
import type { PublicSiteData } from '@/types/public';

export default function CatalogPreview({
    catalogType,
    entity,
    previewMode,
    revisionNumber,
    serviceDetail = null,
    industryDetail = null,
    portfolioDetail = null,
    filmCampaignPreview = null,
    publicSite = null,
}: {
    catalogType: 'service' | 'industry' | 'portfolio' | 'film-campaign';
    entity: {
        id: number;
        name: string;
        slug: string;
        status: string;
        destination_type?: string;
        destination_url?: string | null;
    };
    previewMode: 'working_draft' | 'published_revision' | 'historical_revision';
    revisionNumber: number | null;
    serviceDetail?: ServiceDetailData | null;
    industryDetail?: IndustryDetailData | null;
    portfolioDetail?: PortfolioProjectDetailData | null;
    filmCampaignPreview?: PublicFilmCampaignDetail | null;
    publicSite?: PublicSiteData | null;
}) {
    const backHref =
        catalogType === 'service'
            ? `/admin/services/${entity.id}`
            : catalogType === 'industry'
              ? `/admin/industries/${entity.id}`
              : catalogType === 'film-campaign'
                ? `/admin/film-campaigns/${entity.id}`
                : `/admin/portfolio/${entity.id}`;

    const banner =
        previewMode === 'working_draft'
            ? 'Viewing editable working draft (private preview, not live publicly until published).'
            : previewMode === 'published_revision'
              ? `Viewing currently published revision v${revisionNumber}.`
              : `Viewing historical immutable snapshot v${revisionNumber}.`;

    return (
        <AdminShell
            title={`Preview: ${entity.name}`}
            subtitle={banner}
            breadcrumbs={[
                {
                    label:
                        catalogType === 'service'
                            ? 'Services'
                            : catalogType === 'industry'
                              ? 'Industries'
                              : catalogType === 'film-campaign'
                                ? 'Film Campaigns'
                                : 'Portfolio',
                    href:
                        catalogType === 'service'
                            ? '/admin/services'
                            : catalogType === 'industry'
                              ? '/admin/industries'
                              : catalogType === 'film-campaign'
                                ? '/admin/film-campaigns'
                                : '/admin/portfolio',
                },
                { label: entity.name, href: backHref },
                { label: 'Preview' },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={backHref}>Back to Editor</Link>
                </Button>
            }
        >
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/40 bg-secondary/40 px-4 py-3 text-xs text-obsidian">
                    <div className="space-y-1">
                        <p className="font-semibold">
                            Admin Preview Mode — {banner}
                        </p>
                        {entity.destination_type === 'dedicated_page' ? (
                            <p className="text-[11px] text-muted-foreground">
                                Note: This service resolves publicly to{' '}
                                <code>
                                    {entity.destination_url ??
                                        '/film-promotions'}
                                </code>
                                .
                            </p>
                        ) : null}
                    </div>
                    <StatusBadge value={entity.status} />
                </div>

                <div className="theme-public overflow-hidden rounded-xl border border-border bg-obsidian text-ivory shadow-sm">
                    {publicSite ? (
                        <PublicHeader
                            site={publicSite}
                            variant="solid"
                            contained
                            previewMode
                        />
                    ) : null}

                    <div>
                        {catalogType === 'service' && serviceDetail ? (
                            <ServiceDetailComposition
                                detail={serviceDetail}
                                headerOffset={false}
                            />
                        ) : catalogType === 'industry' && industryDetail ? (
                            <IndustryDetailComposition
                                detail={industryDetail}
                                headerOffset={false}
                            />
                        ) : catalogType === 'portfolio' && portfolioDetail ? (
                            <PortfolioProjectDetailComposition
                                detail={portfolioDetail}
                                headerOffset={false}
                            />
                        ) : catalogType === 'film-campaign' &&
                          filmCampaignPreview ? (
                            <div className="p-6 sm:p-10">
                                <FilmCampaignShowcase
                                    campaign={filmCampaignPreview}
                                    isPreview
                                />
                            </div>
                        ) : null}
                    </div>

                    {publicSite ? (
                        <PublicFooter site={publicSite} previewMode />
                    ) : null}
                </div>
            </div>
        </AdminShell>
    );
}
