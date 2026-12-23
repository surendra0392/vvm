import { Link } from '@inertiajs/react';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { AboutComposition } from '@/components/public/about/AboutComposition';
import { ContactComposition } from '@/components/public/contact/ContactComposition';
import { FilmPromotionsComposition } from '@/components/public/film-promotions/FilmPromotionsComposition';
import { HomeComposition } from '@/components/public/home/HomeComposition';
import { IndustriesIndexComposition } from '@/components/public/industries/IndustriesIndexComposition';
import {
    LegalPageComposition,
    type LegalPageData,
} from '@/components/public/legal/LegalPageComposition';
import { PublicFooter } from '@/components/public/navigation/public-footer';
import { PublicHeader } from '@/components/public/navigation/public-header';
import { PortfolioIndexComposition } from '@/components/public/portfolio/PortfolioIndexComposition';
import { ServicesIndexComposition } from '@/components/public/services/ServicesIndexComposition';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import { Button } from '@/components/ui/button';
import type { RichTextNode } from '@/types/admin';
import type {
    AboutPageData,
    IndustriesIndexData,
    ServicesIndexData,
} from '@/types/catalog';
import type { ContactPageData } from '@/types/contact';
import type { FilmPromotionsPageData } from '@/types/film-promotions';
import type { HomepageData } from '@/types/homepage';
import type { PortfolioIndexData } from '@/types/portfolio';
import type { PublicSiteData } from '@/types/public';

type PreviewSection = {
    section_key: string;
    section_type: string;
    eyebrow: string | null;
    heading: string | null;
    subheading: string | null;
    description: string | null;
    body_nodes: RichTextNode[];
    theme_variant: string;
    items: Array<{
        item_type: string;
        title: string | null;
        subtitle: string | null;
        description: string | null;
        body_nodes: RichTextNode[];
        link_label: string | null;
        link_url: string | null;
    }>;
};

export default function PagePreview({
    page,
    previewMode,
    revisionNumber,
    homepagePreview = null,
    aboutPreview = null,
    servicesIndexPreview = null,
    industriesIndexPreview = null,
    portfolioIndexPreview = null,
    filmPromotionsPreview = null,
    contactPreview = null,
    legalPreview = null,
    publicSite = null,
}: {
    page: {
        id: number;
        title: string;
        slug: string;
        page_type?: string;
        excerpt: string | null;
        status: string;
        sections: PreviewSection[];
    };
    previewMode: 'working_draft' | 'published_revision' | 'historical_revision';
    revisionNumber: number | null;
    homepagePreview?: HomepageData | null;
    aboutPreview?: AboutPageData | null;
    servicesIndexPreview?: ServicesIndexData | null;
    industriesIndexPreview?: IndustriesIndexData | null;
    portfolioIndexPreview?: PortfolioIndexData | null;
    filmPromotionsPreview?: FilmPromotionsPageData | null;
    contactPreview?: ContactPageData | null;
    legalPreview?: LegalPageData | null;
    publicSite?: PublicSiteData | null;
}) {
    const banner =
        previewMode === 'working_draft'
            ? 'Viewing editable working draft (not necessarily live publicly).'
            : previewMode === 'published_revision'
              ? `Viewing currently published revision v${revisionNumber}.`
              : `Viewing historical immutable snapshot v${revisionNumber}.`;

    const isHomePreview = page.page_type === 'home' && homepagePreview !== null;
    const isAboutPreview = page.page_type === 'about' && aboutPreview !== null;
    const isServicesPreview =
        page.page_type === 'services' && servicesIndexPreview !== null;
    const isIndustriesPreview =
        page.page_type === 'industries' && industriesIndexPreview !== null;
    const isPortfolioPreview =
        page.page_type === 'portfolio' && portfolioIndexPreview !== null;
    const isFilmPromotionsPreview =
        page.page_type === 'film-promotions' && filmPromotionsPreview !== null;
    const isContactPreview =
        page.page_type === 'contact' && contactPreview !== null;
    const isLegalPreview =
        (page.page_type === 'legal' || page.page_type === 'custom') &&
        legalPreview !== null;
    const hasPublicComposition =
        isHomePreview ||
        isAboutPreview ||
        isServicesPreview ||
        isIndustriesPreview ||
        isPortfolioPreview ||
        isFilmPromotionsPreview ||
        isContactPreview ||
        isLegalPreview;

    return (
        <AdminShell
            title={`Preview: ${page.title}`}
            subtitle={banner}
            breadcrumbs={[
                { label: 'Pages CMS', href: '/admin/pages' },
                { label: page.title, href: `/admin/pages/${page.id}` },
                { label: 'Preview' },
            ]}
            actions={
                <div className="flex flex-wrap items-center gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/admin/pages/${page.id}/sections`}>
                            Manage Sections
                        </Link>
                    </Button>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/admin/pages/${page.id}`}>
                            Back to Editor
                        </Link>
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/40 bg-secondary/40 px-4 py-3 text-xs text-obsidian">
                    <div className="space-y-1">
                        <p className="font-semibold">
                            Admin Preview Mode — {banner}
                        </p>
                        {homepagePreview?.preview_uses_draft_catalog ? (
                            <p className="text-[11px] text-muted-foreground">
                                Draft Services and Industries catalog items are
                                shown here so reviewers can inspect the full
                                homepage layout before publication.
                            </p>
                        ) : null}
                    </div>
                    <StatusBadge value={page.status} />
                </div>

                {hasPublicComposition ? (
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
                            {isHomePreview && homepagePreview ? (
                                <HomeComposition
                                    homepage={homepagePreview}
                                    fallbackEmail={
                                        publicSite?.contact.email ??
                                        'info@visualvibemedia.in'
                                    }
                                    headerOffset={false}
                                />
                            ) : isAboutPreview && aboutPreview ? (
                                <AboutComposition
                                    about={aboutPreview}
                                    headerOffset={false}
                                />
                            ) : isServicesPreview && servicesIndexPreview ? (
                                <ServicesIndexComposition
                                    data={servicesIndexPreview}
                                    headerOffset={false}
                                />
                            ) : isIndustriesPreview &&
                              industriesIndexPreview ? (
                                <IndustriesIndexComposition
                                    data={industriesIndexPreview}
                                    headerOffset={false}
                                />
                            ) : isPortfolioPreview && portfolioIndexPreview ? (
                                <PortfolioIndexComposition
                                    data={portfolioIndexPreview}
                                    isPreview
                                    headerOffset={false}
                                />
                            ) : isFilmPromotionsPreview &&
                              filmPromotionsPreview ? (
                                <FilmPromotionsComposition
                                    data={filmPromotionsPreview}
                                    isPreview
                                    headerOffset={false}
                                />
                            ) : isContactPreview && contactPreview ? (
                                <ContactComposition
                                    data={contactPreview}
                                    fallbackEmail={
                                        publicSite?.contact.email ??
                                        'info@visualvibemedia.in'
                                    }
                                    headerOffset={false}
                                />
                            ) : isLegalPreview && legalPreview ? (
                                <LegalPageComposition
                                    data={legalPreview}
                                    headerOffset={false}
                                />
                            ) : null}
                        </div>
                        {publicSite ? (
                            <PublicFooter site={publicSite} previewMode />
                        ) : null}
                    </div>
                ) : (
                    <article className="space-y-6 rounded-xl border border-border bg-card p-6 sm:p-8">
                        <header className="border-b border-border pb-5">
                            <p className="text-xs font-semibold tracking-widest text-[#71511d] uppercase">
                                /{page.slug}
                            </p>
                            <h1 className="mt-2 font-heading text-3xl font-bold text-obsidian">
                                {page.title}
                            </h1>
                            {page.excerpt ? (
                                <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                                    {page.excerpt}
                                </p>
                            ) : null}
                        </header>

                        {page.sections.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No enabled sections in this snapshot.
                            </p>
                        ) : (
                            page.sections.map((section) => (
                                <section
                                    key={section.section_key}
                                    className="space-y-4 rounded-xl border border-border bg-background p-5"
                                >
                                    <div className="space-y-1">
                                        {section.eyebrow ? (
                                            <p className="text-xs font-semibold tracking-widest text-[#71511d] uppercase">
                                                {section.eyebrow}
                                            </p>
                                        ) : null}
                                        {section.heading ? (
                                            <h2 className="font-heading text-2xl font-semibold text-obsidian">
                                                {section.heading}
                                            </h2>
                                        ) : null}
                                        {section.subheading ? (
                                            <p className="text-sm font-medium text-muted-foreground">
                                                {section.subheading}
                                            </p>
                                        ) : null}
                                        {section.description ? (
                                            <p className="text-sm text-foreground">
                                                {section.description}
                                            </p>
                                        ) : null}
                                    </div>

                                    <RichTextRenderer
                                        nodes={section.body_nodes}
                                    />

                                    {section.items.length > 0 ? (
                                        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                            {section.items.map((item, idx) => (
                                                <div
                                                    key={`${section.section_key}-${idx}`}
                                                    className="space-y-2 rounded-lg border border-border bg-card p-4"
                                                >
                                                    {item.title ? (
                                                        <h3 className="font-heading text-base font-semibold text-obsidian">
                                                            {item.title}
                                                        </h3>
                                                    ) : null}
                                                    {item.subtitle ? (
                                                        <p className="text-xs font-medium text-[#71511d]">
                                                            {item.subtitle}
                                                        </p>
                                                    ) : null}
                                                    {item.description ? (
                                                        <p className="text-xs text-muted-foreground">
                                                            {item.description}
                                                        </p>
                                                    ) : null}
                                                    <RichTextRenderer
                                                        nodes={item.body_nodes}
                                                        className="text-xs"
                                                    />
                                                    {item.link_label &&
                                                    item.link_url ? (
                                                        <p className="pt-1 text-xs font-semibold text-[#71511d]">
                                                            CTA:{' '}
                                                            {item.link_label} →{' '}
                                                            <code>
                                                                {item.link_url}
                                                            </code>
                                                        </p>
                                                    ) : null}
                                                </div>
                                            ))}
                                        </div>
                                    ) : null}
                                </section>
                            ))
                        )}
                    </article>
                )}
            </div>
        </AdminShell>
    );
}
